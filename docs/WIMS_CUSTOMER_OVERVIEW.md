# WIMS — Warehouse Inventory Management System
### Complete Product Overview, Modules & Capabilities Guide

**Prepared for:** Prospective & Existing Customers  
**Product:** WIMS (Enterprise Warehouse & Rack Management Suite)  
**Deployment:** Web & REST API (Desktop, Tablet & Mobile-Friendly)

---

## 1. Executive Summary

**WIMS** is an end-to-end, multi-company **Warehouse Inventory Management System** designed for modern warehouses, 3PL operators, fulfilment centres, cold storage facilities, and manufacturing distribution hubs.

It combines **strict atomic inventory control** with **live 2D & 3D warehouse visualization**, **rack safety & offline inspection workflows**, **GS1 handling-unit tracking**, **workforce & equipment management**, and **automated cycle-end billing** — all inside a single, responsive, role-secured platform.

---

## 2. Key Highlights & Special Features (What Sets WIMS Apart)

### A. Interactive 2D SVG & 3D Warehouse Digital Twin
- **Live 2D Floor Map (SVG):** Dynamically generated from your actual warehouse dimensions, zones, docks, staging areas, and racks. Supports zoom, pan, search-to-locate, and colour + text status overlays.
- **Interactive 3D Warehouse View (Three.js / WebGL):** Realistic 3D representation with floor, walls, columns, roof trusses, multi-level racks, and product pallets/boxes rendered directly from live database inventory. Includes 360° orbit, zoom, Top/Front/Side/Isometric camera presets, and click-to-inspect rack/position panels (with automatic fallback to 2D if WebGL is unavailable).
- **Versioned Layout Editor:** Draft, validate (boundary, overlap, aisle clearance, and load limits), and publish layout versions without ever risking stock ledger integrity. Relocating an occupied rack automatically generates relocation tasks.
- **Rack Elevation Drill-Down:** Click any rack in 2D or 3D to view every bay, level, and position with live SKU, quantity, weight/volume occupancy percentage, and safety status.

### B. Zero-Discrepancy Atomic Inventory Engine
- **Append-Only Stock Ledger:** Every receipt, issue, transfer, adjustment, and reversal writes an immutable ledger row and updates balances in a single locked database transaction (`SELECT ... FOR UPDATE`), preventing negative stock and capacity overflow.
- **Idempotency Protection:** Repeated scan or API submissions carrying the same `Idempotency-Key` never double-post stock movements.
- **Reversal & Dual-Control Governance:** Corrections use reversing transactions rather than edits/deletes, and approvals enforce strict segregation of duties (no user can approve their own request).

### C. Smart Expiry Management & FEFO/FIFO Allocation
- **Dynamic Expiry Colour Coding:** Computes remaining shelf life at read time against configurable thresholds (product, category, client, warehouse, or company defaults) and always pairs colour indicators (Green, Yellow, Orange, Red) with clear text and remaining days.
- **Automated Expiry Scan & Quarantine:** Scheduled expiry scans detect threshold changes, quarantine expired batches automatically, and block expired stock from outbound reservation or dispatch.
- **End-to-End Recall Trace:** Trace any batch across every storage position, handling unit, and outbound dispatch in seconds.

### D. Offline-Ready Rack Safety & Auto-Blocking
- **Mobile-First Offline Inspections:** Inspectors can save drafts and queue inspection submissions offline in the browser (`IndexedDB`) with automatic duplicate-safe sync when connectivity returns.
- **QR Code Rack & Position Scanning:** Random non-sensitive QR tokens on racks and positions open live rack condition, assignments, inspection history, and open actions.
- **Automatic Critical Safety Block:** Any *Critical* inspection finding or damage report automatically blocks the affected rack or position (refusing new putaway) and creates a corrective action. Completing a maintenance repair **never** auto-clears the block — only an authorised safety officer can verify and clear it, with full status history logging.

### E. GS1 Handling-Unit (HU) Tracking & Nesting
- Supports 10 standard HU types (`Carton`, `Box`, `Bag`, `Pallet`, `Container`, `Crate`, `Bundle`, `Trolley`, `Luggage Item`, `Custom`).
- **Nesting & Cascade Moves:** Pack cartons into pallets (`parent_hu_id`); moving the parent automatically updates every child and records individual child movement history while preserving each item's unique reference.
- **GS1 SSCC-18 & Labels:** Automatically generates Mod-10 validated GS1 SSCC-18 numbers when a company configures a GS1 prefix (or internal HU numbers otherwise), and prints **Code 128**, **GS1-128**, and **QR** labels from templates.

---

## 3. Complete Operational Modules

