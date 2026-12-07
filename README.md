# Online Bike Rental System

**Student:** NDARIHORANYE THIERRY — Reg. No. 224008249
**Course:** Web Programming, BIT Year 3 (University of Rwanda, CBE) — **Repo:** `BIT-Y3-G1-224008249-BikeRental`

Customers rent bikes; staff manage the fleet. Built with **vanilla PHP 8 / MySQL / HTML5 / CSS3 / JavaScript** only (no frameworks), following the Day 1–10 course: three-tier architecture, MVC, PDO prepared statements, a JSON API with Fetch, and the security controls from Day 10.

## Features
- Register / login with `password_hash()` / `password_verify()`, session regeneration on login
- Full **CRUD** on all four entities: **users, bikes, customers, rentals**
- Rental workflow: start (bike claimed atomically in a transaction) → return (cost calculated, bike freed) or cancel
- **Live bike search** (`api-bikes` JSON endpoint + Fetch, debounce, AbortController), with a no-JavaScript fallback
- **Two role-specific dashboards** on the same `dashboard` route:
  - *Admin* — business overview: revenue (total + 30-day chart), fleet utilisation, top-earning bikes, maintenance alerts, team accounts, recent activity
  - *Staff* — front-desk console: ready/out/maintenance counters, quick actions, bikes currently out (time out, cost so far, one-click Return) and bikes ready to rent
- Roles: `admin` (everything, plus user management) and `staff`
- Redesigned UI: sidebar app shell with role-themed navigation (dark admin console, light staff console), split-screen sign-in, off-canvas mobile menu; client-side validation + authoritative server-side validation

## Requirements
PHP 8.1+ (with `pdo_mysql`), MySQL 5.7+/MariaDB 10.4+ (XAMPP works). No Composer needed (built-in PSR-4 style autoloader).

## Setup (XAMPP)
1. Copy this folder to `C:\xampp\htdocs\BikeRental` (or `/opt/lampp/htdocs/BikeRental`).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open phpMyAdmin → **Import** → run `database/schema.sql`, then `database/seed.sql`
   (or CLI: `mysql -u root < database/schema.sql && mysql -u root < database/seed.sql`).
4. Open **http://localhost/BikeRental/public/** (always through `http://localhost`, never `file://`).

### Database credentials
Defaults are in `config/config.php` and can be overridden with environment variables:

| Setting | Default | Env var |
|---|---|---|
| Host | `localhost` | `DB_HOST` |
| Database | `bike_rental` | `DB_NAME` |
| User | `root` | `DB_USER` |
| Password | *(empty — XAMPP default)* | `DB_PASS` |
| Timezone | `Africa/Kigali` | `APP_TZ` |

### Demo logins (from `seed.sql`)
| Username | Password | Role |
|---|---|---|
| `admin` | `Admin@123` | admin |
| `staff1` | `Staff@123` | staff |

Change these before any real deployment.

### Alternative: PHP built-in server
```
cd public && php -S localhost:8000      # then open http://localhost:8000/
```

## Folder structure
```
public/            web root: index.php (front controller) + assets/css, assets/js
src/
  bootstrap.php    autoloader, session, security headers
  Controllers/     coordinate request -> validation -> model -> response
  Models/          all SQL (prepared statements), return arrays
  Services/        Validator (reusable server-side rules)
  Support/         Database (PDO), Auth, Csrf, Flash, View, ErrorHandler, helpers
  Views/           templates (escape output with e()), no SQL
config/config.php  configuration (env overridable)
database/          schema.sql, seed.sql
docs/              TEST_PLAN.md, DEMO_SCRIPT.md
tests/             smoke_test.sh (automated HTTP checks)
```

## Architecture (three-tier + MVC)
Browser (HTML/CSS/JS, Fetch) → `public/index.php` front controller → Controller → Validator / Model → PDO → MySQL.
Views never touch the database; models never output HTML; controllers hold no SQL.

## Database design (3NF)
Entities and keys (exactly as specified in the brief):

| Table | PK | Other columns | Constraints |
|---|---|---|---|
| `users` | `user_id` | username, email, password_hash, role, created_at | username & email UNIQUE; role ENUM |
| `bikes` | `bike_id` | code, model, hourly_rate, status | code UNIQUE; hourly_rate > 0; status ENUM |
| `customers` | `customer_id` | full_name, phone, email | email UNIQUE |
| `rentals` | `rental_id` | bike_id (FK), customer_id (FK), start_time, end_time, total_cost, status | FKs `ON DELETE RESTRICT ON UPDATE CASCADE`; status ENUM |

Relationships: customer 1—N rentals, bike 1—N rentals (users are independent staff accounts).

**3NF justification:** every table has a single-column key; every non-key attribute depends on the key, the whole key and nothing but the key. Customer and bike details are stored once and referenced by FK, so there are no update/insert/delete anomalies. `rentals.total_cost` is a deliberate *historical snapshot* (billed hours × the rate at return time) so changing a bike's rate later cannot rewrite past invoices.
Indexes: `bikes(status)`, `rentals(status)`, `rentals(bike_id)`, `rentals(customer_id)` for list filters and history lookups.

