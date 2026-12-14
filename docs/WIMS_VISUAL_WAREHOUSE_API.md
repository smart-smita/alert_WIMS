# WIMS Visual Warehouse API Note (`/api/v1`)

All endpoints require `wims_auth`, `wims_tenant`, and `wims_permit:<code>`. Coordinates are in **metres** (`X` = length, `Y` = up, `Z` = width, origin at south-west floor corner).

- `GET /api/v1/warehouses/{id}/scene` (`racks.rack.view`) — Warehouse dimensions, published version, and visible `wims_map_objects`.
- `GET /api/v1/warehouses/{id}/scene/overlay?layer=` (`racks.rack.view`) — Separate layers: `occupancy`, `capacity`, `client`, `expiry`, `rack_safety`, `damage`, `maintenance`, `movement` (expiry and rack_safety are never merged; returns both `color` and `status_text`).
- `GET /api/v1/racks/{id}/elevation` (`racks.rack.view`) — Rack bays, levels, positions, and live `qty_sum` from `wims_inventory_balances`.
- `GET /api/v1/search/locate?q=` (`racks.rack.view`, rate-limited) — Locates position/rack for map highlight and 3D fly-to.
- `POST /api/v1/warehouses/{id}/layout-drafts` (`warehouses.warehouse.update`)
- `PUT /api/v1/layout-drafts/{id}/objects/{objectId}` (`warehouses.warehouse.update`)
- `POST /api/v1/layout-drafts/{id}/validate` (`warehouses.warehouse.update`) — Validates boundary, height, 2D overlap, and approved load limits.
- `POST /api/v1/layout-drafts/{id}/publish` (`warehouses.warehouse.update`) — Blocks with `409 RELOCATION_REQUIRED:{reqId}` and generates `wims_relocation_requests` + `wims_relocation_lines` if stocked racks are moved or removed.
- `GET /api/v1/warehouses/{id}/layout-versions` (`racks.rack.view`)

