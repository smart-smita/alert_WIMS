<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class EquipmentService
{
    private BaseConnection $db;
    private AuditService $audit;

    public function __construct(BaseConnection $db)
    {
        $this->db    = $db;
        $this->audit = new AuditService($db);
    }

    public function registerEquipment(array $data, TenantContext $ctx): int
    {
        $warehouseId = (int) ($data['warehouse_id'] ?? 0);
        $typeId      = (int) ($data['equipment_type_id'] ?? 0);
        $assetCode   = trim((string) ($data['asset_code'] ?? ''));
        $name        = trim((string) ($data['name'] ?? ''));

        if ($warehouseId <= 0 || $typeId <= 0 || $assetCode === '' || $name === '') {
            throw new DomainException('warehouse_id, equipment_type_id, asset_code, and name are required.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('wims_equipment')->insert([
            'company_id'          => $ctx->companyId,
            'warehouse_id'        => $warehouseId,
            'equipment_type_id'   => $typeId,
            'asset_code'          => $assetCode,
            'name'                => $name,
            'serial_no'           => $data['serial_no'] ?? null,
            'status'              => WimsStatus::ACTIVE,
            'next_maintenance_at' => $data['next_maintenance_at'] ?? null,
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);
        $id = (int) $this->db->insertID();

        $this->audit->record($ctx->companyId, $ctx->userId, WimsStatus::AUDIT_CREATE, 'equipment', (string) $id, null, ['asset_code' => $assetCode, 'name' => $name], $ctx->ipAddress, $ctx->requestId);
        return $id;
    }

    public function assignEquipment(int $equipmentId, int $userId, ?string $notes, TenantContext $ctx): void
    {
        $eq = $this->db->table('wims_equipment')->where('company_id', $ctx->companyId)->where('id', $equipmentId)->get()->getRowArray();
        if (!$eq) {
            throw new DomainException('Equipment not found.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transStart();
        $this->db->table('wims_equipment_assignments')
            ->where('company_id', $ctx->companyId)
            ->where('equipment_id', $equipmentId)
            ->where('returned_at', null)
            ->update(['returned_at' => $now]);

        $this->db->table('wims_equipment_assignments')->insert([
            'company_id'   => $ctx->companyId,
            'equipment_id' => $equipmentId,
            'user_id'      => $userId,
            'assigned_at'  => $now,
            'notes'        => $notes,
        ]);
        $this->db->table('wims_equipment')->where('id', $equipmentId)->update(['assigned_user_id' => $userId, 'updated_at' => $now]);
        $this->db->transComplete();
    }

    public function createMaintenancePlan(array $data, TenantContext $ctx): int
    {
        $eqId = (int) ($data['equipment_id'] ?? 0);
        $eq   = $this->db->table('wims_equipment')->where('company_id', $ctx->companyId)->where('id', $eqId)->get()->getRowArray();
        if (!$eq) {
            throw new DomainException('Equipment not found.');
        }

        $now     = gmdate('Y-m-d H:i:s');
        $dueDate = (string) ($data['next_due_date'] ?? gmdate('Y-m-d', strtotime('+30 days')));
        $this->db->table('wims_equipment_maintenance_plans')->insert([
            'company_id'    => $ctx->companyId,
            'warehouse_id'  => (int) $eq['warehouse_id'],
            'equipment_id'  => $eqId,
            'plan_title'    => trim((string) ($data['plan_title'] ?? 'Preventive Maintenance')),
            'interval_days' => max(1, (int) ($data['interval_days'] ?? 30)),
            'next_due_date' => $dueDate,
            'status'        => 'scheduled',
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
        $planId = (int) $this->db->insertID();
        $this->db->table('wims_equipment')->where('id', $eqId)->update(['next_maintenance_at' => $dueDate, 'updated_at' => $now]);

        return $planId;
    }

    public function recordInspection(int $equipmentId, string $result, ?string $notes, TenantContext $ctx): int
    {
        $eq = $this->db->table('wims_equipment')->where('company_id', $ctx->companyId)->where('id', $equipmentId)->get()->getRowArray();
        if (!$eq) {
            throw new DomainException('Equipment not found.');
        }

        $this->db->table('wims_equipment_inspections')->insert([
            'company_id'      => $ctx->companyId,
            'equipment_id'    => $equipmentId,
            'inspected_by'    => $ctx->userId,
            'inspection_date' => gmdate('Y-m-d'),
            'result'          => $result,
            'notes'           => $notes,
            'created_at'      => gmdate('Y-m-d H:i:s'),
        ]);

        return (int) $this->db->insertID();
    }

    public function reportBreakdown(int $equipmentId, string $description, float $repairCost, TenantContext $ctx): int
    {
        $eq = $this->db->table('wims_equipment')->where('company_id', $ctx->companyId)->where('id', $equipmentId)->get()->getRowArray();
        if (!$eq) {
            throw new DomainException('Equipment not found.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('wims_equipment_breakdowns')->insert([
            'company_id'   => $ctx->companyId,
            'warehouse_id' => (int) $eq['warehouse_id'],
            'equipment_id' => $equipmentId,
            'reported_by'  => $ctx->userId,
            'description'  => $description,
            'repair_cost'  => number_format($repairCost, 2, '.', ''),
            'status'       => 'open',
            'created_at'   => $now,
        ]);
        $id = (int) $this->db->insertID();
        $this->db->table('wims_equipment')->where('id', $equipmentId)->update(['status' => 'maintenance', 'updated_at' => $now]);

        return $id;
    }

    public function getDueMaintenanceAlerts(int $companyId, ?string $asOfDate = null): array
    {
        $date = $asOfDate ?? gmdate('Y-m-d', strtotime('+7 days'));
        return $this->db->table('wims_equipment_maintenance_plans p')
            ->select('p.*, e.asset_code, e.name AS equipment_name')
            ->join('wims_equipment e', 'e.id = p.equipment_id', 'left')
            ->where('p.company_id', $companyId)
            ->where('p.status', 'scheduled')
            ->where('p.next_due_date <=', $date)
            ->orderBy('p.next_due_date', 'ASC')
            ->get()
            ->getResultArray();
    }
}
