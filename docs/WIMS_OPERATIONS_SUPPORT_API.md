# WIMS Operations Support API (`/api/v1`)

All endpoints require `auth` + `tenant` filters and `wims_permit` checks.

## Equipment
- `POST /api/v1/ops/equipment` (`ops.equipment.manage`) — register equipment
- `GET /api/v1/ops/equipment/alerts` (`ops.equipment.view`) — due maintenance alerts

## People & Attendance
- `GET /api/v1/ops/employees` (`ops.people.view`) — list employees (enforces company and warehouse scope)
- `POST /api/v1/ops/employees` (`ops.people.manage`) — create employee (white/blue collar, geofence consent & retention)
- `POST /api/v1/ops/attendance/check-in` (`ops.attendance.checkin`) — check in with late/geofence check
- `POST /api/v1/ops/attendance/check-out` (`ops.attendance.checkin`) — check out with breaks, active time, and overtime
- `POST /api/v1/ops/attendance/corrections` (`ops.attendance.checkin`) — request attendance correction
- `POST /api/v1/ops/attendance/corrections/{id}/approve` (`ops.attendance.approve`) — supervisor approval (self-approval blocked)

## Tasks & Productivity
- `POST /api/v1/ops/tasks` (`ops.task.manage`) — create & assign task (`putaway`, `pick`, `pack`, `count`, `move`, `inspection`, `cleaning`)
- `POST /api/v1/ops/tasks/{id}/start` (`ops.task.execute`) — start task (assigned employee only)
- `POST /api/v1/ops/tasks/{id}/complete` (`ops.task.execute`) — complete task & compute productivity rate
- `POST /api/v1/ops/tasks/{id}/verify` (`ops.task.verify`) — verify or reject task
