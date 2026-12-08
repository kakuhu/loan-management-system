<?php

use App\Models\Admin;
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
