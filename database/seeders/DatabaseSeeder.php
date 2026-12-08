<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $passwords = config('seeding.accounts', []);
        $environmentKeys = [
            'admin' => 'SEED_ADMIN_PASSWORD',
            'loan_officer' => 'SEED_LOAN_OFFICER_PASSWORD',
            'credit_officer' => 'SEED_CREDIT_OFFICER_PASSWORD',
        ];

        if (app()->environment('production')) {
            foreach ($environmentKeys as $account => $environmentKey) {
                $value = $passwords[$account] ?? null;

                if (blank($value)) {
                    throw new RuntimeException("{$environmentKey} must be set before seeding production accounts.");
                }

                if (strlen($value) < 16) {
                    throw new RuntimeException("{$environmentKey} must contain at least 16 characters.");
                }
            }

            foreach (['admin', 'loan_officer', 'credit_officer'] as $account) {
                $environmentKey = 'SEED_'.strtoupper($account).'_EMAIL';
                $email = config("seeding.emails.{$account}");

                if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new RuntimeException("{$environmentKey} must be a valid email address.");
                }
            }
        }

        $adminAttributes = [
            'name' => 'System Admin',
            'password' => Hash::make($passwords['admin'] ?? 'admin123'),
            'role' => 'admin',
        ];

        if (filled(config('seeding.emails.admin'))) {
            $adminAttributes['email'] = config('seeding.emails.admin');
        }

        Admin::updateOrCreate(
            ['username' => 'admin'],
            $adminAttributes
        );

        $loanOfficerAttributes = [
            'name' => 'Loan Officer',
            'password' => Hash::make($passwords['loan_officer'] ?? 'loan123'),
            'role' => 'loan_officer',
        ];
        if (filled(config('seeding.emails.loan_officer'))) {
            $loanOfficerAttributes['email'] = config('seeding.emails.loan_officer');
        }
        Admin::updateOrCreate(['username' => 'loanofficer'], $loanOfficerAttributes);

        $creditOfficerAttributes = [
            'name' => 'Credit Officer',
            'password' => Hash::make($passwords['credit_officer'] ?? 'credit123'),
            'role' => 'credit_officer',
        ];
        if (filled(config('seeding.emails.credit_officer'))) {
            $creditOfficerAttributes['email'] = config('seeding.emails.credit_officer');
        }
        Admin::updateOrCreate(['username' => 'creditofficer'], $creditOfficerAttributes);
    }
}
