<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class TaskProductivityService
{
    public const TASK_TYPES = ['putaway', 'pick', 'pack', 'count', 'move', 'inspection', 'cleaning'];

    private BaseConnection $db;
    private AuditService $audit;

    public function __construct(BaseConnection $db)
    {
        $this->db    = $db;
        $this->audit = new AuditService($db);
    }

    public function createTask(array $data, TenantContext $ctx): int
    {
        $warehouseId = (int) ($data['warehouse_id'] ?? 0);
        $empId       = (int) ($data['assigned_employee_id'] ?? 0);
        $taskType    = (string) ($data['task_type'] ?? 'putaway');
        $title       = trim((string) ($data['title'] ?? ''));

        if ($warehouseId <= 0 || $empId <= 0 || $title === '') {
            throw new DomainException('warehouse_id, assigned_employee_id, and title are required.');
        }
        if (!in_array($taskType, self::TASK_TYPES, true)) {
            throw new DomainException('Invalid task_type: ' . $taskType);
        }

        $emp = $this->db->table('wims_employees')->where('company_id', $ctx->companyId)->where('id', $empId)->get()->getRowArray();
        if (!$emp) {
            throw new DomainException('Assigned employee not found.');
        }

        $now    = gmdate('Y-m-d H:i:s');
        $taskNo = 'TSK-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $this->db->table('wims_operations_tasks')->insert([
            'company_id'           => $ctx->companyId,
            'warehouse_id'         => $warehouseId,
            'task_no'              => $taskNo,
            'task_type'            => $taskType,
            'title'                => $title,
            'assigned_employee_id' => $empId,
            'assigned_user_id'     => $emp['user_id'] ?? null,
            'target_qty'           => number_format((float) ($data['target_qty'] ?? 1), 4, '.', ''),
            'target_rate_per_hr'   => number_format((float) ($data['target_rate_per_hr'] ?? 10), 4, '.', ''),
            'status'               => 'assigned',
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);

        return (int) $this->db->insertID();
    }

    public function startTask(int $taskId, int $actingEmployeeId, TenantContext $ctx): array
    {
        $task = $this->assertTaskAssignedToEmployee($taskId, $actingEmployeeId, $ctx->companyId);
        $now  = gmdate('Y-m-d H:i:s');

        $this->db->table('wims_operations_tasks')->where('id', $taskId)->update([
            'status'     => 'in_progress',
            'started_at' => $task['started_at'] ?? $now,
            'updated_at' => $now,
        ]);

        return $this->db->table('wims_operations_tasks')->where('id', $taskId)->get()->getRowArray();
    }

    public function completeTask(int $taskId, int $actingEmployeeId, float $completedQty, ?int $activeSeconds, TenantContext $ctx): array
    {
        $task = $this->assertTaskAssignedToEmployee($taskId, $actingEmployeeId, $ctx->companyId);
        $now  = gmdate('Y-m-d H:i:s');

        $elapsed = $activeSeconds ?? ($task['started_at'] ? max(1, time() - strtotime((string) $task['started_at'])) : 60);
        $hours   = max(0.0001, $elapsed / 3600.0);
        $rate    = $completedQty / $hours;

        $this->db->table('wims_operations_tasks')->where('id', $taskId)->update([
            'completed_qty'     => number_format($completedQty, 4, '.', ''),
            'active_seconds'    => $elapsed,
            'productivity_rate' => number_format($rate, 4, '.', ''),
            'status'            => 'completed',
            'completed_at'      => $now,
            'updated_at'        => $now,
        ]);

        return $this->db->table('wims_operations_tasks')->where('id', $taskId)->get()->getRowArray();
    }

    public function verifyTask(int $taskId, bool $approved, ?string $rejectionReason, TenantContext $ctx): array
    {
        $task = $this->db->table('wims_operations_tasks')->where('company_id', $ctx->companyId)->where('id', $taskId)->get()->getRowArray();
        if (!$task) {
            throw new DomainException('Task not found.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('wims_operations_tasks')->where('id', $taskId)->update([
            'status'           => $approved ? 'verified' : 'rejected',
            'verified_by'      => $ctx->userId,
            'verified_at'      => $now,
            'rejection_reason' => $approved ? null : ($rejectionReason ?? 'Rejected during verification'),
            'updated_at'       => $now,
        ]);

        $this->audit->record($ctx->companyId, $ctx->userId, WimsStatus::AUDIT_APPROVE, 'operations_task', (string) $taskId, ['status' => $task['status']], ['status' => $approved ? 'verified' : 'rejected'], $ctx->ipAddress, $ctx->requestId);

        return $this->db->table('wims_operations_tasks')->where('id', $taskId)->get()->getRowArray();
    }

    public function cancelTask(int $taskId, TenantContext $ctx): void
    {
        $this->db->table('wims_operations_tasks')
            ->where('company_id', $ctx->companyId)
            ->where('id', $taskId)
            ->update(['status' => 'cancelled', 'updated_at' => gmdate('Y-m-d H:i:s')]);
    }

    public function getProductivitySummary(int $companyId): array
    {
        return $this->db->table('wims_operations_tasks t')
            ->select('e.employee_code, e.full_name, t.task_type, COUNT(t.id) AS tasks_done, SUM(t.completed_qty) AS total_qty, AVG(t.productivity_rate) AS avg_rate_per_hr, AVG(t.target_rate_per_hr) AS target_rate_per_hr')
            ->join('wims_employees e', 'e.id = t.assigned_employee_id', 'inner')
            ->where('t.company_id', $companyId)
            ->whereIn('t.status', ['completed', 'verified'])
            ->groupBy(['e.id', 't.task_type'])
            ->get()
            ->getResultArray();
    }

    private function assertTaskAssignedToEmployee(int $taskId, int $actingEmployeeId, int $companyId): array
    {
        $task = $this->db->table('wims_operations_tasks')->where('company_id', $companyId)->where('id', $taskId)->get()->getRowArray();
        if (!$task) {
            throw new DomainException('Task not found.');
        }
        if ((int) $task['assigned_employee_id'] !== $actingEmployeeId) {
            throw new DomainException('Employee can scan/execute only tasks assigned to them.');
        }

        return $task;
    }
}
