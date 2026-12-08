<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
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

    public function test_admin_sign_in_succeeds_without_email_or_mfa(): void
    {
        $admin = Admin::create([
            'username' => 'secure-admin',
            'password' => 'secure-password',
            'role' => 'admin',
        ]);

        $this->post(route('admin.login.submit'), [
            'username' => $admin->username,
            'password' => 'secure-password',
        ])->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('admin_id', $admin->id)
            ->assertSessionMissing('pending_admin_id');

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'user_signed_in',
            'subject_type' => 'admin',
            'subject_id' => $admin->id,
        ]);

        $this->get('/admin/mfa')->assertNotFound();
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
