# Security Audit Report — Royall Coffe / TE_NANG Coffee – Eatery POS

**Date:** 2026-12-23  
**Framework / Runtime:** Laravel 13.49.0 | PHP 8.5.12 | SQLite (Local) / MySQL (Prod) | Laravel Reverb + Echo  
**Git Branch:** `security-audit-remediation`  

---

## 1. Executive Summary

An authorized, full-scope security audit, vulnerability assessment, and remediation was conducted on the Laravel Coffee Shop POS & Management System (`d:\project_jhon_laravel`). The application handles multi-role staff operations (`owner`, `cashier`, `kitchen`, `waiter`), public QR table ordering (`/order/{table_id}`), real-time WebSocket broadcasting via Laravel Reverb, inventory management, financial reporting, and user administration.

During the initial reconnaissance and code audit, **7 confirmed security findings** were identified across Business Logic, Access Control, Rate Limiting, File Upload / URL Validation, Infrastructure/Headers, Audit Logging, and Deployment Scripting—including **1 Critical** unauthenticated payment/kitchen bypass vulnerability on the public QR order endpoint and **1 High** broken access control vulnerability on order status/payment mutations.

All 7 findings were remediated directly in the codebase and verified through a new automated PHPUnit security & regression test suite (`11 tests, 60 assertions — 100% PASS`).

---

## 2. Attack Surface Inventory

| Surface | Endpoints / Routes | Auth / Role | Key Operations |
| :--- | :--- | :--- | :--- |
| **Authentication** | `GET /login`, `POST /login`, `POST /logout` | Public / Session | Staff authentication, session regeneration |
| **Public QR Ordering** | `GET /order/{table_id}`, `POST /api/public/orders`, `POST /api/public/tables/{table}/call-waiter` | Unauthenticated | Customer menu browsing, QR order submission, call waiter |
| **POS Terminal** | `GET /dashboard/pos`, `POST /api/orders` | `owner`, `cashier` | Paid order creation, discount application, stock deduction |
| **Kitchen Display (KDS)** | `GET /dashboard/kds`, `GET /api/orders`, `PATCH /api/orders/{order}` | `owner`, `cashier`, `kitchen` | View confirmed orders, transition `new -> preparing -> ready -> completed` |
| **Waiter Dashboard** | `GET /dashboard/waiter`, `PATCH /api/orders/{order}`, `POST /api/tables/{table}/clear-call` | `owner`, `waiter` | Confirm QR payments (`is_continued=true`), clear table calls |
| **Management & Reports** | `/dashboard/products`, `/dashboard/tables`, `/dashboard/reports`, `/dashboard/users` & `/api/*` | `owner` | CRUD products/categories/tables/users, upload images, financial exports |
| **Realtime WebSockets** | Reverb (`orders`, `tables`, `table.{id}`) | Public Channels | Broadcast `OrderCreated`, `OrderUpdated`, `TableUpdated` |

---

## 3. Severity Distribution

| Severity | Found | Fixed & Verified | Remaining |
| :--- | :---: | :---: | :---: |
| **CRITICAL** | 1 | 1 | 0 |
| **HIGH** | 1 | 1 | 0 |
| **MEDIUM** | 3 | 3 | 0 |
| **LOW** | 2 | 2 | 0 |
| **Total** | **7** | **7** | **0** |

---

## 4. Files Modified / Added

- `app/Http/Controllers/Api/OrderController.php` — Split `storePublic()` from `store()`, enforced server-side price/tax/discount/active-product checks, role-based mutation guards, and KDS state machine.
- `app/Http/Controllers/Api/ProductController.php` — Hardened `uploadImage()` (`mimes:jpeg,png,jpg,webp`, `max:2048`, `getimagesize()`) and `image_url` (`url:http,https`).
- `app/Http/Controllers/Api/UserController.php` — Increased minimum password length to 8, normalized email, added audit logging.
- `app/Http/Controllers/AuthController.php` — Added audit logging for login success/failure.
- `app/Http/Middleware/SecurityHeaders.php` — Added HTTP security headers middleware.
- `app/Providers/AppServiceProvider.php` — Defined `login`, `public-order`, and `call-waiter` rate limiters.
- `bootstrap/app.php` — Registered `SecurityHeaders` globally.
- `config/logging.php` — Added `audit` daily log channel (`storage/logs/audit.log`, 90-day retention).
- `routes/web.php` — Bound `storePublic`, rate limiters, and `role:owner,cashier,waiter` on table status updates.
- `deploy-ubuntu.sh` — Escaped MySQL password interpolation and enabled `SESSION_ENCRYPT=true` + `SESSION_SECURE_COOKIE=true` (when SSL enabled).
- `.env` — Enabled `SESSION_ENCRYPT=true`.
- `tests/Feature/ExampleTest.php` & `tests/Feature/SecurityAuditTest.php` — Added automated security & regression tests.

---

## 5. Production Deployment Recommendations

1. Deploy using [deploy-ubuntu.sh](file:///d:/project_jhon_laravel/deploy-ubuntu.sh) with HTTPS (`USE_SSL=y`) so `SESSION_SECURE_COOKIE=true` and `wss://` (Reverb over TLS) are enforced.
2. Periodically run `composer audit` and `npm audit` in an environment with internet access and sufficient disk space.
3. Monitor `storage/logs/audit-*.log` for repeated failed logins or anomalous discount/cancellation activity.
4. Keep `APP_DEBUG=false` and `APP_ENV=production` in production `.env`.
