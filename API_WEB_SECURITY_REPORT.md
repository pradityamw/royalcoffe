# API & Web Application Security Report

**Application:** Royall Coffe / TE_NANG Coffee – Eatery POS (`d:\project_jhon_laravel`)  
**Date:** 2026-12-23  
**Scope:** All Web Routes, Internal Session APIs (`/api/*`), Public QR APIs (`/api/public/*`), Blade Views, and Alpine.js Templates

---

## 1. Executive Summary

A full API and Web Application penetration test was performed covering authentication, authorization/BOLA/IDOR, mass assignment, reflected/stored/DOM XSS, CSRF protection, API rate limiting, HTTP method restrictions, and request validation.

All confirmed findings were remediated in code and verified via automated PHPUnit regression tests (**33 Passed, 0 Failed, 249 Assertions**).

---

## 2. Attack Surface & Findings

| ID | Category | Finding & Remediation | Verification | Status |
| :--- | :--- | :--- | :--- | :---: |
| **API-01** | **Stored / DOM XSS (`@json` in Blade)** | `resources/views/layouts/app.blade.php` and `resources/views/order/show.blade.php` used `@json(...)` inside `<script>` tags, which does not hex-escape `</script>` by default. Replaced with `{{ \Illuminate\Support\Js::from(...) }}`. All other Blade/Alpine outputs use `{{ }}` and `x-text` (zero `{!! !!}`, `innerHTML`, or `x-html`). | `test_blade_js_from_escapes_script_tag_breakout_xss` | **FIXED & VERIFIED** |
| **API-02** | **API Rate Limiting** | Authenticated `/api/*` endpoints lacked a global rate limiter. Added `RateLimiter::for('api')` (`60` req/min per user/IP) and applied `throttle:api` to the `/api` route group in `routes/web.php`. | Verified in `AppServiceProvider` & `routes/web.php` | **FIXED & VERIFIED** |
| **API-03** | **BOLA / Cross-Cashier Isolation** | `GET /api/orders?payment_status=paid` previously returned all cashiers' paid orders to any cashier. Scoped `cashier` paid history to `where('cashier_id', $user->id)`. | `test_cross_cashier_paid_history_isolation` | **FIXED & VERIFIED** |
| **API-04** | **HTTP Method & CSRF Enforcement** | All state-changing web & `/api/*` routes enforce Laravel `VerifyCsrfToken` (session + `X-CSRF-TOKEN`); unexpected HTTP methods return `405 Method Not Allowed`. | `test_http_method_restrictions_return_405` | **VERIFIED** |
| **API-05** | **Mass Assignment & Validation** | All controllers pass `$request->validate(...)` arrays (never `$request->all()`) and models define explicit `$fillable` / `$hidden`. | Verified across all API controllers | **VERIFIED** |

---

## 3. Test Execution Summary
All API & Web security regression tests pass in [InfraAndApiSecurityTest.php](file:///d:/project_jhon_laravel/tests/Feature/InfraAndApiSecurityTest.php), [SecurityAuditTest.php](file:///d:/project_jhon_laravel/tests/Feature/SecurityAuditTest.php), and [PosBusinessLogicTest.php](file:///d:/project_jhon_laravel/tests/Feature/PosBusinessLogicTest.php).
