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

Loan officer, field agent, and credit officer accounts sign in with their username and password. Administrator sign-in requires a second factor after the password: a six-digit email code, an authenticator-app code, or a one-time recovery code. Email codes expire after 10 minutes. TOTP secrets and recovery-code hashes are encrypted in the database; recovery codes are shown only once. Passwords are hashed before they are stored for every role. Admins create and edit accounts from **Manage Users** on the admin dashboard; self-registration is disabled. Password recovery still requires a unique, accessible email address.

To configure authenticator MFA for an administrator, run this command from a secure server terminal and save the displayed recovery codes privately:

```powershell
php artisan admin:mfa:enable-totp admin-username
```

The command displays the authenticator setup key and provisioning URI once. Do not paste either into chat, email, logs, or source control. To replace an existing authenticator and invalidate its old recovery codes, use `--rotate`.

Forgot-password links are available on the admin, loan officer, and credit officer login pages. Configure a recovery email on an existing account with:

```powershell
php artisan migrate
php artisan account:set-email loanofficer your-address@example.com
```

Replace `loanofficer` with the account's username. The legacy `admin:set-email` command is also supported for any account role. Set an administrator's MFA and recovery email with `php artisan admin:set-mfa-email admin-username admin@example.com`. Admins must provide an initial password when creating a user and share it through a secure channel.

Seeded production accounts require `SEED_ADMIN_EMAIL`, `SEED_LOAN_OFFICER_EMAIL`, and `SEED_CREDIT_OFFICER_EMAIL`, in addition to their password variables. Configure `MAIL_MAILER`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, and `MAIL_FROM_NAME` in `.env` or the hosting provider's secret environment settings. Admin MFA and password recovery use this mail configuration; the sender address must be accepted by your mail provider. Final loan approval and rejection notifications are sent synchronously after the decision is saved; approval emails show the payout after the processing fee and the term in weeks, while rejection notifications include the recorded reason. A mail outage does not reverse a loan decision or remove the authenticator/recovery-code sign-in options. Admin MFA email delivery remains queued, so keep `QUEUE_CONNECTION=database` and run a supervised queue worker in production:

```powershell
php artisan queue:work --tries=3 --timeout=90
```

Monitor failed deliveries with `php artisan queue:failed`; after fixing SMTP, retry them with `php artisan queue:retry all`.

Use your mail provider's current SMTP host, authentication, and security settings. For port 465 use implicit TLS (`MAIL_SCHEME=smtps`); for port 587 use STARTTLS (`MAIL_SCHEME=smtp`). This application reads `MAIL_SCHEME`; setting only `MAIL_ENCRYPTION` will not configure its SMTP transport. The `.env.example` values are placeholders. Never commit a real mailbox password; rotate any credential previously exposed in Git history. After changing environment values, clear Laravel's cached configuration with `php artisan config:clear` and restart the app (or rebuild the config cache for production).

## Applicant document encryption

Applicant documents uploaded from either application form are encrypted with Laravel's authenticated AES-256 encryption before being written to the private local disk. Downloads are decrypted only through the authenticated document route. Uploads fail if the document encryption key is missing or invalid; they are never silently stored unencrypted.

Set `DOCUMENTS_ENCRYPTION_KEY` to a separate base64-encoded 32-byte key in the hosting provider's secret environment settings. Generate one with:

```powershell
php -r "echo 'base64:'.base64_encode(random_bytes(32)), PHP_EOL;"
```

Do not reuse `APP_KEY`, commit this key, or store it beside document backups. Back it up securely and separately: losing it makes encrypted documents unrecoverable. Do not rotate it without first planning how existing documents will be re-encrypted. Files already stored by older versions are not retroactively encrypted; migrate any legacy documents before bringing them into production.

### Migrate legacy applicant documents

The migration command considers only files referenced by applicant document fields. It does not move site images, public forms, or other unreferenced files. First back up the database and files, then put the app in maintenance mode and run the dry run:

```powershell
php artisan applicants:migrate-public-documents
```

Review the counts. To encrypt the referenced files into private storage, update their database paths, and remove their public copies:

```powershell
php artisan applicants:migrate-public-documents --apply
```

Do not resume traffic until the command reports no missing/unrecognized paths or source-deletion failures. Files not referenced by an applicant record are deliberately left untouched and need separate review.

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
