<?php

namespace App\Http\Controllers;

use App\Mail\AdminLoginCodeMail;
use App\Models\Admin;
use App\Services\AdminMfaService;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class AuthController extends Controller
{
    private const ADMIN_MFA_CODE_TTL_MINUTES = 10;

    private const ADMIN_MFA_SEND_MAX_ATTEMPTS = 3;

    private const ADMIN_MFA_VERIFY_MAX_ATTEMPTS = 5;

    private const ADMIN_MFA_RATE_LIMIT_SECONDS = 300;

    private const LOGIN_MAX_ATTEMPTS = 5;

    private const LOGIN_IP_MAX_ATTEMPTS = 30;

    private const LOGIN_DECAY_SECONDS = 300;

    public function adminLoginForm()
    {
        return view('admin.login');
    }

    public function adminLogin(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $rateLimitKeys = $this->loginRateLimitKeys($request, $credentials['username']);

        if ($this->hasTooManyLoginAttempts($rateLimitKeys)) {
            return $this->tooManyLoginAttemptsResponse($request, $rateLimitKeys);
        }

        $admin = Admin::where('username', $credentials['username'])
            ->where('role', 'admin')
            ->first();

        if (! $admin || ! Hash::check($credentials['password'], $admin->password)) {
            $this->recordFailedLoginAttempt($rateLimitKeys);

            return back()
                ->withErrors(['username' => 'Invalid admin username or password.'])
                ->withInput();
        }

        $this->clearLoginAttempts($rateLimitKeys);
        $request->session()->regenerate();
        $request->session()->forget([
            'admin_id',
            'admin_name',
            'staff_id',
            'staff_name',
            'staff_role',
            'pending_admin_id',
            'pending_admin_email',
            'pending_admin_code_hash',
            'pending_admin_code_expires_at',
            'pending_admin_email_status',
        ]);

        if (blank($admin->email) && ! $admin->totp_confirmed_at) {
            return back()
                ->withErrors(['email' => 'Configure an email address or authenticator app for this administrator before signing in.'])
                ->withInput($request->only('username'));
        }

        $emailStatus = $this->sendAdminMfaCode($request, $admin);
        if ($emailStatus === 'rate_limited') {
            return redirect()->route('admin.mfa')->with(
                'status',
                'Email code requests are temporarily rate-limited. Use your authenticator app or a one-time recovery code.'
            );
        }

        return redirect()->route('admin.mfa')->with(
            'status',
            $emailStatus === 'queued'
                ? 'A verification email has been queued. You can also use your authenticator app or a recovery code.'
                : 'Email verification is unavailable. Use your authenticator app or a one-time recovery code.'
        );
    }

    public function adminMfaForm(Request $request)
    {
        if (! $this->pendingAdmin($request)) {
            return redirect()->route('admin.login')
                ->withErrors(['username' => 'Sign in with your administrator password to request a verification code.']);
        }

        return view('admin.mfa');
    }

    public function verifyAdminMfa(Request $request): RedirectResponse
    {
        $admin = $this->pendingAdmin($request);
        if (! $admin) {
            return redirect()->route('admin.login')
                ->withErrors(['username' => 'Your verification session has expired. Sign in again.']);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ]);

        $verifyRateLimitKey = $this->adminMfaVerifyRateLimitKey($request, $admin);
        if (RateLimiter::tooManyAttempts($verifyRateLimitKey, self::ADMIN_MFA_VERIFY_MAX_ATTEMPTS)) {
            $response = back()->withErrors(['code' => 'Too many incorrect codes. Please try again later.']);
            $response->setStatusCode(429);

            return $response;
        }

        $expiresAt = (int) $request->session()->get('pending_admin_code_expires_at', 0);
        $codeHash = $request->session()->get('pending_admin_code_hash');
        $emailCodeIsValid = $expiresAt > now()->timestamp
            && is_string($codeHash)
            && Hash::check($validated['code'], $codeHash);
        $usedTotpCode = false;
        $usedRecoveryCode = false;

        if (! $emailCodeIsValid) {
            $usedTotpCode = app(AdminMfaService::class)->verifyTotp($admin, $validated['code']);
        }

        if (! $emailCodeIsValid && ! $usedTotpCode) {
            $usedRecoveryCode = app(AdminMfaService::class)->consumeRecoveryCode($admin, $validated['code']);
        }

        if (! $emailCodeIsValid && ! $usedTotpCode && ! $usedRecoveryCode) {
            RateLimiter::hit($verifyRateLimitKey, self::ADMIN_MFA_RATE_LIMIT_SECONDS);

            if ($expiresAt <= now()->timestamp) {
                $request->session()->forget(['pending_admin_code_hash', 'pending_admin_code_expires_at']);

                return redirect()->route('admin.mfa')
                    ->withErrors(['code' => 'The email or authenticator code is invalid or expired, or the recovery code is incorrect.']);
            }

            return back()->withErrors(['code' => 'The email or authenticator code is invalid or expired, or the recovery code is incorrect.']);
        }

        RateLimiter::clear($verifyRateLimitKey);
        if ($usedRecoveryCode) {
            app(AuditLogger::class)->record('admin_mfa_recovery_code_used', 'admin', $admin->id);
        }
        $request->session()->regenerate();
        $request->session()->forget([
            'pending_admin_id',
            'pending_admin_email',
            'pending_admin_code_hash',
            'pending_admin_code_expires_at',
            'pending_admin_email_status',
        ]);
        $request->session()->put([
            'admin_id' => $admin->id,
            'admin_name' => $admin->username,
            'staff_id' => $admin->id,
            'staff_name' => $admin->username,
            'staff_role' => $admin->role,
        ]);

        app(AuditLogger::class)->record('user_signed_in', 'admin', $admin->id);

        return redirect()->route('admin.dashboard');
    }

    public function resendAdminMfaCode(Request $request): RedirectResponse
    {
        $admin = $this->pendingAdmin($request);
        if (! $admin) {
            return redirect()->route('admin.login')
                ->withErrors(['username' => 'Your verification session has expired. Sign in again.']);
        }

        $emailStatus = $this->sendAdminMfaCode($request, $admin);
        if ($emailStatus === 'rate_limited') {
            $response = redirect()->route('admin.mfa')
                ->withErrors(['code' => 'Too many verification codes have been sent. Please try again later.']);
            $response->setStatusCode(429);

            return $response;
        }

        return redirect()->route('admin.mfa')->with(
            'status',
            $emailStatus === 'queued'
                ? 'A new verification email has been queued.'
                : 'Email verification is unavailable. Use your authenticator app or a one-time recovery code.'
        );
    }

    public function loanOfficerLoginForm()
    {
        return view('staff.loan-officer-login');
    }

    public function loanOfficerLogin(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $rateLimitKeys = $this->loginRateLimitKeys($request, $credentials['username']);

        if ($this->hasTooManyLoginAttempts($rateLimitKeys)) {
            return $this->tooManyLoginAttemptsResponse($request, $rateLimitKeys);
        }

        $staff = Admin::where('username', $credentials['username'])
            ->whereIn('role', ['loan_officer', 'field_agent'])
            ->first();

        if (! $staff || ! Hash::check($credentials['password'], $staff->password)) {
            $this->recordFailedLoginAttempt($rateLimitKeys);

            return back()->withErrors(['username' => 'Invalid loan officer credentials.'])->withInput();
        }

        $this->clearLoginAttempts($rateLimitKeys);
        $request->session()->regenerate();
        $request->session()->forget(['admin_id', 'admin_name', 'staff_id', 'staff_name', 'staff_role']);

        session([
            'staff_id' => $staff->id,
            'staff_name' => $staff->username,
            'staff_role' => $staff->role,
        ]);

        app(AuditLogger::class)->record('user_signed_in', 'admin', $staff->id);

        return redirect()->route(
            $staff->role === 'field_agent' ? 'field.agent.dashboard' : 'loan.officer.dashboard'
        );
    }

    public function creditOfficerLoginForm()
    {
        return view('staff.credit-officer-login');
    }

    public function creditOfficerLogin(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $rateLimitKeys = $this->loginRateLimitKeys($request, $credentials['username']);

        if ($this->hasTooManyLoginAttempts($rateLimitKeys)) {
            return $this->tooManyLoginAttemptsResponse($request, $rateLimitKeys);
        }

        $staff = Admin::where('username', $credentials['username'])
            ->where('role', 'credit_officer')
            ->first();

        if (! $staff || ! Hash::check($credentials['password'], $staff->password)) {
            $this->recordFailedLoginAttempt($rateLimitKeys);

            return back()->withErrors(['username' => 'Invalid credit officer credentials.'])->withInput();
        }

        $this->clearLoginAttempts($rateLimitKeys);
        $request->session()->regenerate();
        $request->session()->forget(['admin_id', 'admin_name', 'staff_id', 'staff_name', 'staff_role']);

        session([
            'staff_id' => $staff->id,
            'staff_name' => $staff->username,
            'staff_role' => $staff->role,
        ]);

        app(AuditLogger::class)->record('user_signed_in', 'admin', $staff->id);

        return redirect()->route('credit.officer.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        if ($request->session()->has('admin_id') || $request->session()->has('staff_id')) {
            app(AuditLogger::class)->record('user_signed_out');
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }

    private function loginRateLimitKeys(Request $request, string $username): array
    {
        $identifier = hash('sha256', mb_strtolower(trim($username)).'|'.($request->ip() ?? 'unknown'));
        $ip = hash('sha256', $request->ip() ?? 'unknown');

        return [
            'identifier' => 'auth-login:identifier:'.$identifier,
            'ip' => 'auth-login:ip:'.$ip,
        ];
    }

    private function hasTooManyLoginAttempts(array $keys): bool
    {
        return RateLimiter::tooManyAttempts($keys['identifier'], self::LOGIN_MAX_ATTEMPTS)
            || RateLimiter::tooManyAttempts($keys['ip'], self::LOGIN_IP_MAX_ATTEMPTS);
    }

    private function recordFailedLoginAttempt(array $keys): void
    {
        RateLimiter::hit($keys['identifier'], self::LOGIN_DECAY_SECONDS);
        RateLimiter::hit($keys['ip'], self::LOGIN_DECAY_SECONDS);
    }

    private function clearLoginAttempts(array $keys): void
    {
        RateLimiter::clear($keys['identifier']);
    }

    private function tooManyLoginAttemptsResponse(Request $request, array $keys): RedirectResponse
    {
        $retryAfter = max(
            RateLimiter::availableIn($keys['identifier']),
            RateLimiter::availableIn($keys['ip'])
        );

        $response = back()
            ->withErrors(['username' => 'Too many login attempts. Please try again later.'])
            ->withInput($request->only('username'));
        $response->setStatusCode(429);
        $response->headers->set('Retry-After', (string) $retryAfter);

        return $response;
    }

    private function pendingAdmin(Request $request): ?Admin
    {
        $admin = Admin::query()
            ->whereKey($request->session()->get('pending_admin_id'))
            ->where('role', 'admin')
            ->first();

        if (! $admin || $admin->email !== $request->session()->get('pending_admin_email')) {
            $request->session()->forget([
                'pending_admin_id',
                'pending_admin_email',
                'pending_admin_code_hash',
                'pending_admin_code_expires_at',
                'pending_admin_email_status',
            ]);

            return null;
        }

        return $admin;
    }

    private function sendAdminMfaCode(Request $request, Admin $admin): string
    {
        $request->session()->put([
            'pending_admin_id' => $admin->id,
            'pending_admin_email' => $admin->email,
        ]);

        $rateLimitKey = $this->adminMfaSendRateLimitKey($request, $admin);
        if (RateLimiter::tooManyAttempts($rateLimitKey, self::ADMIN_MFA_SEND_MAX_ATTEMPTS)) {
            $request->session()->put('pending_admin_email_status', 'rate_limited');

            return 'rate_limited';
        }

        if (
            blank($admin->email)
            || (! app()->environment('testing') && in_array(config('mail.default'), ['log', 'array'], true))
        ) {
            $request->session()->forget(['pending_admin_code_hash', 'pending_admin_code_expires_at']);
            $request->session()->put('pending_admin_email_status', 'unavailable');

            return 'unavailable';
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = now()->addMinutes(self::ADMIN_MFA_CODE_TTL_MINUTES);

        $request->session()->put([
            'pending_admin_code_hash' => Hash::make($code),
            'pending_admin_code_expires_at' => $expiresAt->timestamp,
        ]);

        RateLimiter::hit($rateLimitKey, self::ADMIN_MFA_RATE_LIMIT_SECONDS);

        try {
            Mail::to($admin->email)->queue(new AdminLoginCodeMail($code));
            $request->session()->put('pending_admin_email_status', 'queued');

            return 'queued';
        } catch (Throwable $exception) {
            Log::error('Unable to queue an administrator MFA email.', [
                'admin_id' => $admin->id,
                'exception' => $exception::class,
            ]);
            $request->session()->forget(['pending_admin_code_hash', 'pending_admin_code_expires_at']);
            $request->session()->put('pending_admin_email_status', 'unavailable');

            return 'unavailable';
        }
    }

    private function adminMfaSendRateLimitKey(Request $request, Admin $admin): string
    {
        return 'admin-mfa:send:'.hash('sha256', $admin->id.'|'.($request->ip() ?? 'unknown'));
    }

    private function adminMfaVerifyRateLimitKey(Request $request, Admin $admin): string
    {
        return 'admin-mfa:verify:'.hash('sha256', $admin->id.'|'.($request->ip() ?? 'unknown'));
    }
}
