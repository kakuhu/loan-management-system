<?php

namespace Tests\Feature;

use App\Mail\AdminLoginCodeMail;
use App\Models\Admin;
use App\Services\AdminMfaService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_data_routes_redirect_guests_to_admin_login(): void
    {
        $this->get(route('admin.login'))->assertOk();
        $this->get(route('admin.password.request'))->assertOk();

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

    public function test_admin_sign_in_requires_email_verification_code(): void
    {
        Mail::fake();
        $admin = Admin::create([
            'username' => 'secure-admin',
            'email' => 'secure-admin@example.com',
            'password' => 'secure-password',
            'role' => 'admin',
        ]);

        $this->post(route('admin.login.submit'), [
            'username' => $admin->username,
            'password' => 'secure-password',
        ])->assertRedirect(route('admin.mfa'))
            ->assertSessionHas('pending_admin_id', $admin->id)
            ->assertSessionMissing('admin_id')
            ->assertSessionMissing('staff_id');

        $code = null;
        Mail::assertQueued(AdminLoginCodeMail::class, function (AdminLoginCodeMail $mail) use (&$code, $admin): bool {
            $code = $mail->code;

            return $mail->hasTo($admin->email);
        });

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.mfa'))->assertOk();

        $this->post(route('admin.mfa.verify'), ['code' => $code])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('admin_id', $admin->id)
            ->assertSessionMissing('pending_admin_id');

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'user_signed_in',
            'subject_type' => 'admin',
            'subject_id' => $admin->id,
        ]);
    }

    public function test_admin_without_configured_email_cannot_sign_in_and_staff_login_does_not_send_mfa(): void
    {
        Mail::fake();
        $admin = Admin::create([
            'username' => 'admin-without-email',
            'password' => 'secure-password',
            'role' => 'admin',
        ]);

        $this->post(route('admin.login.submit'), [
            'username' => $admin->username,
            'password' => 'secure-password',
        ])->assertSessionHasErrors('email')
            ->assertSessionMissing('admin_id');

        $staff = Admin::create([
            'username' => 'staff-with-email',
            'email' => 'staff@example.com',
            'password' => 'secure-password',
            'role' => 'loan_officer',
        ]);

        $this->post(route('loan.officer.login.submit'), [
            'username' => $staff->username,
            'password' => 'secure-password',
        ])->assertRedirect(route('loan.officer.dashboard'))
            ->assertSessionHas('staff_id', $staff->id)
            ->assertSessionMissing('pending_admin_id');

        Mail::assertNothingQueued();
    }

    public function test_incorrect_admin_verification_code_does_not_authenticate_and_correct_code_is_one_time(): void
    {
        Mail::fake();
        $admin = Admin::create([
            'username' => 'mfa-admin',
            'email' => 'mfa-admin@example.com',
            'password' => 'secure-password',
            'role' => 'admin',
        ]);

        $this->post(route('admin.login.submit'), [
            'username' => $admin->username,
            'password' => 'secure-password',
        ])->assertRedirect(route('admin.mfa'));

        $code = null;
        Mail::assertQueued(AdminLoginCodeMail::class, function (AdminLoginCodeMail $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });

        $incorrectCode = $code === '000000' ? '000001' : '000000';
        $this->post(route('admin.mfa.verify'), ['code' => $incorrectCode])
            ->assertSessionHasErrors('code')
            ->assertSessionMissing('admin_id');

        $this->post(route('admin.mfa.verify'), ['code' => $code])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('admin_id', $admin->id);

        $this->post(route('logout'))
            ->assertRedirect(route('landing'))
            ->assertSessionMissing('admin_id');

        $this->post(route('admin.mfa.verify'), ['code' => $code])
            ->assertRedirect(route('admin.login'))
            ->assertSessionMissing('admin_id');
    }

    public function test_expired_admin_code_can_be_resent_and_used(): void
    {
        Mail::fake();
        $admin = Admin::create([
            'username' => 'expired-mfa-admin',
            'email' => 'expired-mfa-admin@example.com',
            'password' => 'secure-password',
            'role' => 'admin',
        ]);

        $this->post(route('admin.login.submit'), [
            'username' => $admin->username,
            'password' => 'secure-password',
        ])->assertRedirect(route('admin.mfa'));

        $this->withSession([
            'pending_admin_code_expires_at' => now()->subMinute()->timestamp,
        ])->post(route('admin.mfa.verify'), ['code' => '123456'])
            ->assertRedirect(route('admin.mfa'))
            ->assertSessionHasErrors('code')
            ->assertSessionMissing('admin_id');

        $this->post(route('admin.mfa.resend'))
            ->assertRedirect(route('admin.mfa'));

        $code = null;
        Mail::assertQueued(AdminLoginCodeMail::class, function (AdminLoginCodeMail $mail) use (&$code, $admin): bool {
            $code = $mail->code;

            return $mail->hasTo($admin->email);
        });

        $this->post(route('admin.mfa.verify'), ['code' => $code])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('admin_id', $admin->id);
    }

    public function test_admin_can_sign_in_with_authenticator_when_email_is_not_configured(): void
    {
        Mail::fake();
        $admin = Admin::create([
            'username' => 'totp-admin',
            'password' => 'secure-password',
            'role' => 'admin',
        ]);
        $provisioning = app(AdminMfaService::class)->provision($admin);
        $code = app(Google2FA::class)->getCurrentOtp($provisioning['secret']);

        $this->post(route('admin.login.submit'), [
            'username' => $admin->username,
            'password' => 'secure-password',
        ])->assertRedirect(route('admin.mfa'))
            ->assertSessionHas('pending_admin_id', $admin->id)
            ->assertSessionHas('pending_admin_email_status', 'unavailable');

        $this->post(route('admin.mfa.verify'), ['code' => $code])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('admin_id', $admin->id);

        Mail::assertNothingQueued();
    }

    public function test_admin_can_sign_in_with_authenticator_when_email_queue_fails(): void
    {
        $admin = Admin::create([
            'username' => 'email-failure-totp-admin',
            'email' => 'email-failure@example.com',
            'password' => 'secure-password',
            'role' => 'admin',
        ]);
        $provisioning = app(AdminMfaService::class)->provision($admin);
        $code = app(Google2FA::class)->getCurrentOtp($provisioning['secret']);

        Mail::shouldReceive('to')
            ->once()
            ->with($admin->email)
            ->andThrow(new \RuntimeException('Queue unavailable'));

        $this->post(route('admin.login.submit'), [
            'username' => $admin->username,
            'password' => 'secure-password',
        ])->assertRedirect(route('admin.mfa'))
            ->assertSessionHas('pending_admin_email_status', 'unavailable');

        $this->post(route('admin.mfa.verify'), ['code' => $code])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('admin_id', $admin->id);
    }

    public function test_admin_recovery_codes_are_single_use(): void
    {
        Mail::fake();
        $admin = Admin::create([
            'username' => 'recovery-admin',
            'email' => 'recovery-admin@example.com',
            'password' => 'secure-password',
            'role' => 'admin',
        ]);
        $provisioning = app(AdminMfaService::class)->provision($admin);
        $recoveryCode = $provisioning['recovery_codes'][0];

        $this->post(route('admin.login.submit'), [
            'username' => $admin->username,
            'password' => 'secure-password',
        ])->assertRedirect(route('admin.mfa'));

        $this->post(route('admin.mfa.verify'), ['code' => $recoveryCode])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('admin_id', $admin->id);

        $this->post(route('logout'));
        $this->post(route('admin.login.submit'), [
            'username' => $admin->username,
            'password' => 'secure-password',
        ])->assertRedirect(route('admin.mfa'));

        $this->post(route('admin.mfa.verify'), ['code' => $recoveryCode])
            ->assertSessionHasErrors('code')
            ->assertSessionMissing('admin_id');
    }

    public function test_totp_setup_command_provisions_an_admin_with_recovery_codes(): void
    {
        $admin = Admin::create([
            'username' => 'provisioned-admin',
            'email' => 'provisioned@example.com',
            'password' => 'secure-password',
            'role' => 'admin',
        ]);

        $this->artisan('admin:mfa:enable-totp', ['username' => $admin->username])
            ->expectsOutputToContain('Manual key:')
            ->assertExitCode(0);

        $admin->refresh();
        $this->assertNotNull($admin->totp_secret);
        $this->assertNotNull($admin->totp_confirmed_at);
        $this->assertCount(10, $admin->mfa_recovery_codes);
    }

    public function test_authenticator_code_cannot_be_reused(): void
    {
        $admin = Admin::create([
            'username' => 'replay-protected-admin',
            'email' => 'replay-protected@example.com',
            'password' => 'secure-password',
            'role' => 'admin',
        ]);
        $provisioning = app(AdminMfaService::class)->provision($admin);
        $code = app(Google2FA::class)->getCurrentOtp($provisioning['secret']);
        $mfa = app(AdminMfaService::class);

        $this->assertTrue($mfa->verifyTotp($admin, $code));
        $this->assertFalse($mfa->verifyTotp($admin, $code));
    }

    public function test_passwords_are_hashed_for_every_account_role(): void
    {
        foreach (['admin', 'credit_officer', 'loan_officer', 'field_agent'] as $role) {
            $account = Admin::create([
                'username' => 'hashed-'.$role,
                'password' => 'plain-text-password',
                'role' => $role,
            ]);

            $this->assertNotSame('plain-text-password', $account->password);
            $this->assertTrue(Hash::check('plain-text-password', $account->password));
        }
    }

    public function test_field_agents_cannot_register_themselves(): void
    {
        $this->get('/field-agent/register')->assertNotFound();
        $this->post('/field-agent/register')->assertStatus(405);
    }

    public function test_every_login_role_can_reset_its_password_with_an_email_token(): void
    {
        Notification::fake();
        $loginRoutes = [
            'admin' => 'admin.login',
            'credit_officer' => 'credit.officer.login',
            'loan_officer' => 'loan.officer.login',
            'field_agent' => 'loan.officer.login',
        ];

        foreach ($loginRoutes as $role => $loginRoute) {
            $account = Admin::create([
                'username' => 'reset-'.$role,
                'email' => 'reset-'.$role.'@example.com',
                'password' => 'old-password',
                'role' => $role,
            ]);

            $this->post(route('password.email'), [
                'email' => $account->email,
            ])->assertSessionHas('status');

            $token = null;
            Notification::assertSentTo(
                $account,
                ResetPassword::class,
                function (ResetPassword $notification) use (&$token): bool {
                    $token = $notification->token;

                    return true;
                }
            );

            $this->get(route('password.reset', [
                'token' => $token,
                'email' => $account->email,
            ]))->assertOk();

            $this->post(route('password.update'), [
                'token' => $token,
                'email' => $account->email,
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ])->assertRedirect(route($loginRoute))
                ->assertSessionHas('status');

            $account->refresh();
            $this->assertTrue(Hash::check('new-secure-password', $account->password));
            $this->assertFalse(Hash::check('old-password', $account->password));
            $this->assertDatabaseHas('audit_logs', [
                'action' => 'user_password_reset',
                'subject_type' => 'admin',
                'subject_id' => $account->id,
            ]);
        }
    }

    public function test_login_pages_link_to_shared_password_recovery(): void
    {
        foreach (['admin.login', 'loan.officer.login', 'credit.officer.login'] as $loginRoute) {
            $this->get(route($loginRoute))
                ->assertOk()
                ->assertSee(route('password.request'));
        }

        $this->get(route('password.request'))->assertOk();
    }

    public function test_password_reset_does_not_send_email_for_unknown_accounts(): void
    {
        Notification::fake();

        $this->post(route('password.email'), [
            'email' => 'missing@example.com',
        ])->assertSessionHas('status');

        Notification::assertNothingSent();
    }
}
