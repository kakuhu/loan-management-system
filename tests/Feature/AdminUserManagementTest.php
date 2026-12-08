<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_can_open_user_management(): void
    {
        $this->get(route('admin.users.index'))
            ->assertRedirect(route('admin.login'));

        $staff = Admin::create([
            'username' => 'loan-officer',
            'password' => 'secure-password',
            'role' => 'loan_officer',
        ]);

        $this->withSession([
            'staff_id' => $staff->id,
            'staff_role' => $staff->role,
        ])->get(route('admin.users.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_create_an_account_with_a_hashed_initial_password(): void
    {
        $admin = Admin::create([
            'username' => 'admin-user',
            'password' => 'admin-password',
            'role' => 'admin',
        ]);

        $this->withSession(['admin_id' => $admin->id])
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('Initial password');

        $this->withSession(['admin_id' => $admin->id])
            ->post(route('admin.users.store'), [
                'name' => 'Credit Officer',
                'username' => 'credit-user',
                'email' => 'credit-user@example.com',
                'role' => 'credit_officer',
                'password' => 'initial-password',
                'password_confirmation' => 'initial-password',
            ])
            ->assertRedirect(route('admin.users.index'));

        $account = Admin::query()->where('username', 'credit-user')->firstOrFail();

        $this->assertSame('credit_officer', $account->role);
        $this->assertSame('credit-user@example.com', $account->email);
        $this->assertTrue(Hash::check('initial-password', $account->password));
        $this->assertNotSame('initial-password', $account->password);
    }

    public function test_admin_can_edit_user_details_role_and_password(): void
    {
        $admin = Admin::create([
            'username' => 'admin-user',
            'password' => 'admin-password',
            'role' => 'admin',
        ]);
        $account = Admin::create([
            'name' => 'Old Name',
            'username' => 'old-user',
            'email' => 'old-user@example.com',
            'password' => 'old-password',
            'role' => 'loan_officer',
        ]);

        $this->withSession(['admin_id' => $admin->id])
            ->put(route('admin.users.update', $account), [
                'name' => 'Updated Name',
                'username' => 'updated-user',
                'email' => 'updated-user@example.com',
                'role' => 'credit_officer',
                'password' => 'updated-password',
                'password_confirmation' => 'updated-password',
            ])
            ->assertRedirect(route('admin.users.index'));

        $account->refresh();
        $this->assertSame('Updated Name', $account->name);
        $this->assertSame('updated-user', $account->username);
        $this->assertSame('updated-user@example.com', $account->email);
        $this->assertSame('credit_officer', $account->role);
        $this->assertTrue(Hash::check('updated-password', $account->password));

        $updatedPasswordHash = $account->password;
        $this->withSession(['admin_id' => $admin->id])
            ->put(route('admin.users.update', $account), [
                'name' => $account->name,
                'username' => $account->username,
                'email' => $account->email,
                'role' => $account->role,
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertSame($updatedPasswordHash, $account->fresh()->password);
    }

    public function test_admin_cannot_remove_own_administrator_role(): void
    {
        $admin = Admin::create([
            'name' => 'Only Admin',
            'username' => 'only-admin',
            'email' => 'only-admin@example.com',
            'password' => 'admin-password',
            'role' => 'admin',
        ]);

        $this->withSession(['admin_id' => $admin->id])
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'username' => $admin->username,
                'email' => $admin->email,
                'role' => 'loan_officer',
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame('admin', $admin->fresh()->role);
    }
}
