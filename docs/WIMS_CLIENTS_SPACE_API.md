# WIMS Clients & Space Allocation API Note (`/api/v1`)

All endpoints require `wims_auth`, `wims_tenant`, and `wims_permit:<code>`. Client-scoped users are restricted via `ClientScopeResolver`.

- `GET /api/v1/clients` (`clients.client.view`)
- `POST /api/v1/clients` (`clients.client.create`)
- `GET /api/v1/client-contracts` (`clients.client.view`)
- `POST /api/v1/client-contracts` (`clients.client.create`)
- `GET /api/v1/space-allocations` (`allocations.space.view`)
- `POST /api/v1/space-allocations` (`allocations.space.create`) — Rejects overlapping allocations to different clients (`409 OVERLAPPING_ALLOCATION`)
- `POST /api/v1/space-reservations` (`allocations.space.create`)
- `GET /api/v1/clients/{id}/utilisation?warehouse_id=...` (`allocations.space.view`) — Returns the 7 measures: `total`, `usable`, `allocated`, `reserved`, `occupied`, `available_within_allocation`, `unallocated`
- `POST /api/v1/space-overrides` (`allocations.space.create`)
- `POST /api/v1/space-overrides/{id}/approve` (`allocations.space.approve`) — Enforces different approver (`403 SELF_APPROVAL_BLOCKED`)

