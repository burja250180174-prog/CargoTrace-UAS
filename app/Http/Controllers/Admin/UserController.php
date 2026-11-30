<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use App\Support\SecurityHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): View
    {
        $search = SecurityHelper::sanitizeSearch($request->query('q', ''));
        $role = $request->query('role', '');

        $query = User::query()->orderByDesc('created_at');

        if (($like = SecurityHelper::likePattern($search)) !== null) {
            $query->where(function ($q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('company_name', 'like', $like);
            });
        }

        if (in_array($role, User::ROLES, true)) {
            $query->where('role', $role);
        }

        return view('admin.users.index', [
            'users' => $query->paginate(10)->withQueryString(),
            'search' => $search,
            'role' => $role,
            'roles' => User::ROLES,
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'roles' => User::ROLES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            'role' => ['required', 'string', Rule::in(User::ROLES)],
            'company_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'confirmed', SecurityHelper::passwordRule()],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => mb_strtolower(trim($validated['email'])),
            'role' => $validated['role'],
            'company_name' => $validated['company_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'email_verified_at' => now(),
            'password' => Hash::make($validated['password']),
        ]);

        $this->auditLogService->record(
            $request->user(),
            'USER_CREATED',
            'User',
            $user->id,
            "Created user {$user->email} with role {$user->role}."
        );

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Pengguna {$user->name} ({$user->roleLabel()}) berhasil dibuat.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user,
            'roles' => User::ROLES,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'string', Rule::in(User::ROLES)],
            'company_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['nullable', 'confirmed', SecurityHelper::passwordRule()],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isActive = $request->boolean('is_active');
        if ($user->id === $request->user()->id && ! $isActive) {
            return back()->withErrors(['is_active' => 'Anda tidak dapat menonaktifkan akun administrator Anda sendiri yang sedang aktif.']);
        }

        $previousRole = $user->role;
        $wasActive = (bool) $user->is_active;
        $passwordChanged = ! empty($validated['password']);

        $updates = [
            'name' => $validated['name'],
            'email' => mb_strtolower(trim($validated['email'])),
            'role' => $validated['role'],
            'company_name' => $validated['company_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'is_active' => $isActive,
        ];

        if ($passwordChanged) {
            $updates['password'] = Hash::make($validated['password']);
        }

        $user->update($updates);

        if (! $isActive || $passwordChanged || $previousRole !== $validated['role']) {
            $exceptSessionId = $user->id === $request->user()->id ? $request->session()->getId() : null;
            SecurityHelper::revokeAllAccess($user, $exceptSessionId);

            if ($wasActive && ! $isActive) {
                $this->auditLogService->record(
                    $request->user(),
                    'USER_DEACTIVATED',
                    'User',
                    $user->id,
                    "Deactivated user {$user->email} and revoked active tokens/sessions."
                );
            }
        }

        $this->auditLogService->record(
            $request->user(),
            'USER_UPDATED',
            'User',
            $user->id,
            "Updated user {$user->email} (role: {$user->role}, active: ".($isActive ? 'yes' : 'no').').'
        );

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        if (
            $user->shipments()->exists()
            || $user->createdShipments()->exists()
            || $user->trackingEvents()->exists()
            || $user->reportedExceptions()->exists()
        ) {
            return back()->withErrors([
                'user' => "Tidak dapat menghapus {$user->name} karena masih terhubung dengan data pengiriman, pelacakan, atau kendala. Nonaktifkan akun sebagai gantinya.",
            ]);
        }

        $email = $user->email;
        $id = $user->id;
        $user->delete();

        $this->auditLogService->record(
            $request->user(),
            'USER_DELETED',
            'User',
            $id,
            "Deleted user {$email}."
        );

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Pengguna {$email} berhasil dihapus.");
    }
}
