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
            'admin_email' => 'SEED_ADMIN_EMAIL',
        ];

        if (app()->environment('production')) {
            foreach ($environmentKeys as $account => $environmentKey) {
                $value = $account === 'admin_email'
                    ? config('seeding.emails.admin')
                    : ($passwords[$account] ?? null);

                if (blank($value)) {
                    throw new RuntimeException("{$environmentKey} must be set before seeding production accounts.");
                }

                if ($account !== 'admin_email' && strlen($value) < 16) {
                    throw new RuntimeException("{$environmentKey} must contain at least 16 characters.");
                }
            }

            if (! filter_var(config('seeding.emails.admin'), FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('SEED_ADMIN_EMAIL must be a valid email address.');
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

        Admin::updateOrCreate(
            ['username' => 'loanofficer'],
            [
                'name' => 'Loan Officer',
                'password' => Hash::make($passwords['loan_officer'] ?? 'loan123'),
                'role' => 'loan_officer',
            ]
        );

        Admin::updateOrCreate(
            ['username' => 'creditofficer'],
            [
                'name' => 'Credit Officer',
                'password' => Hash::make($passwords['credit_officer'] ?? 'credit123'),
                'role' => 'credit_officer',
            ]
        );
    }
}
