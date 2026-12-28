# Read Realm — Local Setup (Windows / XAMPP / MySQL or MariaDB)

## Requirements
- PHP 8.2 or newer with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, and `tokenizer` enabled.
- Composer 2.
- MySQL 8+ or MariaDB 10.4+ (XAMPP's MariaDB is supported through Laravel's MySQL driver).
- Node.js 20+ and npm if you need to compile frontend assets.

## First-time setup
1. Extract the project folder.
2. Start Apache and MySQL from XAMPP (Apache is optional if using `php artisan serve`; MySQL is required).
3. Open phpMyAdmin and create a database named `read_realm_app` with collation `utf8mb4_unicode_ci`.
4. Copy `.env.example` to `.env`. The example is configured for local MySQL with `root` and an empty password; change `DB_USERNAME` and `DB_PASSWORD` if your local setup differs.
5. In a terminal opened in the project directory, run:
   ```bash
   composer install
   php artisan key:generate
   php artisan storage:link
   php artisan migrate --seed
   ```
6. To compile assets, run `npm install` then `npm run build`.
7. Start the application with `php artisan serve` and open `http://127.0.0.1:8000`.

## Existing database dump
The included `database/exports/read_realm_app.sql` is a sanitized copy of the supplied MariaDB 10.4.32 dump. It omits the old session row and resets the local owner password to the documented development password. If you choose to import it in phpMyAdmin, create/select `read_realm_app` and import this SQL file first, then run:
```bash
php artisan migrate
```
Do **not** run `migrate:fresh` against an imported database; it drops all tables and data. The translation migrations copy legacy book/category text into Arabic translation rows before removing the old columns.

## Local owner account
On a brand-new empty database, the seeder creates:
- Phone: `0900000000`
- Password: `12345678`

The included SQL import sets the local owner password to the same development password shown above. The seeder does not reset existing passwords when run again.

## OTP in local development
Registration and password-reset verification codes are written to `storage/logs/laravel.log` for local testing. No SMS provider is configured in this project. A production deployment must integrate an SMS gateway, rate limiting, and operational secrets before enabling public registration.

## Important notes
- Admin web pages require a verified `library_owner` account. Sign in at `/admin/login`.
- The API uses Sanctum bearer tokens.
- Online payments are **not** integrated with a payment gateway. The owner/admin workflow records payment status manually; do not treat a client-supplied payment reference as proof of payment.
- Run the automated tests with `php artisan test` after installing Composer dependencies and configuring the database.
