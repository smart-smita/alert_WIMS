# WIMS User Manual & Administrator Guide

## Part 1: User Manual (Warehouse Operations)
1. **Receiving & Putaway (`wims/receiving`)**: Log vehicle gate entry, start Goods Receipt (GRN), record inspection pass/fail (failed stock routes to Quarantine/Damaged), and confirm putaway by scanning the recommended position.
2. **Inventory & Transfers (`wims/inventory`)**: View live balances, execute transfers with `Idempotency-Key` protection, request stock adjustments (requires a different approver), and run cycle/full counts.
3. **Outbound (`wims/outbound/orders`)**: Create dispatch orders, allocate stock (FEFO/FIFO excluding expired/quarantined/blocked), confirm picks, pack with packaging materials, load vehicles, and gate-out.
4. **Handling Units (`wims/handling-units`)**: Create cartons/pallets/containers, pack/unpack nested HUs, scan HU/SSCC codes, and print Code 128 / GS1-128 / QR labels.
5. **Rack Safety (`wims/safety/execute`)**: Execute mobile-first inspections (works offline via IndexedDB and syncs automatically), report damage (Critical findings auto-block racks/positions), and track corrective actions.
6. **Operations Support (`wims/ops/tasks`)**: Check in/out for shifts, request attendance corrections, and scan/complete assigned tasks.

## Part 2: Administrator Guide
1. **Tenancy & RBAC (`wims/companies`, `wims/users`, `wims/roles`, `wims/audit-logs`)**: Manage companies, assign scoped roles (`Super Admin`, `Company Admin`, `Warehouse Manager`, `Supervisor`, `Inventory Executive`, `HR Manager`, `Operator`, `Auditor`), and review immutable audit logs.
2. **Warehouse & Hierarchy (`wims/warehouses`, `wims/locations`)**: Configure categories, measurements, load limits, zones, aisles, rack rows, racks, bays, levels, and positions (with bulk generation and printable QR/Code 128 sheets).
3. **Clients & Space (`wims/clients`, `wims/space-allocations`)**: Manage client contracts, dedicated space allocations, and expiring cross-client overrides.
4. **Billing & Reports (`wims/billing/rate-cards`, `wims/billing/invoices`, `wims/billing/reports`)**: Configure client rate cards and company tax rules, generate/approve/issue cycle-end invoices, allocate payments, monitor KPIs, and export all 18 reports to Excel/PDF.
