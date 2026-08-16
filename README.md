# StitchFlow Backend (API)

Laravel API backend for StitchFlow - the mobile operating system for fashion
businesses. See `/README.md` (repo root) for the full product PRD.

This backend implements the **MVP slice only**: Authentication, CRM
(customers), Digital Measurements, Order/Production management, Payments
(manual recording), and Appointments - matching the "MVP" bullet in the
PRD's Development Roadmap. See **Not built yet** below for what's
intentionally deferred.

## Stack

- Laravel 13 / PHP 8.5
- Laravel Sanctum (token-based API auth)
- MySQL (intended production driver) - see `config/database.php` and the
  `.env` comments. SQLite is supported for a zero-setup local dev loop only.

## Data model

`users` (designer|customer role) · `customers` (a designer's CRM record for
a client - separate from `users`, since a client may not have their own
login) · `measurements` (versioned, flexible JSON `fields` bag) · `orders`
(status pipeline: pending → measurement → cutting → sewing → embellishment
→ ironing → quality_check → ready → delivered) · `order_status_histories`
(audit trail / timeline) · `payments` · `appointments`.

Every designer-owned resource (customers, orders, measurements, payments,
appointments) is scoped to the authenticated user's id, enforced via
Eloquent policies (`app/Policies/*`) and by always querying through the
`user()->customers()/orders()/appointments()` relationships. A `role`
middleware (`app/Http/Middleware/EnsureUserHasRole.php`) restricts the
CRM/production endpoints to `role=designer`.

## API

All endpoints are under `/api/v1`, Sanctum-protected except
`/auth/register` and `/auth/login`. Run `php artisan route:list --path=api`
for the full list. Highlights:

- `POST /auth/register`, `POST /auth/login`, `POST /auth/logout`, `GET /auth/me`
- CRUD: `/customers`, `/customers/{customer}/measurements` +
  `/measurements/{id}`, `/orders`, `/orders/{order}/payments` +
  `/payments/{id}`, `/appointments`
- `PATCH /orders/{id}/status` - also writes an `order_status_histories` row
- `GET /dashboard/summary` (designer-only) - single call that powers the
  mobile dashboard screen (today's revenue, outstanding balances, orders in
  production + due this week, today's deliveries, upcoming appointments,
  recent clients). Response shape is documented inline in
  `app/Http/Controllers/Api/V1/DashboardController.php`.

## Running it

```bash
composer install
cp .env.example .env   # if you don't already have one
php artisan key:generate

# Local dev (no MySQL server required):
#   .env already ships with DB_CONNECTION=sqlite pointing at
#   database/database.sqlite - just migrate and seed:
php artisan migrate --seed

# Production-shaped setup (MySQL):
#   uncomment the DB_CONNECTION=mysql block in .env, comment out the
#   sqlite lines, create the `stitchflow` database, then:
php artisan migrate --seed

php artisan serve
```

Demo login (created by `database/seeders/DatabaseSeeder.php`):

- **Designer:** `alex@stitchflow.test` / `password`
- **Customer:** `sarah@stitchflow.test` / `password`

The seeder also creates 5 CRM clients (Marcus Thorne, Elena Rostova, David
Chen, Sarah Jenkins, James Cooper), 20 orders across the production
pipeline (14 in production / 4 due this week / 2 due today), payments
totaling ₦2,400 collected today, ₦850 outstanding across 3 clients, and 5
appointments (2 today) - so `GET /dashboard/summary` returns realistic
numbers out of the box.

Run tests with `php artisan test` (feature tests cover register/login and
`/dashboard/summary`).

## Not built yet (Phase 3/4 per the PRD roadmap)

Intentionally out of scope for this slice - left as TODOs, not stubbed:

- **AI features** (pricing assistant, fashion assistant, business coach,
  marketing assistant, customer support bot)
- **Payment gateway integrations** (Paystack, Flutterwave) - the `payments`
  table already has `method` values for both so the schema won't need to
  change, but no gateway SDK/webhook is wired up
- **Firebase Cloud Messaging** push notifications
- **Offline-first sync**
- Phase 2 items also not built here: Reports, Expenses, Inventory, Staff
  management, in-app Calendar UI beyond the raw `appointments` CRUD
