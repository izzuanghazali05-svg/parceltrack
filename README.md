# ParcelTrack Lite Module 1: Login and User Management

This is the integrated ParcelTrack Lite project for Modules 1, 2 and 3, using PHP 8.1+ and MySQL 8. Module 1 provides Seller, Rider and Admin authentication; Module 2 provides parcel registration and public status-only tracking; Module 3 provides rider assignment, delivery updates and proof photos.

## Requirements

- PHP 8.1 or later with `pdo_mysql`, `mbstring`, `fileinfo`, and `gd` (GD re-encodes proof photos). On Windows, also enable `mysqli` only if you use the legacy starter-kit installer; this integrated app's DB setup uses Workbench and PDO.
- MySQL 8.0 or later
- HTTPS in deployment
- A web server whose document root is this folder's `public/` directory

The supplied project and rubric leave the stack to each group and allow PHP + MySQL. PHP/PDO was selected for this implementation. Document instructions were treated as project requirements; the rubric also calls for security tests and a live demonstration, which remain course submission work.

## Setup

1. In MySQL Workbench, create database `parceltrack` and a least-privilege database account. Select `parceltrack` as the default schema. Apply `schema.sql` once to create Module 1's `users` and `auth_throttle` tables. Then open and apply `integration_schema.sql` to add `parcels`, `status_history`, `rate_limits`, and the read-only `users_compat` view. The completed database has **five tables and one view**. The M2 and M3 archive schemas are standalone prototypes; **do not run them** against this integrated database because they recreate an incompatible `users` table.
2. Set these environment variables in the web server's protected environment. Do not place production secrets in source control:
   - `APP_ENV=production`
   - `APP_KEY` to a random secret of at least 32 characters
   - `DB_DSN=mysql:host=127.0.0.1;port=3306;dbname=parceltrack;charset=utf8mb4`
   - `DB_USER` and `DB_PASSWORD`
   - `SESSION_SECURE_COOKIE=1`
   For local HTTP only, set `SESSION_SECURE_COOKIE=0`.
3. Create the first administrator from a private server terminal:

   ```sh
   php bin/create_admin.php admin "ParcelTrack Administrator"
   ```

   The script hides password input on Unix-like terminals. On Windows, enter it in a private terminal because input is visible. Remove or restrict access to the bootstrap script after the first administrator is created. Do not invoke it through the web server; it exits unless run by PHP CLI.
4. The PHP account must have SELECT/INSERT/UPDATE/DELETE access to `parceltrack.*`; create/alter schema objects in Workbench as the database administrator. Set `upload_max_filesize=6M` and `post_max_size=7M` for M3 proof photos. For local use, run `php -S 127.0.0.1:8000 -t public` from this folder and open `http://127.0.0.1:8000/login.php`. For deployment, configure Apache/Nginx to serve only `public/`. Keep `src/`, `views/`, `bin/`, schemas and configuration outside the document root. Enable HTTPS and turn off PHP error display in production.

`SESSION_SECURE_COOKIE=0` is intended only for local HTTP development. The `__Host-` cookie name is used when secure cookies are enabled. The sample environment file is illustrative; PHP does not load `.env` automatically, so configure values through the host, container secret store, or process manager.

## Routes

| Route | Access | Purpose |
| --- | --- | --- |
| `GET/POST /login.php` | Public | Sign in with a username and password |
| `GET/POST /register.php` | Public | Create a Seller account |
| `GET /my_parcels.php`, `GET/POST /register_parcel.php`, `GET /my_parcel.php` | Seller | Register and view own parcels |
| `GET/POST /track.php` | Public | Track status history only |
| `GET /rider_parcels.php`, `GET/POST /rider_parcel.php` | Rider | View assigned deliveries and update status |
| `GET /admin_assign.php`, `GET /admin_parcel.php` | Admin | Assign riders and inspect delivery history |
| `GET /proof_photo.php` | Admin, owning Seller, or contributing Rider | View authorized proof photos |
| `POST /logout.php` | Signed in | Destroy the session and expire its cookie |
| `GET/POST /change-password.php` | Any signed-in role | Verify current password and set a new one |
| `GET /admin/dashboard.php` | Admin | Admin landing page |
| `GET/POST /admin/create-rider.php` | Admin | Create a Rider account |

## Security controls

- Every SQL operation that contains values uses PDO prepared statements with emulated prepares disabled.
- Passwords use PHP `PASSWORD_DEFAULT` hashing and `password_verify`; no password is written to logs.
- Passwords are at least 10 characters and at most 72 bytes. `PASSWORD_DEFAULT` currently uses bcrypt, which truncates inputs after 72 bytes; rejecting longer values avoids two different long passwords becoming equivalent.
- Successful login regenerates the session ID. Cookies use HttpOnly and SameSite=Lax; production uses Secure and the `__Host-` prefix.
- Logout accepts POST only, checks a CSRF token, clears session data, expires the cookie, then destroys the session.
- `require_login()` reloads the active account and auth version from the database on every protected route. `require_role('Admin')` enforces the role server-side. Incrementing `auth_version` on password change invalidates other sessions.
- Login failures are limited per keyed digest of the normalized username and source address. The default threshold is five failures in a 15-minute window followed by a 15-minute lock. Raw username/password/IP are not stored in the throttle table.
- CSRF tokens protect all state-changing POST routes. HTML output is encoded with `htmlspecialchars`; security headers include a restrictive CSP.
- User-visible authentication errors are generic. Exceptions and technical details go only to the server error log. Authentication logs contain event, account ID when available, role, timestamp and request ID, without passwords or full personal data.

For deployments behind a reverse proxy, do not trust a client-supplied forwarding header for the login rate-limit identity. If proxy-aware IP handling is added, accept forwarded addresses only from explicitly trusted proxies.

## Applying guards to integrated routes

Every protected route must load `src/auth.php` and call `require_login()` before reading or changing protected data. Then call `require_role('Admin')` or another allowed-role list on the server before the route action. Example:

```php
require_once __DIR__ . '/../src/auth.php';
$user = require_role('Admin');
// Admin-only database work starts here.
```

The M2/M3 compatibility bridge translates their legacy helper calls into Module 1 authentication. The `users_compat` view maps Module 1 account IDs, usernames and roles for read-only module queries. Parcel ownership and rider assignment are checked in the data queries on each request.

## Scope notes

The case study says departed Rider accounts should be disabled. `users.is_active` supports disabling an account, and the guard rejects inactive accounts, but account-disable administration is outside the requested Module 1 functions. Password recovery, MFA, email verification, and deployment infrastructure are also outside this module.
