# Database & SQL Injection Security Audit Report

**Application:** Royall Coffe / TE_NANG Coffee – Eatery POS (`d:\project_jhon_laravel`)  
**Date:** 2026-12-23  
**Database Engines:** SQLite (Local/Testing) | MySQL 8+ / MariaDB (`strict => true`, native prepared statements)  
**Test Environment:** Isolated SQLite `:memory:` (non-destructive payloads only)

---

## 1. Executive Summary

A comprehensive SQL Injection and database security audit was conducted across all controllers, Eloquent models, query builders, database configurations, and deployment scripts.

No user-controlled string concatenation in raw SQL was found, as the codebase uses Eloquent ORM and parameterized Query Builder bindings. However, **4 database security hardening improvements** were identified and immediately fixed: removing the remaining `orderByRaw()` expression, strictly validating report date and order filter/limit query parameters to prevent strict-mode SQL error leakage, restricting MySQL privileges in `deploy-ubuntu.sh` from `GRANT ALL PRIVILEGES` to least-privilege grants, and enforcing owner authorization on `dashboardData()`.

All fixes were verified using **25 automated PHPUnit tests (204 assertions — 100% PASS)**.

---

## 2. Query & Configuration Inspection

| Component | Query Pattern | Risk Assessment | Status |
| :--- | :--- | :--- | :---: |
| `AuthController::login()` | `Auth::attempt($credentials)` (PDO bound) | Safe against SQLi; `email` normalized | **Verified** |
| `OrderPublicController::show()` | `CafeTable::where('qr_code', $table_id)->first()` | Parameterized Eloquent binding | **Verified** |
| `OrderController::index()` | Eloquent `where`, `whereIn`, `orderBy`, `limit` | Added strict `$request->validate()` on `filter`, `payment_status`, `limit` | **Hardened** |
| `OrderController::dashboardData()` | Previously used `orderByRaw('LENGTH(table_number), table_number')` | Replaced with pure Eloquent + `sortBy(..., SORT_NATURAL)` & `Gate::authorize('view-owner-dashboard')` | **Hardened** |
| `OrderController::store()` / `storePublic()` | `DB::transaction()` + `Product::lockForUpdate()->findOrFail()` | Parameterized Eloquent + pessimistic row locking | **Verified** |
| `ReportController::index()` | `whereDate('created_at', ...)` | Added `date_format:Y-m-d` & `after_or_equal:start_date` validation to prevent MySQL strict-mode errors | **Hardened** |
| `UserController` | `DB::table('sessions')->where('user_id', ...)->delete()` | Parameterized Query Builder; `$hidden` hides `password` & `remember_token` | **Verified** |
| `config/database.php` | `mysql`/`mariadb` `'strict' => true`, native prepared statements | Prevents silent truncation & emulated prepare risks | **Verified** |
| `deploy-ubuntu.sh` | Previously used `GRANT ALL PRIVILEGES ON db.*` | Restricted to `SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES` | **Hardened** |

---

## 3. Findings & Remediations

| ID | Severity | Finding | Remediation | Status |
| :--- | :---: | :--- | :--- | :---: |
| **DB-001** | **MEDIUM** | `deploy-ubuntu.sh` granted `ALL PRIVILEGES` (including `TRIGGER`, `EVENT`, `CREATE ROUTINE`, `GRANT OPTION`) to the application MySQL user. | Replaced with least-privilege grant: `SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES`. | **FIXED & VERIFIED** |
| **DB-002** | **LOW** | `ReportController::index()` passed unvalidated `start_date` / `end_date` strings into `whereDate()`, risking MySQL strict-mode `SQLSTATE[HY000]` errors on malformed input. | Added `$request->validate(['start_date' => ['nullable', 'date_format:Y-m-d'], 'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date']])`. | **FIXED & VERIFIED** |
| **DB-003** | **LOW** | `OrderController::index()` accepted unvalidated `filter`, `payment_status`, and `limit` query parameters, and `dashboardData()` used `orderByRaw()`. | Added strict `$request->validate()` for `filter`, `payment_status`, and `limit`; replaced `orderByRaw()` with `sortBy('table_number', SORT_NATURAL \| SORT_FLAG_CASE)`. | **FIXED & VERIFIED** |
| **DB-004** | **LOW** | `OrderController::dashboardData()` lacked explicit `Gate::authorize('view-owner-dashboard')` inside the controller method. | Added `Gate::authorize('view-owner-dashboard')` as defense-in-depth alongside route `role:owner` middleware. | **FIXED & VERIFIED** |

---

## 4. Non-Destructive Attack Simulation Results

All tests ran in [DatabaseSecurityTest.php](file:///d:/project_jhon_laravel/tests/Feature/DatabaseSecurityTest.php) (`php artisan test`):
- **Login SQLi (`' OR '1'='1`, `UNION SELECT`)**: Rejected cleanly via validation/auth without bypass (`test_login_resists_boolean_and_union_sql_injection`).
- **Public QR Route SQLi (`table-1' OR '1'='1`, `UNION SELECT`)**: Handled safely with HTTP `200` and zero `SQLSTATE` error leakage (`test_public_qr_route_resists_sql_injection_without_error_leakage`).
- **Report Date Filter SQLi**: Rejected with HTTP `422` (`test_report_date_filters_reject_sql_injection_and_malformed_dates`).
- **Order API Filter/Limit Injection**: Rejected with HTTP `422` (`test_order_api_filter_and_limit_parameters_are_strictly_validated`).
- **Sensitive Field Exposure**: Confirmed `password` and `remember_token` are never serialized in `/api/users` JSON responses (`test_sensitive_user_fields_are_never_exposed_in_api_responses`).

**Total Suite Result:** **25 Passed, 0 Failed (204 Assertions, 4.97s)**
