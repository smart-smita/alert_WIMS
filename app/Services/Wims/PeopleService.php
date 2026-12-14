<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class PeopleService
{
    private BaseConnection $db;
    private AuditService $audit;

    public function __construct(BaseConnection $db)
    {
        $this->db    = $db;
        $this->audit = new AuditService($db);
    }

    public function calculateShiftMetrics(
        string $shiftStart,
        string $shiftEnd,
        int $graceMinutes,
        float $standardHours,
        string $checkInAt,
        string $checkOutAt,
        int $breakMinutes
    ): array {
        $workDate       = substr($checkInAt, 0, 10);
        $shiftStartTs   = strtotime($workDate . ' ' . $shiftStart);
        $shiftEndTs     = strtotime($workDate . ' ' . $shiftEnd);
        if ($shiftEndTs <= $shiftStartTs) {
            $shiftEndTs += 86400;
        }
        $inTs  = strtotime($checkInAt);
        $outTs = strtotime($checkOutAt);

        $lateRaw        = (int) floor(($inTs - $shiftStartTs) / 60);
        $isLate         = $lateRaw > $graceMinutes ? 1 : 0;
        $lateMinutes    = $isLate ? $lateRaw : 0;

        $earlyRaw       = (int) floor(($shiftEndTs - $outTs) / 60);
        $isEarly        = $earlyRaw > 0 ? 1 : 0;
        $earlyMinutes   = $isEarly ? $earlyRaw : 0;

        $grossMinutes   = max(0, (int) floor(($outTs - $inTs) / 60));
        $activeMinutes  = max(0, $grossMinutes - max(0, $breakMinutes));
        $standardMins   = (int) round($standardHours * 60);
        $overtimeMins   = max(0, $activeMinutes - $standardMins);

        return [
            'late_minutes'        => $lateMinutes,
            'is_late'             => $isLate,
            'early_leave_minutes' => $earlyMinutes,
            'is_early_leave'      => $isEarly,
            'active_minutes'      => $activeMinutes,
            'overtime_minutes'    => $overtimeMins,
        ];
    }

    public function listEmployees(TenantContext $ctx, ?int $warehouseScopeId = null): array
    {
        $builder = $this->db->table('wims_employees e')
            ->select('e.*, d.name AS department_name, s.name AS shift_name')
            ->join('wims_departments d', 'd.id = e.department_id', 'left')
            ->join('wims_shifts s', 's.id = e.shift_id', 'left')
            ->where('e.company_id', $ctx->companyId);

        $resolvedScope = $warehouseScopeId ?? $this->resolveUserWarehouseScope($ctx);
        if ($resolvedScope !== null && $resolvedScope > 0) {
            $builder->where('e.warehouse_id', $resolvedScope);
        }

        return $builder->orderBy('e.full_name', 'ASC')->get()->getResultArray();
    }

    public function createDepartment(array $data, TenantContext $ctx): int
    {
        $code = trim((string) ($data['code'] ?? ''));
        $name = trim((string) ($data['name'] ?? ''));
        if ($code === '' || $name === '') {
            throw new DomainException('Department code and name are required.');
        }

        $this->db->table('wims_departments')->insert([
            'company_id' => $ctx->companyId,
            'code'       => $code,
            'name'       => $name,
            'status'     => WimsStatus::ACTIVE,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insertID();
    }

    public function createShift(array $data, TenantContext $ctx): int
    {
        $warehouseId = (int) ($data['warehouse_id'] ?? 0);
        $code        = trim((string) ($data['code'] ?? ''));
        $name        = trim((string) ($data['name'] ?? ''));
        if ($warehouseId <= 0 || $code === '' || $name === '') {
            throw new DomainException('warehouse_id, code, and name are required.');
        }

        $this->db->table('wims_shifts')->insert([
            'company_id'     => $ctx->companyId,
            'warehouse_id'   => $warehouseId,
            'code'           => $code,
            'name'           => $name,
            'start_time'     => (string) ($data['start_time'] ?? '09:00:00'),
            'end_time'       => (string) ($data['end_time'] ?? '17:00:00'),
            'grace_minutes'  => max(0, (int) ($data['grace_minutes'] ?? 10)),
            'standard_hours' => number_format((float) ($data['standard_hours'] ?? 8.0), 2, '.', ''),
            'weekly_off_day' => (string) ($data['weekly_off_day'] ?? 'Sunday'),
            'status'         => WimsStatus::ACTIVE,
            'created_at'     => gmdate('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insertID();
    }

    public function createEmployee(array $data, TenantContext $ctx): int
    {
        $warehouseId = (int) ($data['warehouse_id'] ?? 0);
        $code        = trim((string) ($data['employee_code'] ?? ''));
        $name        = trim((string) ($data['full_name'] ?? ''));
        $collar      = in_array($data['collar_type'] ?? 'blue_collar', ['white_collar', 'blue_collar'], true)
            ? (string) $data['collar_type']
            : 'blue_collar';

        if ($warehouseId <= 0 || $code === '' || $name === '') {
            throw new DomainException('warehouse_id, employee_code, and full_name are required.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('wims_employees')->insert([
            'company_id'              => $ctx->companyId,
            'warehouse_id'            => $warehouseId,
            'user_id'                 => !empty($data['user_id']) ? (int) $data['user_id'] : null,
            'department_id'           => !empty($data['department_id']) ? (int) $data['department_id'] : null,
            'shift_id'                => !empty($data['shift_id']) ? (int) $data['shift_id'] : null,
            'employee_code'           => $code,
            'full_name'               => $name,
            'collar_type'             => $collar,
            'designation'             => trim((string) ($data['designation'] ?? 'Associate')),
            'geofence_consent'        => !empty($data['geofence_consent']) ? 1 : 0,
            'geofence_consent_text'   => $data['geofence_consent_text'] ?? null,
            'location_retention_days' => max(1, (int) ($data['location_retention_days'] ?? 30)),
            'status'                  => WimsStatus::ACTIVE,
            'created_at'              => $now,
            'updated_at'              => $now,
        ]);

        return (int) $this->db->insertID();
    }

    public function checkIn(int $employeeId, string $checkInAt, ?float $lat, ?float $lng, TenantContext $ctx): array
    {
        $emp = $this->db->table('wims_employees')->where('company_id', $ctx->companyId)->where('id', $employeeId)->get()->getRowArray();
        if (!$emp) {
            throw new DomainException('Employee not found.');
        }

        $workDate = substr($checkInAt, 0, 10);
        $shift    = !empty($emp['shift_id']) ? $this->db->table('wims_shifts')->where('id', (int) $emp['shift_id'])->get()->getRowArray() : null;
        $isLate   = 0;
        $lateMins = 0;
        if ($shift) {
            $shiftStartTs = strtotime($workDate . ' ' . $shift['start_time']);
            $diff         = (int) floor((strtotime($checkInAt) - $shiftStartTs) / 60);
            if ($diff > (int) $shift['grace_minutes']) {
                $isLate   = 1;
                $lateMins = $diff;
            }
        }

        $geoStatus = ($lat !== null && $lng !== null && !empty($emp['geofence_consent'])) ? 'verified' : 'not_checked';
        $now       = gmdate('Y-m-d H:i:s');

        $this->db->table('wims_attendance_logs')->insert([
            'company_id'      => $ctx->companyId,
            'warehouse_id'    => (int) $emp['warehouse_id'],
            'employee_id'     => $employeeId,
            'shift_id'        => $emp['shift_id'],
            'work_date'       => $workDate,
            'check_in_at'     => $checkInAt,
            'late_minutes'    => $lateMins,
            'is_late'         => $isLate,
            'geofence_lat'    => ($geoStatus === 'verified') ? $lat : null,
            'geofence_lng'    => ($geoStatus === 'verified') ? $lng : null,
            'geofence_status' => $geoStatus,
            'status'          => 'present',
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        return $this->db->table('wims_attendance_logs')->where('id', (int) $this->db->insertID())->get()->getRowArray();
    }

    public function checkOut(int $employeeId, string $checkOutAt, int $breakMinutes, TenantContext $ctx): array
    {
        $workDate = substr($checkOutAt, 0, 10);
        $log      = $this->db->table('wims_attendance_logs')
            ->where('company_id', $ctx->companyId)
            ->where('employee_id', $employeeId)
            ->where('work_date', $workDate)
            ->get()
            ->getRowArray();

        if (!$log || empty($log['check_in_at'])) {
            throw new DomainException('No check-in record found for ' . $workDate);
        }

        $shift = !empty($log['shift_id']) ? $this->db->table('wims_shifts')->where('id', (int) $log['shift_id'])->get()->getRowArray() : null;
        $metrics = $this->calculateShiftMetrics(
            $shift ? (string) $shift['start_time'] : '09:00:00',
            $shift ? (string) $shift['end_time'] : '17:00:00',
            $shift ? (int) $shift['grace_minutes'] : 10,
            $shift ? (float) $shift['standard_hours'] : 8.0,
            (string) $log['check_in_at'],
            $checkOutAt,
            $breakMinutes
        );

        $this->db->table('wims_attendance_logs')->where('id', (int) $log['id'])->update(array_merge($metrics, [
            'check_out_at'  => $checkOutAt,
            'break_minutes' => $breakMinutes,
            'updated_at'    => gmdate('Y-m-d H:i:s'),
        ]));

        return $this->db->table('wims_attendance_logs')->where('id', (int) $log['id'])->get()->getRowArray();
    }

    public function requestCorrection(int $logId, ?string $reqIn, ?string $reqOut, string $reason, TenantContext $ctx): int
    {
        $log = $this->db->table('wims_attendance_logs')->where('company_id', $ctx->companyId)->where('id', $logId)->get()->getRowArray();
        if (!$log) {
            throw new DomainException('Attendance log not found.');
        }

        $this->db->table('wims_attendance_corrections')->insert([
            'company_id'             => $ctx->companyId,
            'warehouse_id'           => (int) $log['warehouse_id'],
            'attendance_log_id'      => $logId,
            'employee_id'            => (int) $log['employee_id'],
            'requested_by_user_id'   => $ctx->userId,
            'requested_check_in_at'  => $reqIn,
            'requested_check_out_at' => $reqOut,
            'reason'                 => trim($reason),
            'status'                 => 'pending',
            'created_at'             => gmdate('Y-m-d H:i:s'),
        ]);

        return (int) $this->db->insertID();
    }

    public function approveCorrection(int $correctionId, bool $approve, TenantContext $ctx): void
    {
        $corr = $this->db->table('wims_attendance_corrections')
            ->where('company_id', $ctx->companyId)
            ->where('id', $correctionId)
            ->get()
            ->getRowArray();

        if (!$corr) {
            throw new DomainException('Attendance correction request not found.');
        }
        if ((int) $corr['requested_by_user_id'] === $ctx->userId) {
            throw new DomainException('Self-approval is blocked: a supervisor must approve this correction.');
        }
        if ($corr['status'] !== 'pending') {
            throw new DomainException('Correction has already been processed.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transStart();
        $this->db->table('wims_attendance_corrections')->where('id', $correctionId)->update([
            'status'              => $approve ? 'approved' : 'rejected',
            'approved_by_user_id' => $ctx->userId,
            'approved_at'         => $now,
        ]);

        if ($approve) {
            $log   = $this->db->table('wims_attendance_logs')->where('id', (int) $corr['attendance_log_id'])->get()->getRowArray();
            $inAt  = $corr['requested_check_in_at'] ?: $log['check_in_at'];
            $outAt = $corr['requested_check_out_at'] ?: $log['check_out_at'];
            $upd   = ['check_in_at' => $inAt, 'check_out_at' => $outAt, 'updated_at' => $now];

            if ($inAt && $outAt) {
                $shift   = !empty($log['shift_id']) ? $this->db->table('wims_shifts')->where('id', (int) $log['shift_id'])->get()->getRowArray() : null;
                $metrics = $this->calculateShiftMetrics(
                    $shift ? (string) $shift['start_time'] : '09:00:00',
                    $shift ? (string) $shift['end_time'] : '17:00:00',
                    $shift ? (int) $shift['grace_minutes'] : 10,
                    $shift ? (float) $shift['standard_hours'] : 8.0,
                    (string) $inAt,
                    (string) $outAt,
                    (int) ($log['break_minutes'] ?? 0)
                );
                $upd = array_merge($upd, $metrics);
            }
            $this->db->table('wims_attendance_logs')->where('id', (int) $log['id'])->update($upd);
        }

        $this->audit->record($ctx->companyId, $ctx->userId, WimsStatus::AUDIT_APPROVE, 'attendance_correction', (string) $correctionId, ['status' => 'pending'], ['status' => $approve ? 'approved' : 'rejected'], $ctx->ipAddress, $ctx->requestId);
        $this->db->transComplete();
    }

    public function getMonthlyReport(int $companyId, string $monthYm, ?int $warehouseScopeId = null): array
    {
        $builder = $this->db->table('wims_attendance_logs a')
            ->select('e.employee_code, e.full_name, e.collar_type, COUNT(a.id) AS days_logged, SUM(a.is_late) AS late_days, SUM(a.active_minutes) AS total_active_minutes, SUM(a.overtime_minutes) AS total_overtime_minutes')
            ->join('wims_employees e', 'e.id = a.employee_id', 'inner')
            ->where('a.company_id', $companyId)
            ->like('a.work_date', $monthYm, 'after');

        if ($warehouseScopeId !== null && $warehouseScopeId > 0) {
            $builder->where('a.warehouse_id', $warehouseScopeId);
        }

        return $builder->groupBy('e.id')->get()->getResultArray();
    }

    private function resolveUserWarehouseScope(TenantContext $ctx): ?int
    {
        if (in_array($ctx->roleCode, ['super_admin', 'company_admin', 'hr_manager'], true)) {
            return null;
        }
        if (!$this->db->tableExists('wims_user_scopes')) {
            return null;
        }
        $scope = $this->db->table('wims_user_scopes')
            ->select('warehouse_id')
            ->where('user_id', $ctx->userId)
            ->where('warehouse_id IS NOT NULL', null, false)
            ->get()
            ->getRowArray();

        return $scope ? (int) $scope['warehouse_id'] : null;
    }
}
