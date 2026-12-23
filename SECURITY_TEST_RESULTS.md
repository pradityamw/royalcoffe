# Security Test Results

**Test Runner:** PHPUnit (`php artisan test`)  
**Environment:** Isolated SQLite `:memory:` (`APP_ENV=testing`)  
**Execution Date:** 2026-12-23  
**Summary:** **11 Passed, 0 Failed (60 Assertions, 8.26s)**

## Test Case Breakdown

| Test | Coverage | Result |
| :--- | :--- | :---: |
| `ExampleTest::test_the_application_redirects_root_to_login` | Root `/` redirects cleanly to `/login` (`302`) | **PASS** |
| `SecurityAuditTest::test_security_headers_are_present` | Verifies `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` | **PASS** |
| `SecurityAuditTest::test_login_rate_limiting_blocks_brute_force` | 5 failed logins trigger `429 Too Many Requests` on 6th attempt | **PASS** |
| `SecurityAuditTest::test_public_qr_order_cannot_spoof_paid_status_or_discount` | Confirms `POST /api/public/orders` ignores `source=pos`, `payment_status=paid`, `discount_percent=100`, `total=0`, `price=1` and computes server-side `66000` unpaid | **PASS** |
| `SecurityAuditTest::test_public_qr_order_rejects_inactive_product_and_excess_qty` | Confirms inactive products and quantities exceeding stock return `422` | **PASS** |
| `SecurityAuditTest::test_rbac_blocks_privilege_escalation_to_owner_endpoints` | Confirms unauthenticated (`401`) and `cashier`/`kitchen` (`403`) are blocked from restricted endpoints | **PASS** |
| `SecurityAuditTest::test_kitchen_cannot_confirm_payment_and_waiter_cannot_complete_kds_order` | Confirms `kitchen` gets `403` on payment mutation, `waiter` gets `403` on KDS status mutation, valid workflow succeeds, and `completed` orders are immutable (`422`) | **PASS** |
| `SecurityAuditTest::test_pos_checkout_with_discount_and_stock_deduction` | Confirms POS checkout calculates 10% discount + 10% tax (`59400`), decrements stock (`20 -> 18`), and sets table `occupied` | **PASS** |
| `SecurityAuditTest::test_file_upload_and_image_url_validation` | Rejects `javascript:alert(1)` (`422`), rejects `.php` upload (`422`), accepts valid `.png` (`200`) | **PASS** |
| `SecurityAuditTest::test_sql_injection_payload_in_login_and_search_is_safe` | Confirms `' OR '1'='1` fails cleanly without SQL error or auth bypass | **PASS** |

## Retest Validation Matrix

| Finding | Retest Procedure | Result | Status |
| :--- | :--- | :--- | :--- |
| **VULN-001** | `test_public_qr_order_cannot_spoof_paid_status_or_discount` + inactive/stock test | Passed | **FIXED AND VERIFIED** |
| **VULN-002** | `test_rbac_blocks_privilege_escalation_to_owner_endpoints` + `test_kitchen_cannot_confirm_payment_and_waiter_cannot_complete_kds_order` | Passed | **FIXED AND VERIFIED** |
| **VULN-003** | `test_login_rate_limiting_blocks_brute_force` | Passed | **FIXED AND VERIFIED** |
| **VULN-004** | `test_file_upload_and_image_url_validation` | Passed | **FIXED AND VERIFIED** |
| **VULN-005** | `test_security_headers_are_present` + `.env` `SESSION_ENCRYPT=true` | Passed | **FIXED AND VERIFIED** |
| **VULN-006** | `config/logging.php` `audit` channel + `Log::channel('audit')` calls verified in controllers | Passed | **FIXED AND VERIFIED** |
| **VULN-007** | `deploy-ubuntu.sh` inspected for heredoc MySQL escaping & LF line endings | Passed | **FIXED AND VERIFIED** |
