# WIMS Tenancy & Security API Note (`/api/v1`)

## Authentication & Tenancy
- `POST /api/v1/auth/login` (rate-limited) — Body: `{ "identity": "username_or_email", "password": "..." }`. Returns `{ "success": true, "data": { "user": {...}, "token": "..." } }`.
- `POST /api/v1/auth/logout` — Requires `Authorization: Bearer <token>`. Revokes token and writes `logout` audit log.
- `GET /api/v1/auth/me` — Returns current authenticated user.
- `company_id` is **always** resolved server-side by `WimsTenantFilter` from the authenticated user, never from request parameters.

## Endpoints (All require `wims_auth`, `wims_tenant`, and `wims_permit:<code>`)
- `GET /api/v1/companies` (`companies.company.view`, Super Admin)
- `POST /api/v1/companies` (`companies.company.create`, Super Admin)
- `PUT /api/v1/companies/{id}` (`companies.company.update`, Super Admin)
- `POST /api/v1/companies/{id}/deactivate` (`companies.company.deactivate`, Super Admin)
- `GET /api/v1/users` (`users.user.view`) — Scoped to caller's `company_id`
- `POST /api/v1/users` (`users.user.create`) — Creates user + `wims_user_scopes` in caller's `company_id`
- `PUT /api/v1/users/{id}` (`users.user.update`) — Protects last active Company Admin
- `POST /api/v1/users/{id}/deactivate` (`users.user.deactivate`) — Protects last active Company Admin
- `GET /api/v1/roles` (`roles.role.view`)
- `PUT /api/v1/roles/{id}/permissions` (`roles.role.update`) — Blocks modifying read-only Auditor role
- `GET /api/v1/permissions` (`permissions.permission.view`)
- `GET /api/v1/audit-logs` (`audit.log.view`) — Scoped to caller's `company_id`, paged (`limit<=100`)

## Security Rules Enforced
- **Auditor** is strictly read-only (`*.view` + `GET`/`HEAD` only).
- **Self-approval** is blocked via `PermissionService::assertNotSelfApproval()`.
- Every denied permission check is recorded in `wims_audit_logs` (`action = 'denied'`).
- Every create, update, deactivate, login, and logout records `before_json`, `after_json`, `user_id`, `ip_address`, `request_id`, and UTC `created_at`.

