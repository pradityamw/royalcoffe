# Infrastructure & DevSecOps Security Report

**Application:** Royall Coffe / TE_NANG Coffee – Eatery POS (`d:\project_jhon_laravel`)  
**Date:** 2026-12-23  
**Runtime:** Laravel 13.49.0 | PHP 8.5.12 | Vite + Tailwind CSS v4 | Laravel Reverb

---

## 1. Executive Summary

An infrastructure, configuration, and DevSecOps security audit was conducted on the application's environment configuration, session/cookie settings, HTTP security headers, file/directory exposure, Nginx deployment template (`deploy-ubuntu.sh`), and dependency audit readiness.

`APP_KEY` was **not rotated** (no encrypted data/sessions were disrupted). Production infrastructure was **not modified**; instead, safe application-level fixes and deployment template hardening were applied and verified.

---

## 2. Configuration & Exposure Assessment

| Control Area | Assessment | Remediation / Posture | Status |
| :--- | :--- | :--- | :---: |
| **Environment & Debug** | Local `.env` uses SQLite; production template `deploy-ubuntu.sh` enforces `APP_ENV=production` & `APP_DEBUG=false`. | Verified in `deploy-ubuntu.sh` | **Verified** |
| **Session & Cookies** | `SESSION_ENCRYPT=true`, `http_only=true`, `same_site=lax`, `serialization=json`. `deploy-ubuntu.sh` sets `SESSION_SECURE_COOKIE=true` when SSL is enabled. | Hardened in `.env` & `deploy-ubuntu.sh` | **Fixed & Verified** |
| **HTTP Security Headers** | `SecurityHeaders` middleware enforces `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `X-XSS-Protection`, `HSTS` (HTTPS), and `Content-Security-Policy` (`frame-ancestors 'self'`, `object-src 'none'`, `base-uri 'self'`, `form-action 'self'`). | Added CSP in `SecurityHeaders.php` | **Fixed & Verified** |
| **Dotfiles & Logs Exposure** | `/.env`, `/.git/HEAD`, `/storage/logs/laravel.log` blocked (`403`/`404`) by app router; `deploy-ubuntu.sh` Nginx blocks `\.` dotfiles and sets `server_tokens off`. | Verified in `InfraAndApiSecurityTest` & `deploy-ubuntu.sh` | **Fixed & Verified** |
| **File Permissions** | `deploy-ubuntu.sh` sets `www-data:www-data` with `775` on `storage/`, `bootstrap/cache/`, and `database/` (never `777`). | Verified in `deploy-ubuntu.sh` | **Verified** |
| **Uploaded Files** | `ProductController::uploadImage()` restricts to `mimes:jpeg,png,jpg,webp`, `max:2048`, and `getimagesize()`. | Verified in `SecurityAuditTest` | **Verified** |
| **Dependency Audit** | `composer audit` & `npm audit` could not complete on this Windows host due to offline DNS and zero free space on `C:` (`ENOSPC`). | Run `composer audit` and `npm audit` in CI/CD or Ubuntu production host during deploy. | **Pending CI/Prod** |

---

## 3. Remaining Production Deployment Instructions

1. Run `composer audit` and `npm audit` on the Ubuntu server or CI pipeline before go-live.
2. Deploy with `USE_SSL=y` in `deploy-ubuntu.sh` so Let's Encrypt TLS, `SESSION_SECURE_COOKIE=true`, `HSTS`, and `wss://` Reverb WebSockets are active.
3. Configure UFW firewall to allow only `22/tcp`, `80/tcp`, and `443/tcp` (keep MySQL `3306` and Reverb `8080` bound to `127.0.0.1` only).
4. Set `expose_php = Off` in `/etc/php/8.x/fpm/php.ini`.
5. Schedule encrypted daily backups of the database outside `public/`.

---

## 4. Test Verification
Verified in [InfraAndApiSecurityTest.php](file:///d:/project_jhon_laravel/tests/Feature/InfraAndApiSecurityTest.php) (`33/33` tests passing across full suite).
