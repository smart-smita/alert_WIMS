# WIMS Inventory Engine API Note (`/api/v1`)

All stock-changing endpoints require `wims_auth`, `wims_tenant`, `wims_permit:<code>`, and an `Idempotency-Key` header (or `idempotency_key` body field). Repeated keys return the original `txn_id` without writing duplicate ledger rows.

- `GET /api/v1/inventory/balances?warehouse_id=` (`inventory.stock.view`) — Returns `qty_on_hand`, `qty_reserved`, and `qty_available`.
- `GET /api/v1/inventory/ledger?warehouse_id=` (`inventory.stock.view`) — Append-only `wims_stock_transactions`.
- `POST /api/v1/inventory/opening` (`inventory.receipt.create`)
- `POST /api/v1/inventory/receipts` (`inventory.receipt.create`, rate-limited)
- `POST /api/v1/inventory/issues` (`inventory.dispatch.create`, rate-limited)
- `POST /api/v1/inventory/transfers` (`inventory.transfer.create`, rate-limited) — Locks positions in primary-key order.
- `POST /api/v1/inventory/reserve` (`inventory.transfer.create`) — Blocks expired/quarantined batches unless an approved exception exists.
- `POST /api/v1/inventory/release` (`inventory.transfer.create`)
- `POST /api/v1/inventory/reverse` (`inventory.adjustment.approve`) — Writes offsetting transaction with `reverses_txn_id`.
- `POST /api/v1/inventory/adjustments` (`inventory.adjustment.create`)
- `POST /api/v1/inventory/adjustments/{id}/approve` (`inventory.adjustment.approve`) — Enforces different approver (`403 SELF_APPROVAL_BLOCKED`).