| Module | Operational Capabilities |
|---|---|
| **1. Tenancy, Security & Audit** | Multi-company isolation (`company_id` enforced on every query), 8 pre-configured roles (*Super Admin, Company Admin, Warehouse Manager, Supervisor, Inventory Executive, HR Manager, Operator, Auditor*), granular permission matrix, rate-limited login/scan endpoints, and immutable before/after JSON audit logs. |
| **2. Warehouse Master** | 10 editable warehouse categories (*General, Cold Storage, Fragile, Bonded, Hazardous, E-Commerce Fulfilment, 3PL, Airport/Luggage, Document Storage, High-Value*), physical dimensions with unit conversion (`m`, `ft`, `sq m`, `sq ft`, `cu m`, `cu ft`), engineering load limits, capacity calculator with over-limit warnings, and document uploads. |
| **3. Location Hierarchy** | Full 8-level hierarchy: `Warehouse → Zone → Aisle → Rack Row → Rack → Bay → Level → Position`. Includes bulk rack/position generator (1,000+ positions atomically), unique location codes, temperature/humidity ranges, and printable Code 128 / QR label sheets. |
| **4. Clients & Space Allocation** | Client profiles, contracts, space allocations (by warehouse, zone, aisle, rack, bay, or position), 7-measure space reconciliation (*Total, Usable, Allocated, Reserved, Occupied, Available, Unallocated*), overlap prevention, expiring cross-client override approvals, and client-scoped visibility. |
| **5. Visual Warehouse (2D/3D)** | Dynamic 2D SVG map, Three.js 3D warehouse scene, 8 separate operational/safety overlay layers (*Occupancy, Capacity, Client, Expiry, Rack Safety, Damage, Maintenance, Movement*), rack elevation panel, and versioned layout editor. |
| **6. Products & Expiry** | SKU master with dimensions, weights, barcodes/GTINs, and handling rules (*perishable, fragile, glass, keep upright, do not stack, hazardous, high-value, serialised, batch-controlled*), compatibility checks, expiry dashboard, and batch recall trace. |
| **7. Inventory Engine** | Opening stock, receipts, issues, transfers, reservations, reversals, adjustments with approval thresholds, and cycle/partial/full physical counts with variance approval. |
| **8. Inbound Receiving & Putaway** | Expected receipts / ASNs, vehicle gate-in logs, unloading & quality inspection, batch/expiry capture, rule-ranked putaway recommendations (checking blocked racks, client allocation, compatibility, and capacity), and automatic Quarantine/Damaged routing on failed inspection. |
| **9. Outbound & Dispatch** | Dispatch orders, FEFO/FIFO stock allocation (excluding expired/quarantined/damaged/blocked stock), optional picklists, scan-confirmed picking (with short-pick re-allocation & cycle count trigger), packing with packaging material consumption, vehicle loading, and gate-out manifest/PDF. |
| **10. Handling-Unit Tracking** | Full 14-state HU lifecycle with illegal-transition protection (e.g., *Delivered → Stored* blocked), nested pack/unpack, scan-driven movement timeline, and template-driven Code 128 / GS1-128 / QR label printing. |
| **11. Rack Safety** | Inspection templates & schedules, overdue tracking, photo evidence references, damage reports, corrective actions, maintenance work orders (before/after photos & cost), QR token lookup, and offline IndexedDB inspection sync. |
| **12. Operations Support** | **Equipment:** register forklifts/scanners/printers/scales, assignments, preventive maintenance calendar, inspections, breakdowns & alerts. **People:** departments, shifts, white/blue-collar staff, check-in/out with late/early/overtime calculation, optional geofence consent, supervisor-approved attendance corrections, and monthly reports. **Tasks:** assign/start/complete/verify tasks (`putaway`, `pick`, `pack`, `count`, `move`, `inspection`, `cleaning`) with employee scan enforcement and productivity tracking. |
| **13. Billing, KPIs & Reporting** | Configurable rate cards (sq ft, sq m, pallet, rack, bin, position, cubic, day, month, handling, picking, packing, labelling, equipment, labour, minimum charges), daily client utilization snapshots, company-defined tax rules, invoice review/approval/issue, payment allocation, executive KPI dashboard, and **18 searchable, filterable, paginated reports** with Excel (`.csv`/`.xlsx`) and PDF export. |

---

## 4. Ideal Industries & Use Cases

- **3PL & Multi-Client Warehousing:** Dedicated client space allocations, client-scoped portals, daily occupancy snapshots, and automated cycle-end invoicing.
- **Cold Chain, Food & Pharma:** Temperature-zone rules, FEFO picking, dynamic expiry colour dashboards, automated quarantine, and instant batch recall tracing.
- **E-Commerce & Retail Fulfilment:** High-speed scan-to-putaway, pick-pack-ship workflows, GS1 SSCC-18 pallet/carton nesting, and operator productivity tracking.
- **Manufacturing & Heavy Storage:** Engineering load-limit enforcement, rack safety inspections with Critical auto-blocking, and MHE/forklift maintenance alerts.

---

## 5. Security, Reliability & Architecture Summary

- **Multi-Tenant Isolation:** Every business record carries `company_id` resolved strictly from the authenticated session or token — never trusted from client input.
- **Server-Side RBAC & Audit:** Every web screen and `/api/v1` endpoint enforces server-side permission codes (`module.resource.action`), CSRF protection on web forms, rate limiting on login/scan routes, and immutable audit logging.
- **Web + API Parity:** Both the responsive Bootstrap 5 web application and the `/api/v1` REST API share the exact same transactional service layer.

---

*For technical API references, deployment checklists, and administrator guides, refer to the `docs/` directory in the repository.*
