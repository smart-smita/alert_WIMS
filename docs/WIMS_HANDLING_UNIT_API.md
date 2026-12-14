# WIMS Handling-Unit Tracking API (`/api/v1`)

All endpoints require `auth` + `tenant` filters (`company_id` resolved from the logged-in user) and route-level `wims_permit` checks.

## Endpoints

| Method | Path | Permission | Purpose |
|---|---|---|---|
| `GET` | `/api/v1/handling-units` | `hu.unit.view` | List handling units for company |
| `POST` | `/api/v1/handling-units` | `hu.unit.create` | Create HU (generates SSCC-18 only if GS1 company prefix is configured) |
| `POST` | `/api/v1/handling-units/{id}/contents` | `hu.unit.create` | Add content item preserving unique `item_ref` |
| `POST` | `/api/v1/handling-units/scan` | `hu.unit.scan` | Scan `hu_no`, `sscc`, or `barcode_value`; records movement and cascades to children |
| `POST` | `/api/v1/handling-units/{id}/move` | `hu.unit.update` | Move HU (and nested children) and/or transition status |
| `POST` | `/api/v1/handling-units/{parentId}/pack` | `hu.unit.pack` | Pack `child_hu_id` into `parentId` |
| `POST` | `/api/v1/handling-units/{childId}/unpack` | `hu.unit.pack` | Unpack child HU (`parent_hu_id = NULL`) and record movement |
| `GET` | `/api/v1/handling-units/{id}/timeline` | `hu.unit.view` | Get HU details, child `item_ref` contents, nested children, and movement history |
| `POST` | `/api/v1/handling-units/{id}/labels/print` | `hu.label.print` | Render Code 128, GS1-128, or QR label from template and record print job |

## Status Transitions

Allowed statuses: `created`, `received`, `inspected`, `stored`, `reserved`, `at_staging`, `loaded`, `in_transit`, `dispatched`, `delivered`, `returned`, `damaged`, `missing`, `quarantined`.

Illegal transitions (such as `delivered` -> `stored`) return HTTP `422`.
