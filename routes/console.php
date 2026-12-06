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

Artisan::command('admin:set-mfa-email {username} {email}', function (string $username, string $email) {
    $admin = Admin::query()
        ->where('username', $username)
        ->where('role', 'admin')
        ->first();

    if (! $admin) {
        $this->error("Admin account '{$username}' was not found.");

        return Command::FAILURE;
    }

    $validator = Validator::make(
        ['email' => $email],
        ['email' => ['required', 'email', 'max:255', Rule::unique('admins', 'email')->ignore($admin->getKey())]]
    );

    if ($validator->fails()) {
        $this->error($validator->errors()->first('email'));

        return Command::FAILURE;
    }

    $admin->email = $email;
    $admin->save();

    $this->info("MFA email configured for admin account '{$username}'.");

    return Command::SUCCESS;
})->purpose('Set the email address used for admin multi-factor login');
