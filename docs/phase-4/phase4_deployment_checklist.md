# SpaceWorq – Phase 4 Deployment Checklist (Linux Hosting Reference)

**Status:** Preparation Only — **DO NOT execute against any live server without explicit deployment approval.**

---

## 1. Server Prerequisites (Verify on Target Hosting)
- [ ] PHP `>= 8.2` with extensions: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `json`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`
- [ ] Composer 2.x installed
- [ ] MySQL 8.0+ or MariaDB 10.4+
- [ ] Web server (Nginx / Apache) document root pointed strictly to `<app_root>/public` (never `<app_root>`)
- [ ] TLS/HTTPS certificate active (e.g., Let's Encrypt / managed SSL)

## 2. Pre-Deployment Backup
- [ ] Take a full database backup (`mysqldump --single-transaction --routines --triggers <db> > backup_pre_deploy.sql`)
- [ ] Back up `storage/app/private/` (KYC documents & private workspace images)

## 3. Production `.env` Configuration (Set Manually on Server)
- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false`
- [ ] `APP_URL=https://<production-domain>`
- [ ] Fresh `APP_KEY` generated (`php artisan key:generate`)
- [ ] `DB_CONNECTION=mysql` with dedicated least-privilege production DB user (not `root`)
- [ ] `FILESYSTEM_DISK=local`
- [ ] `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`
- [ ] `QUEUE_CONNECTION=database`, `CACHE_STORE=database`
- [ ] `MAIL_MAILER=smtp` (or production mail provider)
- [ ] `SPACEWORQ_CORS_ALLOWED_ORIGINS=https://<production-domain>`
- [ ] Production payment gateway keys & webhook secret configured

## 4. Deployment Command Sequence (Reference Only)
```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan db:seed --force   # Only on initial fresh database setup (reference master data)
php artisan storage:link      # Optional if public/storage is used; private files stay in storage/app/private
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
- [ ] Set permissions: `storage/` and `bootstrap/cache/` writable by web/PHP user (`0775`); `.env` restricted (`0600`)
- [ ] Configure Supervisor/systemd worker for `php artisan queue:work --sleep=3 --tries=3`
- [ ] Configure cron (`* * * * * cd <app_root> && php artisan schedule:run >> /dev/null 2>&1`)
- [ ] Verify `/up` health endpoint returns HTTP `200`, and verify private paths (`/storage/app/private`) are not directly web-accessible

## 5. Rollback Procedure
- [ ] Put app in maintenance mode (`php artisan down`)
- [ ] Revert code to previous release tag/commit
- [ ] Clear caches (`php artisan optimize:clear`) and rebuild (`config:cache`, `route:cache`, `view:cache`)
- [ ] Restore DB backup (`mysql <db> < backup_pre_deploy.sql`) only if schema/data rollback is required
- [ ] Bring app back (`php artisan up`)
