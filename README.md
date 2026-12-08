<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Account login and password recovery

Admin, loan officer, field agent, and credit officer accounts sign in with their username and password. Passwords are hashed before they are stored for every role. Admins create and edit accounts from **Manage Users** on the admin dashboard; self-registration is disabled. Each account needs a unique, accessible email address to use password recovery.

Forgot-password links are available on the admin, loan officer, and credit officer login pages. Configure a recovery email on an existing account with:

```powershell
php artisan migrate
php artisan account:set-email loanofficer your-address@example.com
```

Replace `loanofficer` with the account's username. The legacy `admin:set-email` command is also supported for any account role. Admins must provide an initial password when creating a user and share it through a secure channel.

Seeded production accounts require `SEED_ADMIN_EMAIL`, `SEED_LOAN_OFFICER_EMAIL`, and `SEED_CREDIT_OFFICER_EMAIL`, in addition to their password variables. Configure the `MAIL_*` settings in `.env` to deliver reset links. With the default `MAIL_MAILER=log`, reset links are written to `storage/logs/laravel.log` rather than sent to an inbox.

For an Infomaniak mailbox, the current [Infomaniak mail settings guide](https://faq.infomaniak.com/468) recommends SMTP host `mail.infomaniak.com`, authentication with the full email address, and port `587` with STARTTLS. Configure the hosting provider's secret environment settings with `MAIL_MAILER=smtp`, `MAIL_SCHEME=smtp`, `MAIL_HOST=mail.infomaniak.com`, `MAIL_PORT=587`, `MAIL_USERNAME` set to the full mailbox address, `MAIL_PASSWORD` set to a dedicated device password, and `MAIL_FROM_ADDRESS` set to that mailbox. Port `465` uses implicit TLS instead (`MAIL_SCHEME=smtps`). This application reads `MAIL_SCHEME`; setting only `MAIL_ENCRYPTION` will not configure its SMTP transport. Never commit the mailbox password or put it in chat. After changing environment values, clear Laravel's cached configuration with `php artisan config:clear` and restart the app (or rebuild the config cache for production).

## Applicant document encryption

Applicant documents uploaded from either application form are encrypted with Laravel's authenticated AES-256 encryption before being written to the private local disk. Downloads are decrypted only through the authenticated document route. Uploads fail if the document encryption key is missing or invalid; they are never silently stored unencrypted.

Set `DOCUMENTS_ENCRYPTION_KEY` to a separate base64-encoded 32-byte key in the hosting provider's secret environment settings. Generate one with:

```powershell
php -r "echo 'base64:'.base64_encode(random_bytes(32)), PHP_EOL;"
```

Do not reuse `APP_KEY`, commit this key, or store it beside document backups. Back it up securely and separately: losing it makes encrypted documents unrecoverable. Do not rotate it without first planning how existing documents will be re-encrypted. Files already stored by older versions are not retroactively encrypted; migrate any legacy documents before bringing them into production.

### Verify document encryption

Use only a harmless test file, never a real NRC, bank statement, or payslip. Run:

```powershell
php artisan test tests\Feature\EncryptedDocumentStorageTest.php
php artisan test tests\Feature\PublicLoanApplicationTest.php --filter=public_application_saves_details_and_private_supporting_documents
```

These tests check that stored bytes differ from the upload, an authorized download returns the original contents, and decryption fails with a different key. With the default local disk, encrypted files are under `storage\app\private\applicant-documents-encrypted` and have an `.enc` suffix; the application download route decrypts them for authorized users.

## Marketer loan terms and audit trail

The staff application form follows the 2026 marketer guide: principal amounts are ZMW 500–10,000 in ZMW 500 increments, interest is 32%, the processing fee is 2% and is deducted from the payout, and the term is fixed at five weeks. The system calculates the interest, fee, payout, total repayment, weekly repayment, and rounded daily repayment. The server validates the principal and calculates persisted terms independently of browser values.

Administrators can review the append-only **Audit Trail** from the admin dashboard. It records successful sign-ins/sign-outs and password resets, account changes, application submissions, loan workflow decisions, collateral-form replacements, and requests to download applicant documents. Audit entries capture actor, role, time, source address, and limited action metadata; they do not include passwords or applicant document contents. Run `php artisan migrate` when deploying to create the audit table.

Loan officers and field agents can search their own applications; credit officers can search all applications; admins can search recent applicants and approved loans. Searches accept applicant name, NRC, phone/contact, or numeric application ID. Applicant names on these lists open full application details. Credit officers and admins can view all applications, while loan officers and field agents are restricted to applications they created. Viewing details and downloading documents is audited.
