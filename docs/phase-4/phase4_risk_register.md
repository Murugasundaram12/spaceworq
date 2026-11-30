# SpaceWorq – Phase 4 Risk Register

**Date:** 2026-11-30  

| Risk ID | Category | Severity | Description & Evidence | Impact | Mitigation / Action Required | Status |
| --- | --- | --- | --- | --- | --- | --- |
| `RSK-01` | Environment | **High** | Local `.env` has `APP_DEBUG=true`, `APP_ENV=local`, `MAIL_MAILER=log` | Exposes stack traces and disables real email delivery if reused in production | Create dedicated production `.env` with `APP_DEBUG=false`, `APP_ENV=production`, real SMTP | **NEEDS APPROVAL** |
| `RSK-02` | Security / CORS | **High** | `config/cors.php` defaults `SPACEWORQ_CORS_ALLOWED_ORIGINS` to `localhost` / `127.0.0.1` | Production frontend/API requests fail CORS checks | Set `SPACEWORQ_CORS_ALLOWED_ORIGINS` to production origin(s) | **NEEDS APPROVAL** |
| `RSK-03` | Backup | **High** | No automated DB or `storage/app/private` backup job exists in repo | Risk of permanent loss of bookings, KYC PDFs, and workspace images | Enable daily encrypted DB + `storage/app/private` backups before go-live | **NEEDS APPROVAL** |
| `RSK-04` | Infrastructure | **Medium** | `bootstrap/app.php` has no `trustProxies` configuration | Behind reverse proxy/LB, rate limiters & HTTPS URL generation may see proxy IP/HTTP | Verify hosting topology and configure `trustProxies` if behind a proxy | **NEEDS APPROVAL** |
| `RSK-05` | Sessions | **Medium** | `SESSION_SECURE_COOKIE` defaults to `null` in `config/session.php` | Session cookie not strictly HTTPS-only unless configured | Set `SESSION_SECURE_COOKIE=true` in production `.env` | **NEEDS APPROVAL** |
| `RSK-06` | Frontend Build | **Low** | `package.json` defines Vite scripts without `package-lock.json` or `node_modules` (`@vite` unused in views) | `npm run build` fails locally, though production views serve static assets from `public/` | Documented; no action needed unless switching to Vite bundling | **PASS** |
| `RSK-07` | Hosting Unknowns | **Informational** | Target Linux hosting provider, domain, SMTP, and payment credentials are not yet provided | Exact server-specific tuning (PHP-FPM workers, Nginx vhost) pending | Confirm hosting specs before executing deployment checklist | **NOT VERIFIED** |
