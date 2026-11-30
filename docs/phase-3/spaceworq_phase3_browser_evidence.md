# SpaceWorq – Phase 3 Browser Evidence Log

**Date:** 2026-11-30  
**Isolated Servers Used (all stopped after testing):**
- `http://127.0.0.1:8011` (`--env=mysqltest`, Customer E2E)
- `http://127.0.0.1:8012` (`--env=mysqltest`, Vendor / Admin / Booking / Reports / Security E2E)

---

## 1. Browser Recordings

- **Customer E2E (`CUS-01`–`CUS-06`):** [recording.mp4](file:///C:/Users/Dreamzcoder/.gemini/antigravity/brain/f20478b5-2550-4e84-92ee-0ad3d373a2c0/recording.mp4)
- **Vendor / Booking / Reports E2E (`CUS-04` API, `VND-01`–`VND-04`, `BOK-01`–`BOK-02`, `RPT-01`):** [recording.mp4](file:///C:/Users/Dreamzcoder/.gemini/antigravity/brain/2aaa9c16-3b37-4057-aa9c-f6c90402bc4b/recording.mp4)
- **Admin / Security E2E (`ADM-01`–`ADM-03`, `SEC-01`):** [recording_2.mp4](file:///C:/Users/Dreamzcoder/.gemini/antigravity/brain/56360090-6900-4c2b-9137-36471dfcd569/recording_2.mp4)

---

## 2. Key Observed Evidence

- **Customer (`127.0.0.1:8011`):**
  - `GET /` -> `200`, `0` console errors, 18/18 assets `200`.
  - Published image `GET /api/v1/workspaces/published/17/images/9/file` -> `200`, `complete: true`, `naturalWidth: 10`, `naturalHeight: 10`.
  - Draft image `GET /api/v1/workspaces/published/19/images/10/file` -> `404`.
  - `POST /consultations` -> `201` (`{"data":{"id":8,"status":"NEW"}}`).
- **Vendor, Bookings & Reports (`127.0.0.1:8012`):**
  - `GET /api/v1/workspaces/published/24` -> `200` (`"P3M Alpha Hub"`).
  - `POST /provider/register` -> `302` to `/provider/login` (`200`).
  - Pending Vendor `GET /provider/dashboard` -> `302` back to `/provider/profile`; `POST /provider/documents` -> `302` (KYC doc `id=7` listed).
  - Vendor Workspace Edit `PATCH /provider/workspaces/25` (`200`), Image Upload `POST /provider/workspaces/25/images` (`201`), Preview `GET /provider/workspaces/25/images/15/file` (`200`, `complete: true`, `naturalWidth: 1`, `naturalHeight: 1`), Submit `POST /provider/workspaces/25/submit-review` (`200`, `"In Review"`).
  - `PATCH /provider/reserve-requests/9/status` -> `200` (`"In Progress"`).
  - `PATCH /provider/instant-bookings/8/status` (`UNPAID` -> `Active`) -> `422`; `PATCH /provider/instant-bookings/7/status` (`PAID` -> `Active`) -> `200`.
  - CSV exports `/provider/reports/reserve-requests/export` & `/provider/reports/instant-bookings/export` -> `200` (`text/csv; charset=UTF-8`).
- **Admin & Security (`127.0.0.1:8012`):**
  - `GET /admin/dashboard` -> `200`, `0` console errors.
  - `GET /admin/provider-documents/7/download` -> `200` (`application/pdf`); Provider KYC verified (`APPROVED` / `KYC: VERIFIED`).
  - `GET /admin/workspaces/25` -> `200`, gallery `<img>` `/admin/workspaces/25/images/15/file` -> `200`, `complete: true`, `naturalWidth: 1`, `naturalHeight: 1`.
  - Rejection -> Vendor resubmission -> Approval -> 4 Approval History entries + `/admin/audit-logs` (`200`).
  - Cross-role & cross-provider checks: Guest (`302` to login), Customer (`403`), Vendor A cross-provider/admin (`403`), mismatched/missing images (`404`).
