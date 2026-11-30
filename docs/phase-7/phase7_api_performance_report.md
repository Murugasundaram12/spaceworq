# SpaceWorq – Phase 7 API Performance Report

**Date:** 2026-11-30  
**Target Server:** `http://127.0.0.1:8016` (`php artisan serve --env=mysqltest`, single-threaded PHP CLI server on Windows XAMPP, stopped after testing)  
**Target Database:** `admin_spaceworq_test`  

---

## Measured API Endpoint Timings (Sequential Synthetic Requests)

| Finding ID | Endpoint | Method | Status | Response Time (ms) | Response Size (bytes) | Status |
| --- | --- | --- | --- | --- | --- | --- |
| `P7-API-01` | `/api/v1/workspaces/published` | `GET` | `200` | `302.91` | `9500` | **PASS** |
| `P7-API-02` | `/api/v1/workspaces/published?city=bengaluru&q=P7` | `GET` | `200` | `296.29` | `1981` | **PASS** |
| `P7-API-03` | `/api/v1/workspaces/published/{id}` | `GET` | `200` | `301.07` | `1359` | **PASS** |
| `P7-API-04` | `/api/v1/workspaces/published/{id}/images/{img}/file` | `GET` | `200` | `247.94` | `78` | **PASS** |
| `P7-API-05` | `/api/v1/consultations` | `POST` | `201` | `603.97` | `122` | **PASS** |
| `P7-API-06` | `/api/v1/auth/customer/login` | `POST` | `200` | `817.38` | `389` | **PASS** |
| `P7-API-07` | `/api/v1/auth/provider/login` | `POST` | `200` | `1530.57` | `841` | **PASS** |
| `P7-API-08` | `/api/v1/provider/dashboard` | `GET` | `200` | `356.08` | `1477` | **PASS** |
| `P7-API-09` | `/api/v1/provider/workspaces` | `GET` | `200` | `293.27` | `1844` | **PASS** |
| `P7-API-10` | `/api/v1/provider/instant-bookings` | `GET` | `200` | `268.33` | `1164` | **PASS** |
| `P7-API-11` | `/api/v1/provider/reserve-requests` | `GET` | `200` | `342.81` | `1090` | **PASS** |
| `P7-API-12` | `/api/v1/provider/reports/instant-bookings` | `GET` | `200` | `287.48` | `1300` | **PASS** |

> [!NOTE]
> All measurements were taken locally on Windows XAMPP without PHP OPcache and using `php artisan serve`. Production Linux PHP-FPM + OPcache timings are expected to be lower, not measured here.
