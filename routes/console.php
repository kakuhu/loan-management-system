<?php

use App\Models\Admin;
use App\Services\AdminMfaService;
use App\Services\ApplicantDocumentMigration;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\Console\Command\Command;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$setAccountEmail = function (string $username, string $email) {
    $account = Admin::query()
        ->where('username', $username)
        ->whereIn('role', ['admin', 'credit_officer', 'loan_officer', 'field_agent'])
        ->first();

    if (! $account) {
        $this->error("Account '{$username}' was not found.");

        return Command::FAILURE;
    }

    $validator = Validator::make(
        ['email' => $email],
        ['email' => ['required', 'email', 'max:255', Rule::unique('admins', 'email')->ignore($account->getKey())]]
    );

    if ($validator->fails()) {
        $this->error($validator->errors()->first('email'));

        return Command::FAILURE;
    }

    $account->email = $email;
    $account->save();

    $this->info("Password recovery email configured for account '{$username}'.");

    return Command::SUCCESS;
};

Artisan::command('account:set-email {username} {email}', $setAccountEmail)
    ->purpose('Set the email address used for password recovery');

Artisan::command('admin:set-email {username} {email}', $setAccountEmail)
    ->purpose('Legacy alias for account:set-email');

Artisan::command('admin:set-mfa-email {username} {email}', $setAccountEmail)
    ->purpose('Legacy alias for account:set-email');

Artisan::command('applicants:migrate-public-documents {--apply}', function (ApplicantDocumentMigration $migration) {
    $inspection = $migration->inspect();

    $this->info('Applicant document paths referenced: '.$inspection['referenced']);
    $this->info('Public files eligible for private encrypted storage: '.count($inspection['public']));
    $this->info('Already private: '.count($inspection['private']));
    $this->info('Missing or unrecognized public files: '.count($inspection['missing']));

    if (! $this->option('apply')) {
        $this->comment('Dry run only. Back up the database and files, then rerun with --apply to migrate and remove public copies.');

        return Command::SUCCESS;
    }

    $result = $migration->migrate();
    $this->info('Migrated files: '.$result['migrated']);
    $this->info('Updated applicant document references: '.$result['updated_references']);
    $this->info('Removed public copies: '.$result['deleted_sources']);

    if ($result['missing'] > 0) {
        $this->error('Some applicant document paths could not be matched to a supported public file. Review them before deployment.');
    }

    if ($result['source_delete_failures'] > 0) {
        $this->error('Some public copies could not be deleted. They remain publicly accessible and require manual cleanup.');
    }

    return $result['missing'] > 0 || $result['source_delete_failures'] > 0
        ? Command::FAILURE
        : Command::SUCCESS;
})->purpose('Encrypt and move applicant-referenced public documents to private storage');

Artisan::command('admin:mfa:enable-totp {username} {--rotate}', function (AdminMfaService $mfa) {
    $admin = Admin::query()
        ->where('username', $this->argument('username'))
        ->where('role', 'admin')
        ->first();

    if (! $admin) {
        $this->error('Administrator account not found.');

        return Command::FAILURE;
    }

    if ($admin->totp_confirmed_at && ! $this->option('rotate')) {
        $this->error('Authenticator MFA is already configured. Use --rotate only when replacing it.');

        return Command::FAILURE;
    }

    $provisioning = $mfa->provision($admin);

    $this->warn('Set up the authenticator app with this key or provisioning URI. Treat both as secrets.');
    $this->line('Manual key: '.$provisioning['secret']);
    $this->line('Provisioning URI: '.$provisioning['provisioning_uri']);
    $this->warn('Save these one-time recovery codes somewhere private. They will not be shown again.');

    foreach ($provisioning['recovery_codes'] as $code) {
        $this->line($code);
    }

    return Command::SUCCESS;
})->purpose('Configure authenticator-app MFA and recovery codes for an administrator');
