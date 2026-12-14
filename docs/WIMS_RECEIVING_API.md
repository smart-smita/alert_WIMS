# WIMS Receiving & Putaway API Note (`/api/v1`)

All endpoints require `wims_auth`, `wims_tenant`, and `wims_permit:inventory.receipt.create`.

- `POST /api/v1/receiving/expected` — Create expected receipt.
- `POST /api/v1/receiving/gate-entry` — Log vehicle gate entry & dock door.
- `POST /api/v1/receiving/grn` — Start goods receipt unloading.
- `POST /api/v1/receiving/grn/{id}/inspect` — Record received qty, batch/expiry, quality inspection (`passed`, `failed_quarantine`, `failed_damaged`), and generate recommended putaway task via `PutawayRuleEngine`.
- `POST /api/v1/receiving/putaway/{taskId}/confirm` (requires `Idempotency-Key`, rate-limited) — Validates scanned `location_code` through `PutawayRuleEngine`, requires `override_reason` if different from recommended, and posts `StockService::receive()`.

