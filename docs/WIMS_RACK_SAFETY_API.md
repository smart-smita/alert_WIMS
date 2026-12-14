# WIMS Rack Safety API (`/api/v1`)

All endpoints require `auth` + `tenant` filters (`company_id` from logged-in user) and route-level `wims_permit` checks.

## Endpoints

| Method | Path | Permission | Purpose |
|---|---|---|---|
| `POST` | `/api/v1/safety/templates` | `racks.safety.inspect` | Create inspection template and checklist questions |
| `POST` | `/api/v1/safety/schedule` | `racks.safety.inspect` | Schedule inspection with due date and assignee |
| `POST` | `/api/v1/safety/inspections/submit` | `racks.safety.inspect` | Submit inspection (supports offline `client_submission_id` deduplication; Critical finding auto-blocks rack/position and creates corrective action) |
| `GET` | `/api/v1/safety/qr/{token}` | `racks.safety.view` | Resolve random rack/position QR token (rack info, open actions, recent inspections, status history) |
| `POST` | `/api/v1/safety/damage-reports` | `racks.safety.report_damage` | Submit damage report (Critical auto-blocks rack/position and creates corrective action) |
| `POST` | `/api/v1/safety/maintenance` | `racks.safety.maintenance` | Assign maintenance work order |
| `POST` | `/api/v1/safety/maintenance/{id}/complete` | `racks.safety.maintenance` | Complete repair with after-photo & cost (retains safety block) |
| `POST` | `/api/v1/safety/racks/{rackId}/clear` | `racks.safety.clear` | Verify and clear safety block, recording `wims_rack_status_history` |
