# WIMS Location Hierarchy API Note (`/api/v1`)

All endpoints require `wims_auth`, `wims_tenant`, and `wims_permit:<code>`. `company_id` is resolved strictly from the authenticated user.

- `GET /api/v1/warehouses/{id}/tree` (`racks.rack.view`) — Returns zones, aisles, rack rows, and racks for the warehouse.
- `POST /api/v1/zones` (`racks.rack.create`)
- `POST /api/v1/aisles` (`racks.rack.create`)
- `POST /api/v1/rack-rows` (`racks.rack.create`)
- `POST /api/v1/racks/generate` (`racks.rack.create`) — Atomically creates rack, bays, levels, and all `WH-Z-A-RR-RK-B-L-P` positions; returns `409 DUPLICATE_LOCATION_CODE` on collision.
- `GET /api/v1/search/locate/{codeOrId}` (`racks.rack.view`, rate-limited) — Returns full hierarchy path, stored balances, free weight, free volume, and inspection status.