**Billing rule:** every started hour is billed, minimum one hour (`ceil(seconds/3600) × hourly_rate`).

## Routes
All routes go through `public/index.php?route=NAME`.

| Route | Method | Purpose | Access |
|---|---|---|---|
| `login`, `register` | GET/POST | authentication | public |
| `logout` | POST | end session | logged in |
| `dashboard` | GET | summary | logged in |
| `bikes`, `bike-show`, `bike-form` | GET | list / detail / create-edit form | logged in |
| `bike-save`, `bike-delete` | POST | create+update / delete | logged in |
| `customers`, `customer-show`, `customer-form` | GET | list / detail+history / form | logged in |
| `customer-save`, `customer-delete` | POST | create+update / delete | logged in |
| `rentals`, `rental-show`, `rental-form` | GET | list / detail / form | logged in |
| `rental-save`, `rental-return`, `rental-cancel`, `rental-delete` | POST | start+edit / return / cancel / delete | logged in |
| `users`, `user-form` | GET | list / form | **admin** |
| `user-save`, `user-delete` | POST | create+update / delete | **admin** |
| `api-bikes` | GET | **JSON** bike search | logged in |

### JSON API
`GET index.php?route=api-bikes&search=trek&status=available`
```json
{"data":[{"id":1,"code":"BK-001","model":"Trek Marlin 5 Mountain","hourly_rate":1500,"status":"available"}],"meta":{"count":1}}
```
Status codes: `200` OK, `400` invalid `status`/too-long `search`, `401` not logged in, `405` wrong method, `500` generic message (details only in the private log).

## Security controls
| Risk | Control |
|---|---|
| SQL injection | PDO prepared statements everywhere; sort/field names whitelisted |
| XSS | `htmlspecialchars()` via `e()` on all output; JS builds DOM with `textContent` |
| CSRF | per-session token (`random_bytes`) checked with `hash_equals` on every POST (forms + logout + delete) |
| Passwords | `password_hash()` / `password_verify()`; generic "invalid username or password" message |
| Session | `HttpOnly`, `SameSite=Lax` (and `Secure` over HTTPS) cookie; `session_regenerate_id()` on login |
| Validation | client-side (convenience) + server-side `Validator` (authoritative) + DB constraints |
| Authorisation | `Auth::require()` / `Auth::requireAdmin()`; last admin cannot be deleted/demoted |
| Unsafe actions | delete/return/cancel are POST-only (GET returns 405) with confirmation |
| Info leaks | generic public errors; details logged to `storage-error.log` (git-ignored) |
| Concurrency | bike claimed with conditional `UPDATE ... WHERE status='available'` inside a transaction |

## Testing
- Manual/documented plan with 27 cases (23 automated + 4 manual): `docs/TEST_PLAN.md`
- Automated HTTP smoke tests (23 checks): with the app running and a freshly seeded DB:
  `BASE="http://localhost/BikeRental/public/index.php" bash tests/smoke_test.sh`

**Test evidence:** the 23 smoke tests (login, CSRF, validation, CRUD, duplicate handling, XSS escaping, JSON API, SQL-injection string, rental lifecycle, referential integrity, authorisation, 404/405) all passed — 23/23 — when run against the app on PHP 8.3.
> Note: that run used PHP's built-in server with an SQLite copy of the same schema because MySQL was not available in my build environment. Please re-run the smoke test once on your own XAMPP/MySQL install and paste the output here before submitting.

## Deployment / rollback checklist
1. Create DB and a least-privilege MySQL user (not `root`); import `schema.sql`; import `seed.sql` only for demo data.
2. Set `DB_*` env vars; set `APP_ENV=production`; make sure `display_errors` is off (already forced off in `bootstrap`/`ErrorHandler`).
3. Serve over HTTPS with `public/` as web root (so `src/`, `config/`, `database/` are not reachable).
4. Replace demo passwords. Take a DB backup (`mysqldump`) before any migration; keep it for rollback.

## Known limitations / next steps
No pagination on lists, no payment integration, no password-reset e-mail, rentals can't change bike after creation, no automated PHP unit tests.


## UI redesign notes
- Design tokens and all components live in `public/assets/css/style.css`; the shell is `src/Views/layout/layout.php` (guests get the split sign-in layout, signed-in users get the sidebar shell with a `role-admin` / `role-staff` body class).
- Dashboards: `src/Views/dashboard/admin.php` and `staff.php`, chosen by `DashboardController`. The 30-day revenue chart is inline SVG (no JS library).
- New model queries: `Rental::activeList/todayCounts/revenueByDay/topBikes`, `User::countStaff`. Icons come from the `icon()` helper.
- Permissions were not changed: this is a visual/UX redesign, so staff and admin can still use the same CRUD pages as before (only Users remains admin-only).
