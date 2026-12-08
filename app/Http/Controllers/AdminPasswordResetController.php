<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class AdminPasswordResetController extends Controller
{
    private const RESETTABLE_ROLES = ['admin', 'credit_officer', 'loan_officer', 'field_agent'];

    public function requestForm(): View
    {
        return view('admin.passwords.email');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        if (Admin::query()
            ->whereIn('role', self::RESETTABLE_ROLES)
            ->where('email', $validated['email'])
            ->exists()) {
            Password::broker('admins')->sendResetLink($validated);
        }

        return back()->with(
            'status',
            'If an account matches that email address, password reset instructions will be sent.'
        );
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('admin.passwords.reset', [
            'email' => $request->query('email'),
            'token' => $token,
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $accountExists = Admin::query()
            ->whereIn('role', self::RESETTABLE_ROLES)
            ->where('email', $validated['email'])
            ->exists();

        if (! $accountExists) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'This password reset link is invalid or has expired.']);
        }

        $accountRole = null;
        $accountId = null;
        $status = Password::broker('admins')->reset(
            $validated,
            function (Admin $account, string $password) use (&$accountId, &$accountRole): void {
                $accountId = $account->id;
                $accountRole = $account->role;
                $account->forceFill(['password' => $password])->save();
                event(new PasswordReset($account));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            app(AuditLogger::class)->record('user_password_reset', 'admin', $accountId, [
                'role' => $accountRole,
            ]);

            $loginRoute = match ($accountRole) {
                'admin' => 'admin.login',
                'credit_officer' => 'credit.officer.login',
                default => 'loan.officer.login',
            };

            return redirect()->route($loginRoute)
                ->with('status', 'Your password has been reset. You can now sign in.');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }
}
