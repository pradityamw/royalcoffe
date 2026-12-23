# Security Remediation Log

All fixes were implemented on branch `security-audit-remediation` while preserving existing POS, KDS, Waiter, QR Ordering, and Reverb realtime functionality.

## 1. VULN-001 (CRITICAL) — Public QR Order Hardening
- **Fix:** Separated `OrderController::storePublic()` for `/api/public/orders` and `OrderController::store()` for authenticated `/api/orders`.
- **Controls Enforced:**
  - `storePublic()` hardcodes `payment_status = 'unpaid'`, `is_continued = false`, `order_status = 'new'`, and `discount_percent = 0.0`.
  - Both methods verify `$product->is_active === true` and `$product->stock >= $qty` inside `DB::transaction` with `Product::lockForUpdate()`.
  - All prices, subtotals, discounts, and 10% tax are calculated strictly server-side from database records.

## 2. VULN-002 (HIGH) — Order & Table Authorization + State Machine
- **Fix:**
  - `OrderController::updateStatus()` blocks any mutation on `completed` or `cancelled` orders (`422`).
  - `kitchen` is blocked (`403`) from modifying `payment_status`, `payment_method`, or `is_continued`, and can only transition active confirmed orders along `new -> preparing -> ready -> completed` (or `cancelled`).
  - `waiter` is blocked (`403`) from advancing KDS production statuses, and can only confirm payment on `is_continued = false` QR orders.
  - `OrderController::index()` scopes `kitchen` to `is_continued = true` and `waiter` to `is_continued = false`.
  - `PATCH /api/tables/{table}/status` restricted to `role:owner,cashier,waiter`.

## 3. VULN-003 (MEDIUM) — Rate Limiting
- **Fix:** Configured named `RateLimiter` rules in `AppServiceProvider::boot()`:
  - `login`: 5 attempts/minute per `email|IP`.
  - `public-order`: 10 requests/minute per `IP`.
  - `call-waiter`: 5 requests/minute per `IP`.

## 4. VULN-004 (MEDIUM) — File Upload & Image URL Hardening
- **Fix:**
  - `ProductController::uploadImage()` enforces `mimes:jpeg,png,jpg,webp`, `max:2048`, and `getimagesize($file->getRealPath()) !== false`.
  - `ProductController::store()` and `update()` enforce `'image_url' => ['nullable', 'url:http,https', 'max:1000']`.

## 5. VULN-005 (MEDIUM) — Security Headers & Session Encryption
- **Fix:**
  - Created `App\Http\Middleware\SecurityHeaders` setting `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, and `Strict-Transport-Security` (when HTTPS).
  - Enabled `SESSION_ENCRYPT=true` in `.env` and `deploy-ubuntu.sh`.

## 6. VULN-006 (LOW) — Audit Logging
- **Fix:** Added `audit` daily log channel in `config/logging.php` and logged `auth.login_success`, `auth.login_failed`, `order.created`, `order.updated`, `user.created`, `user.updated`, and `user.deleted`.

## 7. VULN-007 (LOW) — Deployment Script Hardening
- **Fix:** Updated `deploy-ubuntu.sh` to escape single quotes in `DB_PASS` via heredoc stdin and set `SESSION_ENCRYPT=true` + `SESSION_SECURE_COOKIE=true` (when SSL enabled).
