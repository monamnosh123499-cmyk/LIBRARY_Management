# Read Realm — Merge and Repair Report

## Scope and input sources
- `LIBRARY1.zip` and `LIBRARY222.zip` were merged into the Laravel project.
- The supplied `read_realm_app.sql` dump was inspected. It is a MariaDB 10.4.32 export generated on 2026-12-27. It contains an owner user and migration history, but no book, category, order, or favorite records.
- The dump's migration repository marks migrations through `2026_12_24_200825_add_returned_at_to_order_items_table` as applied. The schema still has the legacy `books.name/author/description` and `categories.name/description` columns, while the merged source has later translation migrations pending.

## Repairs made

### 1. Database compatibility and data preservation
**Before:** The merged translation migrations created translation tables and then dropped legacy text columns without copying existing text. An upgrade from the supplied SQL database could therefore lose book/category names and descriptions.

**After:** The book and category translation migrations now copy existing legacy values into Arabic translation rows before the following migrations remove legacy columns. Category translation descriptions are retained instead of being dropped. Column removals are conditional, making the migration path compatible with both the supplied legacy schema and a fresh schema.

**Why Arabic is used for imported legacy values:** The old schema had one language field and no locale metadata. The dump does not identify whether each string was Arabic or English. Preserving it as one fallback translation avoids inventing a language classification; administrators can add/edit the English translation later.

### 2. Duplicate Sanctum migration
**Before:** The project migration filename was `2026_12_12_095013_create_personal_access_tokens_table.php`, while the supplied database history records `2026_12_13_101631_create_personal_access_tokens_table`. Laravel would consider the differently named file pending and try to create an already existing table.

**After:** The project migration filename now matches the migration name already recorded in the supplied SQL dump.

### 3. Seeders
**Before:** `BookSeeder` attempted to create `books.name`, `books.author`, `books.description`, and `categories.name`, which are no longer fillable/current columns after translation migration. `OwnerLogInInformationSeeder` searched by all attributes including plaintext password and could collide with the unique phone number of an existing owner.

**After:** `BookSeeder` creates base book/category rows and their `ar`/`en` translation rows, and can be run repeatedly without creating duplicate seeded translations. The owner seeder now finds the account by unique phone and only applies default credentials when no such account exists.

### 4. PHP 8.2 compatibility
**Before:** `Book.php` used PHP's `#[Override]` attribute even though the Composer platform allows PHP 8.2.

**After:** Removed the attribute so the declared PHP 8.2 minimum is consistent with the source.

### 5. Admin access control
**Before:** Admin CRUD/order routes were publicly reachable without authentication or owner-role checks. No browser-based admin login flow was supplied.

**After:** Added a session-based admin login/logout controller and login page. All `/admin/*` management routes now require both `auth` and `owner` middleware. The owner middleware safely rejects missing/non-owner users.

### 6. Admin orders page
**Before:** The admin order controller rendered `admin.orders.index`, but that Blade view did not exist.

**After:** Added the missing order index view with filters, order/customer/item details, and state/payment actions. Book titles are read from translation rows rather than removed `books.name` columns.

### 7. Inventory and payment state transitions
**Before:** Inventory deduction logic existed in more than one place, and the shared service referenced the removed `Book.name` field in an error message. Admin payment marking did not enforce the same payment-method timing rules as the API workflow.

**After:** Owner shipping now uses the shared inventory service; the service uses translated book names and row locks. Admin order status and payment updates now re-check state under a database transaction and row lock. Cash-on-delivery payment can only be marked after shipment; electronic payment can only be marked before shipment, and electronic orders cannot ship until marked paid.

## Local MySQL/MariaDB setup
- `.env.example` and the default database connection now target local MySQL/MariaDB and database `read_realm_app`.
- Included a sanitized SQL import at `database/exports/read_realm_app.sql`; it preserves the supplied schema/migration history and owner account, removes the stale session record, and resets the local owner password to the documented development credential.
- Added `README_LOCAL_SETUP.md` with Windows/XAMPP setup and safe import/migration instructions.
- The supplied SQL dump is MariaDB, not Oracle MySQL; XAMPP MariaDB is supported by Laravel's MySQL PDO driver.

## Validation performed
- PHP syntax lint was run after changes for all project PHP files.
- Static source checks confirmed the missing admin orders view and admin login flow are present, admin routes are protected, and no active runtime code references removed `Book.name` or `Category.name` columns directly.
- PHP runtime available in this workspace: PHP 8.4.24. Composer is not installed here.
- `pdo_mysql` is not installed in this workspace, so a real MySQL/MariaDB migration run, Laravel boot, HTTP feature tests, and full integration tests could not be executed here.
- No production SMS provider or payment gateway credentials/integration were supplied. OTP codes remain in the local Laravel log for development; payments are manually marked by the owner/admin.

## Remaining verification required on the user's Windows machine
1. Install Composer dependencies (`composer install`).
2. Enable `pdo_mysql` in the local PHP/XAMPP configuration.
3. Create `read_realm_app`, import the supplied SQL dump if retaining its owner account, then run `php artisan migrate` (not `migrate:fresh`).
4. Run `php artisan test` and manually test registration/OTP, login, catalogue, order creation, shipping, payment, receipt, and returns.
5. Configure a real SMS provider and payment gateway before any production deployment.

## Final status
The source-level defects identified in the merge review have been repaired. This archive is prepared for local MySQL/MariaDB setup, but it is **not certified as fully runtime-tested** because Composer and the MySQL PDO extension were unavailable in the build environment.
