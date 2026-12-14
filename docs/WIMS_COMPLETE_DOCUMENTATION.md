# WIMS — Complete System & Implementation Documentation

**Repository**: https://github.com/smart-smita/alert_WIMS (`main`)  
**Stack**: PHP 8.2/8.4, CodeIgniter 4, MySQL InnoDB (`utf8mb4`), Bootstrap 5, Vanilla JS, SVG (2D Map), Three.js (3D Warehouse)  
**Architecture**: `Route -> Filter (wims_auth, wims_tenant, wims_permit, wims_ratelimit, csrf) -> Controller -> Validation -> Service (DB Transactions & Row Locks) -> Model -> MySQL`

---

## 1. Quick Start & Local Access (XAMPP)
1. **Configure `.env`** (copied from `.env.example`) with your MySQL database credentials.
2. **Run Migrations & Seeders**:
   ```bash
   php spark migrate
   php spark db:seed WimsSecuritySeeder
   php spark db:seed WimsWarehouseCategorySeeder
   php spark db:seed WimsRackTypeSeeder
   php spark db:seed WimsDemoSeeder
   ```
3. **Verify Acceptance Suite**:
   ```bash
   php spark wims:acceptance-suite
   ```
4. **Web Login**:
   - URL: `http://localhost/alert_WIMS/wims/login`
   - Username: `wimsadmin` (or `admin@wims.local`)
   - Password: `WimsAdmin@2026`

---

## 2. Implemented Modules & API Documentation Index

| # | Module | Key Services | API / Guide Doc |
|---|---|---|---|
| 1 | **Tenancy & Security** | `AuthService`, `CompanyService`, `UserService`, `RoleService`, `PermissionService`, `AuditService`, `TenantContext` | [WIMS_SECURITY_API.md](WIMS_SECURITY_API.md) |
| 2 | **Warehouse Master** | `WarehouseMasterService`, `WarehouseCategoryService`, `CapacityCalculator`, `UnitConverter` | [WIMS_WAREHOUSE_MASTER_API.md](WIMS_WAREHOUSE_MASTER_API.md) |
| 3 | **Location Hierarchy** | `LocationHierarchyService`, `RackGeneratorService`, `LabelGeneratorService` | [WIMS_LOCATION_HIERARCHY_API.md](WIMS_LOCATION_HIERARCHY_API.md) |
| 4 | **Clients & Space Allocation** | `ClientService`, `AllocationService`, `ClientScopeResolver` | [WIMS_CLIENTS_SPACE_API.md](WIMS_CLIENTS_SPACE_API.md) |
| 5 | **Visual Warehouse (2D SVG & 3D Three.js)** | `VisualSceneService`, `LayoutEditorService` | [WIMS_VISUAL_WAREHOUSE_API.md](WIMS_VISUAL_WAREHOUSE_API.md) |
| 6 | **Products & Expiry** | `ProductExpiryService`, `ExpiryColourService`, `CompatibilityService` | [WIMS_PRODUCT_EXPIRY_API.md](WIMS_PRODUCT_EXPIRY_API.md) |
| 7 | **Inventory Engine** | `StockService`, `StockLedgerService`, `AdjustmentCountService` | [WIMS_INVENTORY_ENGINE_API.md](WIMS_INVENTORY_ENGINE_API.md) |
| 8 | **Receiving & Putaway** | `ReceivingService`, `PutawayRuleEngine` | [WIMS_RECEIVING_API.md](WIMS_RECEIVING_API.md) |
| 9 | **Outbound & Dispatch** | `OutboundAllocationService`, `OutboundService` | [WIMS_OUTBOUND_API.md](WIMS_OUTBOUND_API.md) |
| 10 | **Handling-Unit Tracking** | `HandlingUnitService`, `SsccService`, `HuLabelService` | [WIMS_HANDLING_UNIT_API.md](WIMS_HANDLING_UNIT_API.md) |
| 11 | **Rack Safety & Offline Sync** | `RackSafetyService` (IndexedDB offline queue, QR tokens, auto-block & clear) | [WIMS_RACK_SAFETY_API.md](WIMS_RACK_SAFETY_API.md) |
| 12 | **Operations Support** | `EquipmentService`, `PeopleService`, `TaskProductivityService` | [WIMS_OPERATIONS_SUPPORT_API.md](WIMS_OPERATIONS_SUPPORT_API.md) |
| 13 | **Billing, KPIs & 18 Reports** | `BillingService`, `DashboardKpiService`, `ReportingService` | [WIMS_BILLING_REPORTS_API.md](WIMS_BILLING_REPORTS_API.md) |

---

