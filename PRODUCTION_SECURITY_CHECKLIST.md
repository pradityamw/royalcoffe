# Production Security Checklist — Royall Coffe POS

- [ ] **Environment:** `APP_ENV=production` and `APP_DEBUG=false` in `.env`
- [ ] **App Key:** Unique `APP_KEY` generated via `php artisan key:generate --force`
- [ ] **HTTPS / TLS:** SSL certificate installed (Certbot/Nginx) and `APP_URL=https://...` configured
- [ ] **Session Hardening:** `SESSION_ENCRYPT=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, and `SESSION_SECURE_COOKIE=true` (with HTTPS)
- [ ] **Reverb WebSockets:** `REVERB_SCHEME=https`, `REVERB_PORT=443`, `VITE_REVERB_*` updated and `npm run build` executed
- [ ] **Supervisor Daemon:** `royall-reverb` running via Supervisor (`php artisan reverb:start --host=127.0.0.1 --port=8080`)
- [ ] **Default Demo Passwords Changed:** Change passwords for `owner@coffeeshop.com`, `kasir@coffeeshop.com`, `dapur@coffeeshop.com`, and `pelayan@coffeeshop.com` immediately after first login
- [ ] **File Permissions:** `storage/`, `bootstrap/cache/`, and `database/` owned by `www-data:www-data` with `775` (never `777`)
- [ ] **Hidden Files Blocked:** Nginx blocks `.env`, `.git`, and dotfiles (`location ~ /\.(?!well-known).* { deny all; }`)
- [ ] **Dependency Audits:** Run `composer audit` and `npm audit` on the production/CI host before release
- [ ] **Backups & Logs:** Automated daily backup of database + periodic review of `storage/logs/audit-*.log`
