<?php

namespace Tests\Feature;

use App\Mail\AdminLoginCodeMail;
use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_data_routes_redirect_guests_to_admin_login(): void
    {
        $this->get(route('admin.login'))->assertOk();

        foreach ([
            route('admin.dashboard'),
            route('admin.applicants'),
            route('admin.approved_loans'),
            route('admin.monthly_report'),
        ] as $url) {
            $this->get($url)->assertRedirect(route('admin.login'));
        }

        $this->post(route('admin.monthly_report.filter'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_sign_in_requires_a_valid_email_code(): void
    {
        Mail::fake();
        $admin = Admin::create([
            'username' => 'secure-admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('secure-password'),
            'role' => 'admin',
        ]);

        $this->post(route('admin.login.submit'), [
            'username' => $admin->username,
            'password' => 'secure-password',
        ])->assertRedirect(route('admin.mfa'))
            ->assertSessionHas('pending_admin_id', $admin->id)
            ->assertSessionMissing('admin_id');

        $code = null;
        Mail::assertSent(AdminLoginCodeMail::class, function (AdminLoginCodeMail $mail) use ($admin, &$code) {
            $code = $mail->code;

            return $mail->hasTo($admin->email);
        });

        $wrongCode = $code === '000000' ? '000001' : '000000';
        $this->post(route('admin.mfa.verify'), ['code' => $wrongCode])
            ->assertRedirect(route('admin.mfa'))
            ->assertSessionMissing('admin_id');

        $this->post(route('admin.mfa.verify'), ['code' => $code])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('admin_id', $admin->id)
            ->assertSessionMissing('pending_admin_id');
    }

    public function test_admin_sign_in_fails_closed_when_email_is_not_configured(): void
    {
        Mail::fake();
        $admin = Admin::create([
            'username' => 'admin-without-email',
            'password' => Hash::make('secure-password'),
            'role' => 'admin',
        ]);

        $this->post(route('admin.login.submit'), [
            'username' => $admin->username,
            'password' => 'secure-password',
        ])->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('username')
            ->assertSessionMissing('admin_id')
            ->assertSessionMissing('pending_admin_id');

        Mail::assertNothingOutgoing();
    }

    public function test_admin_mfa_email_can_be_configured_without_changing_password(): void
    {
        Mail::fake();
        $admin = Admin::create([
            'username' => 'admin-needs-email',
            'password' => Hash::make('secure-password'),
            'role' => 'admin',
        ]);
        $passwordHash = $admin->password;

        $this->artisan('admin:set-mfa-email', [
            'username' => $admin->username,
            'email' => 'admin@example.com',
        ])->assertExitCode(0);

        $admin->refresh();
        $this->assertSame('admin@example.com', $admin->email);
        $this->assertSame($passwordHash, $admin->password);

        $this->post(route('admin.login.submit'), [
            'username' => $admin->username,
            'password' => 'secure-password',
        ])->assertRedirect(route('admin.mfa'))
            ->assertSessionHas('pending_admin_id', $admin->id);

        Mail::assertSent(AdminLoginCodeMail::class, fn (AdminLoginCodeMail $mail) => $mail->hasTo('admin@example.com'));
    }

    public function test_admin_mfa_code_expires_after_ten_minutes(): void
    {
        Mail::fake();
        $admin = Admin::create([
            'username' => 'expired-code-admin',
            'email' => 'expired@example.com',
            'password' => Hash::make('secure-password'),
            'role' => 'admin',
        ]);

        $this->post(route('admin.login.submit'), [
            'username' => $admin->username,
            'password' => 'secure-password',
        ])->assertRedirect(route('admin.mfa'));

        $code = null;
        Mail::assertSent(AdminLoginCodeMail::class, function (AdminLoginCodeMail $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        $this->travel(11)->minutes();
        $this->post(route('admin.mfa.verify'), ['code' => $code])
            ->assertRedirect(route('admin.login'))
            ->assertSessionMissing('pending_admin_id')
            ->assertSessionMissing('admin_id');
    }

    public function test_admin_mfa_locks_after_repeated_invalid_codes(): void
    {
        Mail::fake();
        $admin = Admin::create([
            'username' => 'mfa-lock-admin',
            'email' => 'mfa-lock@example.com',
            'password' => Hash::make('secure-password'),
            'role' => 'admin',
        ]);
        $attemptKey = 'auth-login:mfa:' . $admin->id;
        RateLimiter::clear($attemptKey);

        $this->post(route('admin.login.submit'), [
            'username' => $admin->username,
            'password' => 'secure-password',
        ])->assertRedirect(route('admin.mfa'));

        $validCode = null;
        Mail::assertSent(AdminLoginCodeMail::class, function (AdminLoginCodeMail $mail) use (&$validCode) {
            $validCode = $mail->code;

            return true;
        });
        $wrongCode = $validCode === '000000' ? '000001' : '000000';

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->post(route('admin.mfa.verify'), ['code' => $wrongCode])
                ->assertRedirect(route('admin.mfa'));
        }

        $this->post(route('admin.mfa.verify'), ['code' => $wrongCode])
            ->assertTooManyRequests()
            ->assertSessionMissing('pending_admin_id');

        RateLimiter::clear($attemptKey);
    }
}
