# Authentication & Authorization Penetration Test Report

**Application:** Royall Coffe / TE_NANG Coffee – Eatery POS (`d:\project_jhon_laravel`)  
**Date:** 2026-12-23  
**Framework:** Laravel 13.49.0 | PHP 8.5.12  
**Test Environment:** Isolated SQLite `:memory:` with synthetic test accounts (no production accounts altered)

---

## 1. Executive Summary

A dedicated authentication and authorization penetration test was conducted against all login, logout, session management, password reset, middleware, Gate/Policy, and role-based access control (RBAC) surfaces of the POS application.

The assessment identified **5 authentication/authorization hardening gaps** (no critical unauthenticated bypasses remained after the prior security remediation, as `auth` and `RoleMiddleware` were active, but Laravel Policies, Gates, post-credential-change session invalidation, self-demotion protection, and login throttle key normalization needed strengthening). All gaps were remediated and verified with **20 automated PHPUnit tests (175 assertions — 100% PASS)**.

---

## 2. Scope & Objectives Evaluated

| Objective | Finding / Posture | Verification |
| :--- | :--- | :--- |
| **1. Authentication Mechanisms** | Session-based `web` guard (`Auth::attempt`) with `bcrypt`/Argon hashing (`User::$casts['password' => 'hashed']`), email normalized via `strtolower(trim(...))`. | `AuthController::login()` |
| **2. Brute-Force & Rate Limiting** | `throttle:login` (5 req/min per `email\|IP`), key normalized with `strtolower(trim(...))` to prevent case/whitespace bypass. | `test_login_brute_force_cannot_be_bypassed_by_case_or_whitespace` |
| **3. Password Reset Security** | Public self-service `/forgot-password` and `/reset-password` routes are intentionally not exposed (`404`); staff passwords are reset only by `owner` via `PUT /api/users/{user}`, which now purges target user sessions and rotates `remember_token`. | `test_password_reset_endpoints_are_not_exposed`, `test_owner_password_or_role_change_invalidates_target_user_sessions` |
| **4. Session Fixation & Expiration** | `session()->regenerate()` executed on login; `SESSION_ENCRYPT=true`, `http_only=true`, `same_site=lax`, `serialization=json`, `lifetime=120` min. | `test_session_fixation_protection_regenerates_session_id_on_login` |
| **5. Session Invalidation on Logout** | `POST /logout` requires `auth` middleware, logs `auth.logout`, calls `Auth::logout()`, `session()->invalidate()`, and `session()->regenerateToken()`. | `test_session_invalidation_after_logout_blocks_subsequent_access` |
| **6. Unauthorized Access to Protected Routes** | All `/dashboard/*` and `/api/*` routes enforce `auth` middleware (`302` to `/login` for web, `401` JSON for API). | `test_unauthenticated_access_to_all_protected_routes_is_blocked` |
| **7. Vertical Privilege Escalation** | `cashier`, `kitchen`, and `waiter` accounts blocked from all `owner` routes (`/dashboard`, `/dashboard/users`, `/dashboard/reports`, `/dashboard/products`, `/dashboard/tables`, `/api/users`, `/api/reports`, etc.). | `test_vertical_privilege_escalation_from_cashier_kitchen_waiter_to_owner_fails` |
| **8. Horizontal Escalation & Role Tampering** | Employees cannot view, modify, or delete other employees; `owner` cannot self-demote (`422`) or self-delete (`403`). | `test_horizontal_privilege_escalation_and_role_tampering_are_blocked` |
| **9. Direct URL Access** | Direct URL requests to restricted dashboards redirect to the user's `homeRoute()`; direct API requests return `403 Forbidden`. | Verified in `RoleMiddleware` & PHPUnit |
| **10. Gates, Policies & Middleware** | Implemented `UserPolicy`, `OrderPolicy`, `CafeTablePolicy`, `ProductPolicy`, and 7 named `Gate` abilities in `AppServiceProvider`, enforced in controllers via `Gate::authorize()`. | `test_gates_and_policies_enforce_strict_role_boundaries` |

---

## 3. Findings & Remediations

| ID | Severity | Finding | Remediation Implemented | Status |
| :--- | :---: | :--- | :--- | :---: |
| **AUTH-01** | **MEDIUM** | Missing Laravel `Policy` classes and `Gate` definitions (authorization relied only on route middleware and inline controller checks). | Created `UserPolicy`, `OrderPolicy`, `CafeTablePolicy`, `ProductPolicy` and registered 7 `Gate` abilities in `AppServiceProvider`; enforced `Gate::authorize()` in `UserController` and `OrderController`. | **FIXED & VERIFIED** |
| **AUTH-02** | **MEDIUM** | Updating a staff user's password or role (`PUT /api/users/{user}`) or deleting them did not purge their active `sessions` rows or rotate `remember_token`. | Updated `UserController::update()` and `destroy()` to delete matching `sessions` rows and rotate `remember_token`. | **FIXED & VERIFIED** |
| **AUTH-03** | **LOW** | `UserController::update()` did not block an `owner` from demoting their own role; `UserPolicy::delete()` needed explicit self-delete guard. | Added self-demotion guard (`422`) in `UserController::update()` and self-delete guard in `UserPolicy::delete()`. | **FIXED & VERIFIED** |
| **AUTH-04** | **LOW** | Login rate-limiter key and `Auth::attempt()` did not `trim()` whitespace on email input. | Normalized `email` with `strtolower(trim(...))` in both `AppServiceProvider` (`RateLimiter::for('login')`) and `AuthController::login()`. | **FIXED & VERIFIED** |
| **AUTH-05** | **LOW** | `POST /logout` lacked `auth` middleware and `auth.logout` audit logging. | Added `->middleware('auth')` on `POST /logout` in `routes/web.php` and `Log::channel('audit')->info('auth.logout', ...)` in `AuthController::logout()`. | **FIXED & VERIFIED** |

---

## 4. Automated Test Execution Summary

Command: `php artisan test`  
Result: **20 Passed, 0 Failed (175 Assertions, 4.12s)**

- [ExampleTest.php](file:///d:/project_jhon_laravel/tests/Feature/ExampleTest.php) — 1 test
- [SecurityAuditTest.php](file:///d:/project_jhon_laravel/tests/Feature/SecurityAuditTest.php) — 10 tests
- [AuthPenetrationTest.php](file:///d:/project_jhon_laravel/tests/Feature/AuthPenetrationTest.php) — 9 tests
