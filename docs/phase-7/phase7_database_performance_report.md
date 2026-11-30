# SpaceWorq – Phase 7 Database Performance Report

**Date:** 2026-11-30  
**Target Database:** `admin_spaceworq_test` (`127.0.0.1:3306`, MariaDB `10.4.32`)  

---

## EXPLAIN Query Analysis (Safe `SELECT` Only)

| Finding ID | Query / Table | EXPLAIN Result | Severity | Impact | Recommended Action | Status |
| --- | --- | --- | --- | --- | --- | --- |
| `P7-DB-01` | `bookings` (`workspace_id`, `booking_date`, `status`) | `type: ref`, `key: bookings_ws_date_status_idx`, `rows: 1`, `Extra: Using index condition; Using where` | **Informational** | Composite index `bookings_ws_date_status_idx` is actively used for availability/booking lookups | Keep index | **PASS** |
| `P7-DB-02` | `reserve_requests` (`provider_id`, `status`) | `type: ref`, `key: rr_provider_status_idx`, `rows: 1`, `Extra: Using index condition; Using where` | **Informational** | Composite index `rr_provider_status_idx` is actively used for provider reserve request lists | Keep index | **PASS** |
| `P7-DB-03` | `provider_users` (`user_id`, `status`) | `type: ref`, `key: provider_users_user_status_idx`, `rows: 1`, `Extra: Using index condition; Using where` | **Informational** | Composite index `provider_users_user_status_idx` is actively used for provider membership checks | Keep index | **PASS** |
| `P7-DB-04` | `audit_logs` (`ORDER BY id DESC LIMIT 20`) | `type: index`, `key: PRIMARY`, `rows: 20` | **Informational** | Primary key scan reads only 20 rows for recent audit logs | Keep index | **PASS** |
| `P7-DB-05` | `workspaces` (`is_published=1 AND status='ACTIVE' AND approval_status='APPROVED'`) | `type: ALL`, `possible_keys: ws_visibility_idx`, `key: null`, `rows: 17`, `Extra: Using where` | **Informational** | Optimizer chose table scan because only 17 rows exist in `admin_spaceworq_test`; `ws_visibility_idx` is present and available as table grows | Re-check `EXPLAIN` once production table exceeds ~1,000 rows | **PASS** |