## 3. Database Migrations (All `wims_*` Tables)
- `2026-12-07-000001_CreateWimsTables.php` — Core prototype tables
- `2026-12-07-000002_CreateWimsTenancyAndSecurityTables.php` — `wims_companies`, `wims_users`, `wims_roles`, `wims_permissions`, `wims_role_permissions`, `wims_user_scopes`, `wims_audit_logs`, `wims_number_sequences`, `wims_settings`, `wims_units`
- `2026-12-07-000003_CreateWimsWarehouseMasterTables.php` — `wims_warehouse_categories`, `wims_warehouses`, `wims_warehouse_measurements`, `wims_warehouse_load_limits`, `wims_warehouse_documents`, `wims_files`
- `2026-12-07-000004_CreateWimsLocationHierarchyTables.php` — `wims_zones`, `wims_aisles`, `wims_rack_rows`, `wims_rack_types`, `wims_racks`, `wims_bays`, `wims_levels`, `wims_positions`, `wims_position_path` view
- `2026-12-14-000001_CreateWimsClientsAndSpaceTables.php` — `wims_clients`, `wims_client_contracts`, `wims_space_allocations`, `wims_space_reservations`, `wims_allocation_history`, `wims_space_override_approvals`
- `2026-12-14-000002_CreateWimsVisualWarehouseTables.php` — `wims_layout_versions`, `wims_map_objects`, `wims_relocation_requests`, `wims_relocation_lines`
- `2026-12-14-000003_CreateWimsProductAndExpiryTables.php` — `wims_product_categories`, `wims_products`, `wims_product_handling_rules`, `wims_planned_slots`, `wims_product_batches`, `wims_serial_numbers`, `wims_expiry_thresholds`
- `2026-12-14-000004_CreateWimsInventoryEngineTables.php` — `wims_inventory_balances`, `wims_stock_transactions`, `wims_stock_reservations`, `wims_capacity_rollups`, `wims_adjustment_reasons`, `wims_adjustment_requests`, `wims_counts`, `wims_count_lines`, `wims_approval_rules`
- `2026-12-14-000005_CreateWimsReceivingTables.php` — `wims_expected_receipts`, `wims_asn`, `wims_gate_logs`, `wims_goods_receipts`, `wims_goods_receipt_items`, `wims_putaway_tasks`
- `2026-12-14-000006_CreateWimsOutboundTables.php` — `wims_dispatch_orders`, `wims_dispatch_items`, `wims_pick_lists`, `wims_pick_lines`, `wims_packages`, `wims_package_lines`, `wims_vehicle_loads`, `wims_gate_out_logs`
- `2026-12-14-000007_CreateWimsHandlingUnitTables.php` — `wims_hu_types`, `wims_handling_units`, `wims_hu_contents`, `wims_hu_movements`, `wims_label_templates`, `wims_label_print_jobs`, `wims_packaging_materials`
- `2026-12-14-000008_CreateWimsRackSafetyTables.php` — `wims_inspection_templates`, `wims_inspection_questions`, `wims_rack_inspections`, `wims_inspection_responses`, `wims_damage_reports`, `wims_corrective_actions`, `wims_rack_maintenance`, `wims_rack_status_history`
- `2026-12-14-000009_CreateWimsOperationsSupportTables.php` — `wims_equipment_types`, `wims_equipment`, `wims_equipment_assignments`, `wims_equipment_maintenance_plans`, `wims_equipment_inspections`, `wims_equipment_breakdowns`, `wims_departments`, `wims_shifts`, `wims_employees`, `wims_attendance_logs`, `wims_attendance_corrections`, `wims_leave_requests`, `wims_operations_tasks`
- `2026-12-14-000010_CreateWimsBillingTables.php` — `wims_rate_cards`, `wims_rate_card_lines`, `wims_utilization_snapshots`, `wims_service_transactions`, `wims_taxes`, `wims_invoices`, `wims_invoice_lines`, `wims_payments`
- `2026-12-14-000011_CreateWimsPerformanceIndexes.php` — Composite indexes on positions, balances, ledger, HUs, and inspections

---

## 4. CLI Commands (`php spark ...`)
- `wims:expiry-scan` ([WimsExpiryScan.php](../app/Commands/WimsExpiryScan.php)) — Scans batch expiry thresholds, records colour transitions, quarantines expired batches
- `wims:utilization-snapshot` ([WimsUtilizationSnapshot.php](../app/Commands/WimsUtilizationSnapshot.php)) — Records daily client occupancy into `wims_utilization_snapshots`
- `wims:acceptance-suite` ([WimsAcceptanceSuite.php](../app/Commands/WimsAcceptanceSuite.php)) — Runs end-to-end DB acceptance, RBAC, concurrency, and performance checks

---

## 5. Operations, Deployment & User Guides
- [WIMS_DEPLOYMENT_AND_OPERATIONS.md](WIMS_DEPLOYMENT_AND_OPERATIONS.md) — Production deployment, Nginx config, backups + binlog PITR, cron jobs, logrotate, runbook
- [WIMS_USER_AND_ADMIN_GUIDE.md](WIMS_USER_AND_ADMIN_GUIDE.md) — End-user manual & administrator guide
- [WIMS_PRODUCTION_READINESS_REPORT.md](WIMS_PRODUCTION_READINESS_REPORT.md) — Test results, security audit, and open defects
