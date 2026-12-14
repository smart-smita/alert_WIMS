# WIMS Product & Expiry API Note (`/api/v1`)

All endpoints require `wims_auth`, `wims_tenant`, and `wims_permit:<code>`.

- `GET /api/v1/products` (`products.product.view`)
- `POST /api/v1/products` (`products.product.create`) — Supports `image` upload; enforces unique `(company_id, client_id, sku)`.
- `PUT /api/v1/products/{id}/handling-rules` (`products.product.update`)
- `POST /api/v1/batches` (`products.product.create`)
- `GET /api/v1/batches/{id}/trace` (`inventory.stock.view`) — Recall trace across positions and dispatches.
- `POST /api/v1/batches/{id}/exception` (`inventory.expired.override`) — Grants time-limited expired-stock exception with reason, optional second approver, and audit log.
- `GET /api/v1/expiry/dashboard` (`inventory.stock.view`) — Computes `colour`, `days_remaining`, and `status_text` at read time.
- `POST /api/v1/expiry/thresholds` (`products.product.update`) — Sets thresholds per `product`, `category`, `client`, `warehouse`, or `company`.
- CLI Cron: `php spark wims:expiry-scan` — Logs colour changes, quarantines expired batches, and creates quarantine move tasks.

