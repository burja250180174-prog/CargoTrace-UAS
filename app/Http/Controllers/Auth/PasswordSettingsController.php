<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Services\AuditLogService;
use App\Support\SecurityHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordSettingsController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function edit(Request $request): View
    {
        return view('settings.password', [
            'user' => $request->user(),
        ]);
    }

    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $oldSessionId = $request->session()->getId();
        $hashedPassword = Hash::make($validated['password']);

        DB::transaction(function () use ($user, $hashedPassword, $oldSessionId): void {
            $user->forceFill([
                'password' => $hashedPassword,
                'remember_token' => Str::random(60),
            ])->save();

            SecurityHelper::revokeTokensAndOtherSessions($user, $oldSessionId);

            $this->auditLogService->record(
                $user,
                'PASSWORD_CHANGED',
                'User',
                $user->id,
                'Authenticated user changed their own account password and revoked existing API tokens and other web sessions.'
            );
        });

        // Keep the user authenticated cleanly while rotating session ID and CSRF token
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        if ($request->session()->has('password_hash_web')) {
            $request->session()->put('password_hash_web', $user->getAuthPassword());
        }

        return redirect()
            ->route('settings.password.edit')
            ->with('status', 'Password akun Anda berhasil diperbarui. Token API dan sesi perangkat lain telah dicabut.');
    }
}
