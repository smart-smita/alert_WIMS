<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\UnitConverter;
use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class AllocationService
{
    private BaseConnection $db;
    private AuditService $audit;
    private ClientScopeResolver $scope;

    public function __construct(BaseConnection $db)
    {
        $this->db    = $db;
        $this->audit = new AuditService($db);
        $this->scope = new ClientScopeResolver($db);
    }

    public function createAllocation(array $input, TenantContext $ctx): int
    {
        $clientId    = (int) ($input['client_id'] ?? 0);
        $warehouseId = (int) ($input['warehouse_id'] ?? 0);
        $scopeLevel  = (string) ($input['scope_level'] ?? 'zone');
        $scopeId     = (int) ($input['scope_id'] ?? 0);
        $validFrom   = (string) ($input['valid_from'] ?? '');
        $validTo     = (string) ($input['valid_to'] ?? '');

        $allowedLevels = ['warehouse', 'zone', 'aisle', 'rack_row', 'rack', 'bay', 'position'];
        if ($clientId <= 0 || $warehouseId <= 0 || $scopeId <= 0 || !in_array($scopeLevel, $allowedLevels, true) || $validFrom === '' || $validTo === '') {
            throw new DomainException('VALIDATION_FAILED');
        }

        // Reject overlapping allocations to different clients on the same scope
        $overlap = $this->db->table('wims_space_allocations')
            ->where('company_id', $ctx->companyId)
            ->where('warehouse_id', $warehouseId)
            ->where('scope_level', $scopeLevel)
            ->where('scope_id', $scopeId)
            ->where('client_id !=', $clientId)
            ->where('status', WimsStatus::ACTIVE)
            ->where('valid_from <=', $validTo)
            ->where('valid_to >=', $validFrom)
            ->countAllResults();

        if ($overlap > 0) {
            throw new DomainException('OVERLAPPING_ALLOCATION');
        }

        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'company_id'   => $ctx->companyId,
            'client_id'    => $clientId,
            'contract_id'  => !empty($input['contract_id']) ? (int) $input['contract_id'] : null,
            'warehouse_id' => $warehouseId,
            'scope_level'  => $scopeLevel,
            'scope_id'     => $scopeId,
            'area_sqm'     => (float) ($input['area_sqm'] ?? 0),
            'pallets_cap'  => (float) ($input['pallets_cap'] ?? 0),
            'volume_cbm'   => (float) ($input['volume_cbm'] ?? 0),
            'weight_kg'    => (float) ($input['weight_kg'] ?? 0),
            'valid_from'   => $validFrom,
            'valid_to'     => $validTo,
            'status'       => WimsStatus::ACTIVE,
            'created_by'   => $ctx->userId ?: null,
            'created_at'   => $now,
            'updated_at'   => $now,
        ];

        $this->db->transBegin();
        $this->db->table('wims_space_allocations')->insert($row);
        $allocId = (int) $this->db->insertID();

        $this->db->table('wims_allocation_history')->insert([
            'company_id'    => $ctx->companyId,
            'allocation_id' => $allocId,
            'client_id'     => $clientId,
            'warehouse_id'  => $warehouseId,
            'event_type'    => 'created',
            'snapshot_json' => json_encode($row, JSON_UNESCAPED_UNICODE),
            'actor_id'      => $ctx->userId ?: null,
            'created_at'    => $now,
        ]);

        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_CREATE, 'space_allocation', (string) $allocId, null, $row, $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
        return $allocId;
    }

    public function createReservation(array $input, TenantContext $ctx): int
    {
        $clientId     = (int) ($input['client_id'] ?? 0);
        $warehouseId  = (int) ($input['warehouse_id'] ?? 0);
        $allocationId = (int) ($input['allocation_id'] ?? 0);
        $from         = (string) ($input['reserved_from'] ?? gmdate('Y-m-d'));
        $to           = (string) ($input['reserved_to'] ?? gmdate('Y-m-d', strtotime('+30 days')));

        if ($clientId <= 0 || $warehouseId <= 0 || $allocationId <= 0) {
            throw new DomainException('VALIDATION_FAILED');
        }
        $this->scope->assertClientAllowed($ctx, $clientId);

        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'company_id'    => $ctx->companyId,
            'client_id'     => $clientId,
            'warehouse_id'  => $warehouseId,
            'allocation_id' => $allocationId,
            'position_id'   => !empty($input['position_id']) ? (int) $input['position_id'] : null,
            'area_sqm'      => (float) ($input['area_sqm'] ?? 0),
            'pallets_qty'   => (float) ($input['pallets_qty'] ?? 0),
            'volume_cbm'    => (float) ($input['volume_cbm'] ?? 0),
            'weight_kg'     => (float) ($input['weight_kg'] ?? 0),
            'reserved_from' => $from,
            'reserved_to'   => $to,
            'reference_no'  => trim((string) ($input['reference_no'] ?? '')),
            'status'        => WimsStatus::ACTIVE,
            'created_by'    => $ctx->userId ?: null,
            'created_at'    => $now,
            'updated_at'    => $now,
        ];

        $this->db->transBegin();
        $this->db->table('wims_space_reservations')->insert($row);
        $id = (int) $this->db->insertID();
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_CREATE, 'space_reservation', (string) $id, null, $row, $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
        return $id;
    }

    /**
     * Seven measures per client in a warehouse (in sq m):
     * 1. total
     * 2. usable
     * 3. allocated
     * 4. reserved
     * 5. occupied
     * 6. available_within_allocation
     * 7. unallocated
     */
    public function calculateSevenMeasures(TenantContext $ctx, int $clientId, int $warehouseId, ?float $occupiedOverrideSqm = null): array
    {
        $this->scope->assertClientAllowed($ctx, $clientId);

        $meas = $this->db->table('wims_warehouse_measurements')
            ->where('company_id', $ctx->companyId)
            ->where('warehouse_id', $warehouseId)
            ->get()
            ->getRowArray();

        $totalArea  = 0.0;
        $usableArea = 0.0;
        if ($meas) {
            $unit       = (string) ($meas['area_unit'] ?: 'sq m');
            $totalArea  = (float) UnitConverter::toBase((string) $meas['total_floor_area'], $unit);
            $usableArea = (float) UnitConverter::toBase((string) $meas['usable_storage_area'], $unit);
        }

        $clientAlloc = (float) ($this->db->table('wims_space_allocations')
            ->selectSum('area_sqm')
            ->where('company_id', $ctx->companyId)
            ->where('client_id', $clientId)
            ->where('warehouse_id', $warehouseId)
            ->where('status', WimsStatus::ACTIVE)
            ->get()->getRowArray()['area_sqm'] ?? 0);

        $allAlloc = (float) ($this->db->table('wims_space_allocations')
            ->selectSum('area_sqm')
            ->where('company_id', $ctx->companyId)
            ->where('warehouse_id', $warehouseId)
            ->where('status', WimsStatus::ACTIVE)
            ->get()->getRowArray()['area_sqm'] ?? 0);

        $reserved = (float) ($this->db->table('wims_space_reservations')
            ->selectSum('area_sqm')
            ->where('company_id', $ctx->companyId)
            ->where('client_id', $clientId)
            ->where('warehouse_id', $warehouseId)
            ->where('status', WimsStatus::ACTIVE)
            ->get()->getRowArray()['area_sqm'] ?? 0);

        $occupied = $occupiedOverrideSqm ?? $this->computeClientOccupiedSqm($ctx->companyId, $clientId, $warehouseId);

        $availableWithin = max(0.0, round($clientAlloc - $occupied - $reserved, 4));
        $unallocated     = max(0.0, round($usableArea - $allAlloc, 4));

        return [
            'total'                       => round($totalArea, 4),
            'usable'                      => round($usableArea, 4),
            'allocated'                   => round($clientAlloc, 4),
            'reserved'                    => round($reserved, 4),
            'occupied'                    => round($occupied, 4),
            'available_within_allocation' => $availableWithin,
            'unallocated'                 => $unallocated,
        ];
    }

    public function requestOverride(array $input, TenantContext $ctx): int
    {
        $reqClientId   = (int) ($input['requesting_client_id'] ?? 0);
        $ownerClientId = (int) ($input['owner_client_id'] ?? 0);
        $warehouseId   = (int) ($input['warehouse_id'] ?? 0);
        $allocationId  = (int) ($input['allocation_id'] ?? 0);
        $reason        = trim((string) ($input['reason'] ?? ''));
        $expiresAt     = (string) ($input['expires_at'] ?? gmdate('Y-m-d H:i:s', strtotime('+24 hours')));

        if ($reqClientId <= 0 || $ownerClientId <= 0 || $warehouseId <= 0 || $allocationId <= 0 || $reason === '') {
            throw new DomainException('VALIDATION_FAILED');
        }

        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'company_id'           => $ctx->companyId,
            'requesting_client_id' => $reqClientId,
            'owner_client_id'      => $ownerClientId,
            'warehouse_id'         => $warehouseId,
            'allocation_id'        => $allocationId,
            'position_id'          => !empty($input['position_id']) ? (int) $input['position_id'] : null,
            'requested_by'         => $ctx->userId,
            'reason'               => $reason,
            'status'               => 'pending',
            'expires_at'           => $expiresAt,
            'created_at'           => $now,
        ];

        $this->db->transBegin();
        $this->db->table('wims_space_override_approvals')->insert($row);
        $id = (int) $this->db->insertID();
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_CREATE, 'space_override', (string) $id, null, $row, $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
        return $id;
    }

    public function approveOverride(int $overrideId, TenantContext $ctx): void
    {
        $before = $this->db->table('wims_space_override_approvals')
            ->where('company_id', $ctx->companyId)
            ->where('id', $overrideId)
            ->get()->getRowArray();

        if (!$before) {
            throw new DomainException('NOT_FOUND');
        }

        (new PermissionService($this->db))->assertNotSelfApproval((int) $before['requested_by'], $ctx->userId);

        $after = [
            'status'      => 'approved',
            'approved_by' => $ctx->userId,
            'approved_at' => gmdate('Y-m-d H:i:s'),
        ];

        $this->db->transBegin();
        $this->db->table('wims_space_override_approvals')->where('id', $overrideId)->update($after);
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_APPROVE, 'space_override', (string) $overrideId, $before, array_merge($before, $after), $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
    }

    public function assertCanUseSpace(int $companyId, int $clientId, int $warehouseId, int $positionId): void
    {
        $pos = $this->db->table('wims_positions')->where('company_id', $companyId)->where('id', $positionId)->get()->getRowArray();
        if (!$pos) {
            throw new DomainException('NOT_FOUND');
        }

        $today = gmdate('Y-m-d');
        $alloc = $this->db->table('wims_space_allocations')
            ->where('company_id', $companyId)
            ->where('warehouse_id', $warehouseId)
            ->where('status', WimsStatus::ACTIVE)
            ->where('valid_from <=', $today)
            ->where('valid_to >=', $today)
            ->groupStart()
            ->groupStart()->where('scope_level', 'position')->where('scope_id', $positionId)->groupEnd()
            ->orGroupStart()->where('scope_level', 'rack')->where('scope_id', (int) $pos['rack_id'])->groupEnd()
            ->orGroupStart()->where('scope_level', 'zone')->where('scope_id', (int) $pos['zone_id'])->groupEnd()
            ->orGroupStart()->where('scope_level', 'warehouse')->where('scope_id', $warehouseId)->groupEnd()
            ->groupEnd()
            ->get()
            ->getRowArray();

        if (!$alloc || (int) $alloc['client_id'] === $clientId) {
            return;
        }

        $overrideCount = $this->db->table('wims_space_override_approvals')
            ->where('company_id', $companyId)
            ->where('requesting_client_id', $clientId)
            ->where('allocation_id', (int) $alloc['id'])
            ->where('status', 'approved')
            ->where('expires_at >=', gmdate('Y-m-d H:i:s'))
            ->countAllResults();

        if ($overrideCount === 0) {
            throw new DomainException('CLIENT_SPACE_RESTRICTED');
        }
    }

    public function listAllocations(TenantContext $ctx): array
    {
        $builder = $this->db->table('wims_space_allocations a')
            ->select('a.*, cl.name AS client_name, w.warehouse_name')
            ->join('wims_clients cl', 'cl.id = a.client_id', 'left')
            ->join('wims_warehouses w', 'w.id = a.warehouse_id', 'left')
            ->where('a.company_id', $ctx->companyId);

        $allowed = $this->scope->allowedClientIds($ctx);
        if ($allowed !== null) {
            $builder->whereIn('a.client_id', $allowed ?: [0]);
        }
        return $builder->orderBy('a.id', 'DESC')->get()->getResultArray();
    }

    private function computeClientOccupiedSqm(int $companyId, int $clientId, int $warehouseId): float
    {
        if (!$this->db->tableExists('wims_inventory_balances') || !$this->db->tableExists('wims_positions')) {
            return 0.0;
        }

        $client = $this->db->table('wims_clients')->select('name')->where('id', $clientId)->get()->getRowArray();
        if (!$client) {
            return 0.0;
        }

        $rows = $this->db->table('wims_inventory_balances b')
            ->select('DISTINCT(b.position_id) AS pid, p.length_cm, p.width_cm')
            ->join('wims_positions p', 'p.id = b.position_id', 'inner')
            ->where('b.warehouse_id', $warehouseId)
            ->where('b.client_name', $client['name'])
            ->where('b.qty_on_hand >', 0)
            ->get()
            ->getResultArray();

        $sqm = 0.0;
        foreach ($rows as $r) {
            $sqm += ((float) ($r['length_cm'] ?? 120) * (float) ($r['width_cm'] ?? 100)) / 10000.0;
        }
        return $sqm;
    }
}

