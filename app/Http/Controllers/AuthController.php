<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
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
        $request->session()->forget(['admin_id', 'admin_name', 'staff_id', 'staff_name', 'staff_role']);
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
}
