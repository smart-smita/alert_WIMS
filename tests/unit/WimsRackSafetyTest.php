<?php

declare(strict_types=1);

use App\Libraries\Wims\WimsStatus;
use App\Services\Wims\RackSafetyService;
use App\Services\Wims\TenantContext;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class WimsRackSafetyTest extends CIUnitTestCase
{
    public function testCriticalFindingBlocksRepairDoesNotUnblockAndDuplicateSyncIgnored(): void
    {
        try {
            $db = Database::connect();
            $db->initialize();
        } catch (\Throwable $e) {
            $this->markTestSkipped('Database unavailable in test environment: ' . $e->getMessage());
        }

        if (!$db->tableExists('wims_rack_status_history')) {
            $this->markTestSkipped('Rack safety tables not migrated.');
        }

        $rack = $db->table('wims_racks')->where('company_id', 1)->get()->getRowArray();
        if (!$rack) {
            $this->markTestSkipped('No rack fixture available.');
        }

        $service  = new RackSafetyService($db);
        $ctx      = new TenantContext(1, 1, 'warehouse_manager', '127.0.0.1', 'test-safety');
        $clientId = 'offline-sub-' . bin2hex(random_bytes(4));

        // 1. Critical finding automatically blocks rack and creates corrective action
        $first = $service->submitInspection([
            'warehouse_id'         => (int) $rack['warehouse_id'],
            'rack_id'              => (int) $rack['id'],
            'severity'             => 'Critical',
            'finding_title'        => 'Bent upright column',
            'client_submission_id' => $clientId,
        ], $ctx);
        $this->assertFalse($first['duplicate']);

        $blockedRack = $db->table('wims_racks')->where('id', (int) $rack['id'])->get()->getRowArray();
        $this->assertSame(WimsStatus::INSPECTION_BLOCKED, $blockedRack['inspection_status']);

        // 2. Duplicate offline sync submission with same client_submission_id is ignored
        $dup = $service->submitInspection([
            'warehouse_id'         => (int) $rack['warehouse_id'],
            'rack_id'              => (int) $rack['id'],
            'severity'             => 'Critical',
            'finding_title'        => 'Bent upright column',
            'client_submission_id' => $clientId,
        ], $ctx);
        $this->assertTrue($dup['duplicate']);

        // 3. Completing maintenance repair does NOT unblock the rack
        $woId = $service->assignMaintenance([
            'warehouse_id' => (int) $rack['warehouse_id'],
            'rack_id'      => (int) $rack['id'],
            'description'  => 'Replace upright column',
            'repair_cost'  => 450.00,
        ], $ctx);
        $service->completeMaintenance($woId, ['repair_cost' => 450.00], $ctx);

        $stillBlocked = $db->table('wims_racks')->where('id', (int) $rack['id'])->get()->getRowArray();
        $this->assertSame(WimsStatus::INSPECTION_BLOCKED, $stillBlocked['inspection_status']);

        // 4. Authorised clearSafetyBlock unblocks and writes wims_rack_status_history
        $service->clearSafetyBlock((int) $rack['id'], null, 'Verified upright replacement', $ctx);
        $clearedRack = $db->table('wims_racks')->where('id', (int) $rack['id'])->get()->getRowArray();
        $this->assertSame(WimsStatus::INSPECTION_VALID, $clearedRack['inspection_status']);
    }
}
