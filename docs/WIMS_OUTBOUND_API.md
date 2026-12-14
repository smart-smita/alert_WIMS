# WIMS Outbound API Note (`/api/v1`)

All endpoints require `wims_auth`, `wims_tenant`, and `wims_permit:inventory.dispatch.create`.

- `POST /api/v1/dispatch-orders` — Create dispatch order with line items.
- `POST /api/v1/dispatch-orders/{id}/allocate` — Allocates available non-expired stock in **FEFO** or **FIFO** order, excluding quarantined/damaged/blocked stock, reserves under lock, and optionally generates a pick list.
- `POST /api/v1/pick-lists/{pickLineId}/confirm` (rate-limited) — Verifies scanned `location_code` + `product_id`, transfers to staging, and triggers cycle count on short pick.
- `POST /api/v1/dispatch-orders/{id}/pack` — Creates `not_shipped` package + lines and consumes packaging material if specified.
- `POST /api/v1/dispatch-orders/{id}/load` — Records vehicle loading.
- `POST /api/v1/dispatch-orders/{id}/gate-out` — Requires all items packed and vehicle loaded; releases reservations, posts dispatch ledger entries, marks packages `shipped`, and creates `wims_gate_out_logs`.
