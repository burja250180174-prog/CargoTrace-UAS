<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuditLogService;
use App\Support\SecurityHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $email = mb_strtolower(trim($request->string('email')->toString()));
        $credentials = [
            'email' => $email,
            'password' => $request->string('password')->toString(),
        ];
        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            $this->auditLogService->record(
                null,
                'LOGIN_FAILED',
                'User',
                null,
                "Failed web login attempt for email {$email}."
            );

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Email atau kata sandi tidak sesuai dengan data kami.',
                ]);
        }

        $user = $request->user();

        if (! $user || ! $user->is_active) {
            if ($user) {
                SecurityHelper::revokeAllAccess($user);
                $this->auditLogService->record(
                    $user,
                    'LOGIN_BLOCKED_INACTIVE',
                    'User',
                    $user->id,
                    "Blocked web login for deactivated user {$user->email}."
                );
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Akun Anda telah dinonaktifkan. Silakan hubungi administrator.',
                ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route($user->dashboardRoute()));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Anda telah keluar dari CargoTrace.');
    }
}
