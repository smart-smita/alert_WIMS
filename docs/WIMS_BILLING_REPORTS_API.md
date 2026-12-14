# WIMS Billing, KPIs & Reporting API (`/api/v1`)

All endpoints require `auth` + `tenant` filters and `wims_permit` checks.

## Billing & Taxes
- `POST /api/v1/billing/rate-cards` (`billing.rate.manage`) — create rate card and lines (`per_sq_ft`, `per_sq_m`, `per_pallet`, `per_rack`, `per_bin`, `per_position`, `per_cubic`, `per_day`, `per_month`)
- `POST /api/v1/billing/taxes` (`billing.rate.manage`) — configure company tax rules (never hardcoded)
- `POST /api/v1/billing/invoices/generate` (`billing.invoice.create`) — generate draft invoice from daily `wims_utilization_snapshots` and unbilled `wims_service_transactions`
- `POST /api/v1/billing/invoices/{id}/{review|approve|issue}` (`billing.invoice.approve`) — review, approve (self-approval blocked), and issue invoice
- `POST /api/v1/billing/invoices/{id}/payments` (`billing.payment.create`) — allocate payment and update `balance_due`

## CLI Command
- `php spark wims:utilization-snapshot [YYYY-MM-DD]` — records daily client occupancy snapshots

## KPIs & Reports
- `GET /api/v1/dashboard/kpis` (`reports.report.view`) — returns position occupancy, client space, near-expiry/expired, blocked racks, due inspections, open damage, inbound/outbound today, low stock, pending approvals
- `GET /api/v1/reports/{reportKey}` (`reports.report.view`) — supports `search`, `date_from`, `date_to`, `warehouse_id`, `page`, `per_page` across all 18 operational & financial reports
