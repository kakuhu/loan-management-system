<?php

namespace App\Http\Controllers;

use App\Mail\AdminLoginCodeMail;
use App\Models\Admin;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const LOGIN_MAX_ATTEMPTS = 5;

    private const LOGIN_IP_MAX_ATTEMPTS = 30;

    private const LOGIN_DECAY_SECONDS = 300;

    private const ADMIN_MFA_MAX_ATTEMPTS = 5;

    private const ADMIN_MFA_TTL_SECONDS = 600;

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

        if (blank($admin->email)) {
            Log::warning('Admin login blocked because the account has no MFA email address.', [
                'admin_id' => $admin->id,
            ]);

            return redirect()->route('admin.login')
                ->withErrors(['username' => 'Your admin account needs an MFA email address. Contact the system administrator.'])
                ->withInput($request->only('username'));
        }

        $this->clearAdminMfaChallenge($request);
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Mail::to($admin->email)->send(new AdminLoginCodeMail($code));

        $request->session()->regenerate();
        $request->session()->put([
            'pending_admin_id' => $admin->id,
            'admin_mfa_code_hash' => Hash::make($code),
            'admin_mfa_expires_at' => now()->addSeconds(self::ADMIN_MFA_TTL_SECONDS)->timestamp,
        ]);

        return redirect()->route('admin.mfa');
    }

    public function adminMfaForm(Request $request): View|RedirectResponse
    {
        if (! $this->hasPendingAdminMfa($request)) {
            $this->clearAdminMfaChallenge($request);

            return redirect()->route('admin.login');
        }

        return view('admin.mfa');
    }

    public function verifyAdminMfa(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'digits:6'],
        ]);

        if (! $this->hasPendingAdminMfa($request)) {
            $this->clearAdminMfaChallenge($request);

            return redirect()->route('admin.login')
                ->withErrors(['username' => 'Your verification code expired. Sign in again.']);
        }

        $adminId = $request->session()->get('pending_admin_id');
        $attemptKey = 'auth-login:mfa:' . $adminId;

        if (RateLimiter::tooManyAttempts($attemptKey, self::ADMIN_MFA_MAX_ATTEMPTS)) {
            $retryAfter = RateLimiter::availableIn($attemptKey);
            $this->clearAdminMfaChallenge($request);

            return $this->mfaRateLimitResponse($retryAfter);
        }

        $admin = Admin::query()
            ->whereKey($adminId)
            ->where('role', 'admin')
            ->first();

        if (! $admin || ! Hash::check($validated['code'], $request->session()->get('admin_mfa_code_hash'))) {
            RateLimiter::hit($attemptKey, self::ADMIN_MFA_TTL_SECONDS);

            if (RateLimiter::tooManyAttempts($attemptKey, self::ADMIN_MFA_MAX_ATTEMPTS)) {
                $retryAfter = RateLimiter::availableIn($attemptKey);
                $this->clearAdminMfaChallenge($request);

                return $this->mfaRateLimitResponse($retryAfter);
            }

            return redirect()->route('admin.mfa')
                ->withErrors(['code' => 'The verification code is invalid.']);
        }

        RateLimiter::clear($attemptKey);
        $this->clearAdminMfaChallenge($request);
        $request->session()->regenerate();
        $request->session()->put([
            'admin_id' => $admin->id,
            'admin_name' => $admin->username,
            'staff_id' => $admin->id,
            'staff_name' => $admin->username,
            'staff_role' => $admin->role,
        ]);

        return redirect()->route('admin.dashboard');
    }

    public function fieldAgentRegisterForm()
    {
        return view('field-agent.register');
    }

    public function fieldAgentRegister(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:admins,username'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        if (Schema::hasTable('admins')) {
            Schema::table('admins', function (Blueprint $table) {
                if (! Schema::hasColumn('admins', 'name')) {
                    $table->string('name')->nullable();
                }

                if (! Schema::hasColumn('admins', 'role')) {
                    $table->string('role')->default('loan_officer');
                }
            });
        }

        $agent = Admin::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'password' => Hash::make($validated['password']),
            'role' => 'field_agent',
        ]);

        $request->session()->regenerate();

        session([
            'staff_id' => $agent->id,
            'staff_name' => $agent->username,
            'staff_role' => $agent->role,
        ]);

        return redirect()->route('field.agent.dashboard');
    }

    public function fieldAgentLoginForm()
    {
        return view('field-agent.login');
    }

    public function fieldAgentLogin(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $rateLimitKeys = $this->loginRateLimitKeys($request, $credentials['username']);

        if ($this->hasTooManyLoginAttempts($rateLimitKeys)) {
            return $this->tooManyLoginAttemptsResponse($request, $rateLimitKeys);
        }

        $agent = Admin::where('username', $credentials['username'])
            ->whereIn('role', ['loan_officer', 'field_agent'])
            ->first();

        if (! $agent || ! Hash::check($credentials['password'], $agent->password)) {
            $this->recordFailedLoginAttempt($rateLimitKeys);

            return back()->withErrors(['username' => 'Invalid loan officer credentials.'])->withInput();
        }

        $this->clearLoginAttempts($rateLimitKeys);
        $request->session()->regenerate();

        session([
            'staff_id' => $agent->id,
            'staff_name' => $agent->username,
            'staff_role' => $agent->role,
        ]);

        return redirect()->route('field.agent.dashboard');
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
            ->where('role', 'loan_officer')
            ->first();

        if (! $staff || ! Hash::check($credentials['password'], $staff->password)) {
            $this->recordFailedLoginAttempt($rateLimitKeys);

            return back()->withErrors(['username' => 'Invalid loan officer credentials.'])->withInput();
        }

        $this->clearLoginAttempts($rateLimitKeys);
        $request->session()->regenerate();

        session([
            'staff_id' => $staff->id,
            'staff_name' => $staff->username,
            'staff_role' => $staff->role,
        ]);

        return redirect()->route('loan.officer.dashboard');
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

        session([
            'staff_id' => $staff->id,
            'staff_name' => $staff->username,
            'staff_role' => $staff->role,
        ]);

        return redirect()->route('credit.officer.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }

    private function loginRateLimitKeys(Request $request, string $username): array
    {
        $identifier = hash('sha256', mb_strtolower(trim($username)) . '|' . ($request->ip() ?? 'unknown'));
        $ip = hash('sha256', $request->ip() ?? 'unknown');

        return [
            'identifier' => 'auth-login:identifier:' . $identifier,
            'ip' => 'auth-login:ip:' . $ip,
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

    private function hasPendingAdminMfa(Request $request): bool
    {
        return $request->session()->has('pending_admin_id')
            && $request->session()->has('admin_mfa_code_hash')
            && $request->session()->get('admin_mfa_expires_at', 0) > now()->timestamp;
    }

    private function clearAdminMfaChallenge(Request $request): void
    {
        $request->session()->forget([
            'pending_admin_id',
            'admin_mfa_code_hash',
            'admin_mfa_expires_at',
        ]);
    }

    private function mfaRateLimitResponse(int $retryAfter): RedirectResponse
    {
        $response = redirect()->route('admin.login')
            ->withErrors(['username' => 'Too many verification attempts. Sign in again later.']);
        $response->setStatusCode(429);
        $response->headers->set('Retry-After', (string) $retryAfter);

        return $response;
    }
}
