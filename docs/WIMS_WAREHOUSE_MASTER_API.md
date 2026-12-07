# WIMS Warehouse Master API Note (`/api/v1`)

All endpoints require `wims_auth`, `wims_tenant`, and `wims_permit:<code>`. `company_id` is taken strictly from the authenticated user.

- `GET /api/v1/warehouse-categories` (`warehouses.warehouse.view`)
- `POST /api/v1/warehouse-categories` (`warehouses.warehouse.create`)
- `GET /api/v1/warehouses` (`warehouses.warehouse.view`)
- `POST /api/v1/warehouses` (`warehouses.warehouse.create`)
- `GET /api/v1/warehouses/{id}` (`warehouses.warehouse.view`) — Returns warehouse, measurements, load_limits, documents, and `CapacityCalculator` summary + warnings
- `PUT /api/v1/warehouses/{id}` (`warehouses.warehouse.update`)
- `POST /api/v1/warehouses/{id}/deactivate` (`warehouses.warehouse.update`) — Returns `409 WAREHOUSE_HAS_TRANSACTIONS` if stock transactions exist
- `POST /api/v1/warehouses/{id}/measurements` (`warehouses.warehouse.update`)
- `POST /api/v1/warehouses/{id}/load-limits` (`warehouses.warehouse.update`) — Requires `approved_by_name` and `approval_reference`
- `GET /api/v1/warehouses/{id}/capacity` (`warehouses.warehouse.view`)

