<?php

return [
    'accounts' => [
        'admin' => env('SEED_ADMIN_PASSWORD'),
        'loan_officer' => env('SEED_LOAN_OFFICER_PASSWORD'),
        'credit_officer' => env('SEED_CREDIT_OFFICER_PASSWORD'),
    ],
    'emails' => [
        'admin' => env('SEED_ADMIN_EMAIL'),
        'loan_officer' => env('SEED_LOAN_OFFICER_EMAIL'),
        'credit_officer' => env('SEED_CREDIT_OFFICER_EMAIL'),
    ],
];
