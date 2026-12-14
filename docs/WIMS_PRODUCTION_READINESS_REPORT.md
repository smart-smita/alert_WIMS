# WIMS Production Readiness Report

**Date**: 2026-12-14  
**Target Stack**: PHP 8.2/8.4, CodeIgniter 4, MySQL InnoDB (`utf8mb4`)

## 1. Acceptance & Verification Results (Real MySQL `wims_test`)
Executed `php spark migrate`, `php spark db:seed WimsSecuritySeeder`, `WimsWarehouseCategorySeeder`, `WimsRackTypeSeeder`, `php spark wims:acceptance-suite`, `php spark wims:utilization-snapshot`, and `php spark wims:expiry-scan` against local MySQL (`wims_test`):

| # | Scenario | Result | Observed Output |
|---|---|---|---|
| 1 | Category & Warehouse Setup | PASS | `warehouse_id=3` (13.8 ms) |
| 2 | Hierarchy Build (Zone/Rack/Positions) | PASS | `positions_created=8` (18.5 ms) |
| 3 | Client Allocation & Cross-Company Isolation | PASS | `client_id=4, isolated=true` (29.9 ms) |
| 4 | Batch, Expiry Colours & Thresholds | PASS | `colour=red` (8.9 ms) |
| 5 | Receive, Transfer, Idempotency & Negative Guard | PASS | `idempotent=true, negative_blocked=true` (69.3 ms) |
| 6 | Handling-Unit SSCC, Nesting & Cascade Movement | PASS | `sscc=012345670000000039, moved_children=1` (81.1 ms) |
| 7 | Rack Safety Critical Block, Repair Retention & Clear | PASS | `critical_blocked=true, repair_kept_block=true, cleared=true` (31.9 ms) |
| 8 | Operations Support (Late/OT, Correction Approval, Eq Alert) | PASS | `late=20m, ot=70m, alerts=1` (35.4 ms) |
| 9 | Billing Snapshot, Tax, Invoice, Payment & Export | PASS | `invoice=INV-202612-A225E6, total=110.00, kpis=14` (70.9 ms) |
| 10 | Role & Permission Matrix | PASS | `roles=8, permissions=61` (1.3 ms) |
| 11 | Performance Benchmark (50x Queries) | PASS | `50_queries_in=87ms` |
| 12 | `php spark wims:utilization-snapshot` | PASS | Exit code `0` |
| 13 | `php spark wims:expiry-scan` | PASS | `6 colour changes, 3 quarantined` (Exit code `0`) |

## 2. Security Review & Remediations Applied
- **Secrets in Repository (Fixed)**: Removed hardcoded DB credentials from [Database.php](file:///Applications/XAMPP/xamppfiles/htdocs/alert_WIMS/app/Config/Database.php), added `.env` to [.gitignore](file:///Applications/XAMPP/xamppfiles/htdocs/alert_WIMS/.gitignore), and added [.env.example](file:///Applications/XAMPP/xamppfiles/htdocs/alert_WIMS/.env.example).
- **CSRF Protection (Fixed)**: Enabled `csrf` in [Filters.php](file:///Applications/XAMPP/xamppfiles/htdocs/alert_WIMS/app/Config/Filters.php) for web routes (excluding stateless `/api/v1/*`).
- **XSS / SQLi / IDOR / RBAC**: Views escape output via `esc()`; models/services use CodeIgniter Query Builder / bound parameters; all WIMS queries scope by `TenantContext::$companyId`; routes enforce `wims_auth`, `wims_tenant`, `wims_permit`, and `wims_ratelimit`.
- **HTTPS & Secure Cookies**: Configured in `.env.example` (`app.forceGlobalSecureRequests = true`, `app.cookieSecure = true`, `cookieHTTPOnly = true`, `cookieSameSite = 'Lax'`).

## 3. Performance & Indexing
- Added [2026-12-14-000011_CreateWimsPerformanceIndexes.php](file:///Applications/XAMPP/xamppfiles/htdocs/alert_WIMS/app/Database/Migrations/2026-12-14-000011_CreateWimsPerformanceIndexes.php) with 9 composite indexes across `wims_positions`, `wims_inventory_balances`, `wims_stock_transactions`, `wims_handling_units`, and `wims_rack_inspections`.
- Reports use server-side pagination (`per_page`, `page`); visual map loads layout scene first and rack elevations on demand.

## 4. Open Defects by Severity & Known Limits
- **Critical / High**: **0 open** (all defects uncovered during live DB testing — legacy migration table guards, `WarehouseMasterService` `gps_lat` key check, `PeopleService` `collar_type`/`roleCode` checks, `BillingService` & `DashboardKpiService` allocation column names, `ReportingService` aging date column, and `HandlingUnitService` cross-company SSCC sequence — were fixed and re-verified).
- **Medium / Low**:
  - `vendor/` (`Composer`) is not installed in this local XAMPP workspace, so `vendor/bin/phpunit` (modern PHPUnit) and `PhpSpreadsheet` / `Dompdf` binary exports fall back to CSV/HTML until `composer install` is run on the target server.
  - `php_intl.dll` startup warning in local XAMPP CLI PHP (`php.ini` Windows-named extension entry on macOS).
