# Member 2 – Authentication & Member Management

Merge into the repo on `feature/m2-authentication`. This version is aligned with M7's `feature/m7-security` files (PDO, CSRF, error handler).

## Setup
1. `cp config/database.example.php config/database.local.php` (M7's file) and `cp config/app.example.php config/app.local.php`. Both are git-ignored.
2. Import M5's `schema.sql`, create the `logs/` folder (already included, with `.gitkeep`), then `php database/seeds/m2_test_accounts.php`.
3. Tests: `php tests/m2/validation_test.php`; with the site running `BASE=http://localhost/JejakSarawak DBCMD="mysql -u root jejaksarawak" bash tests/m2/http_flow_test.sh` (dev database only).

## Integration contract (single source of truth)
| Need | Use | File |
|---|---|---|
| Start of every page | `require_once __DIR__ . '/../includes/bootstrap.php';` | `includes/bootstrap.php` |
| Database | `global $pdo;` (M7) or `db()` – same connection | `config/database.php` (M7), `includes/db.php` |
| DB credentials | array in `config/database.local.php` | M7 |
| CSRF in forms | `<?= csrfField() ?>` (field name `csrf_token`) | `includes/csrf.php` |
| CSRF in handlers | `requireValidCSRF()` | M7 |
| CSRF for Fetch | header `X-CSRF-Token: <generateCSRFToken()>` | M7 + M2 addition |
| Require login | `require_login()` → user array | `includes/auth.php` |
| Require administrator | `require_admin()` → user array (403 for members, redirect for guests) | `includes/auth.php` |
| Require buyer (BR05) | `require_active_member()` | `includes/auth.php` |
| Current user | `auth_user()` → `user_id, full_name, email, phone, address, postcode, city, state, role, status` or `null` | `includes/auth.php` |
| Shortcuts | `auth_user_id()`, `auth_is_admin()` | `includes/auth.php` |
| Errors | `includes/error.php` (M7) logs to `logs/php-errors.log`, shows a generic message | M7 |
| Output / URLs | `e()`, `url('/path')`, `redirect()`, `login_url($next)`, `flash_set()` | `includes/helpers.php`, `session.php` |

**Session:** cookie `JEJAKSID`; `$_SESSION['uid']` (int user ID), `login_time`, `last_activity`, `csrf_token`, `flash`. Role and full name are deliberately NOT in the session (always read from `auth_user()`, so changes and suspensions apply instantly).
**Endpoints:** `/auth/login.php`, `/auth/logout.php` (POST + CSRF only), `/auth/register.php`, `/auth/profile.php`, `/auth/change_password.php`, `/admin/login.php`.

## Changes M7 needs to approve
* `includes/session.php`: keeps M7's cookie flags; adds cookie name, strict mode, timeouts, `session_reset_anonymous()`, flash helpers.
* `includes/csrf.php`: keeps M7's three functions and key; adds `csrfField()` and `X-CSRF-Token` header support.
* `includes/error.php` and `config/database.php`: unchanged copies of M7's.

## Other contracts
* **M3:** define `cart_merge_guest_into_member(string $guestSessionId, int $userId): void` in `cart/cart_functions.php` (fallback exists meanwhile). JSON endpoints should return their own 401 JSON using `auth_user()`.
* **M4:** call `require_active_member()` before and inside the checkout transaction.
* **M6:** set `ADMIN_HOME` in `config/app.php`.

## `.gitignore`
`*.sql` is ignored; add `!database/schema/*.sql` and `!database/seeds/*.sql`.
