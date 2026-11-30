# SpaceWorq – Phase 4 Database Readiness Report

**Date:** 2026-11-30  
**MySQL Host:** `127.0.0.1:3306` (`10.4.32-MariaDB`)  

---

## 1. Protected Database Baseline Verification

| Database | Table Count | Verification Evidence | Status |
| --- | --- | --- | --- |
| `spaceworq_local` | `56` | Matches Phase 1 baseline 100% (`users: 8`, `providers: 4`, `workspaces: 2`, `roles: 4`, `permissions: 21`, `role_has_permissions: 32`, `model_has_roles: 6`, `migrations: 14`, `audit_logs: 47`) | **PASS** |
| `spaceworq_db` | `37` | Legacy database untouched | **PASS** |
| `admin_spaceworq_test` | `56` | Isolated test DB preserved (`workspace_images: 0`, `provider_documents: 0`) | **PASS** |

---

## 2. Schema, Indexing, Precision & Integrity Audit

| Finding ID | Category | Severity | Evidence | Impact | Recommended Action | Status |
| --- | --- | --- | --- | --- | --- | --- |
| `DB-01` | Migrations & Schema | **Informational** | 14 migrations in `database/migrations/` produce 56 consistent tables across SQLite and MySQL (`Phase1DatabaseSchemaTest` + `admin_spaceworq_test`) | Schema is consistent and reproducible | Run `php artisan migrate --force` on a fresh production DB after backup | **PASS** |
| `DB-02` | Indexes & Foreign Keys | **Informational** | `workspaces` indexes `ws_visibility_idx`, `ws_city_cat_idx`, `ws_provider_status_idx`; `bookings` indexes `bookings_ws_date_status_idx`, `bookings_customer_status_idx`, `bookings_provider_status_idx`; `reserve_requests` indexes `rr_provider_status_idx`, `rr_customer_ws_idx`; `restrictOnDelete` protects bookings from accidental workspace/provider deletion | Prevents orphan bookings and supports primary catalog/provider queries | Monitor slow query logs in production before adding any extra indexes | **PASS** |
| `DB-03` | Money Precision | **Informational** | `bookings`, `booking_items`, `workspace_listing_configs`, and `coupons` use `decimal(12, 2)` / `decimal(10, 2)` and `tax_rate` `decimal(5, 2)` | Avoids floating-point rounding drift in currency storage | Keep all monetary columns `DECIMAL(12, 2)` | **PASS** |
| `DB-04` | Transactions & Soft Deletes | **Informational** | `SoftDeletes` enabled on `workspaces`, `bookings`, `reserve_requests`, `provider_users`; `AdminPortalController`, `ProviderWorkspaceService`, and `BookingService` wrap multi-step writes in `DB::transaction()` | Prevents partial state writes on failures | Ensure `mysqldump --single-transaction` is used for consistent backups | **PASS** |
| `DB-05` | Backup & Restore Readiness | **High** | No automated production backup schedule is configured in the repository | Data loss risk if production DB is not backed up before deployment/migrations | Implement daily automated `mysqldump --single-transaction` + `storage/app/private` backups with 14–30 day retention | **NEEDS APPROVAL** |
