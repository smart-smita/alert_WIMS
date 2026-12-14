<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\Migrations\CreateWimsClientsAndSpaceTables;
use App\Database\Migrations\CreateWimsInventoryEngineTables;
use App\Database\Migrations\CreateWimsLocationHierarchyTables;
use App\Database\Migrations\CreateWimsProductAndExpiryTables;
use App\Database\Migrations\CreateWimsReceivingTables;
use App\Database\Migrations\CreateWimsTenancyAndSecurityTables;
use App\Database\Migrations\CreateWimsWarehouseMasterTables;
use App\Libraries\Wims\WimsStatus;
use App\Services\Wims\LocationHierarchyService;
use App\Services\Wims\ProductExpiryService;
use App\Services\Wims\RackGeneratorService;
use App\Services\Wims\ReceivingService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\WarehouseMasterService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use DomainException;

final class WimsReceivingTest extends CIUnitTestCase
{
    protected $DBGroup = 'tests';

    protected function setUp(): void
    {
        parent::setUp();
        $db = Database::connect('tests');
        (new CreateWimsTenancyAndSecurityTables($db))->up();
        (new CreateWimsWarehouseMasterTables($db))->up();
        (new CreateWimsLocationHierarchyTables($db))->up();
        (new CreateWimsClientsAndSpaceTables($db))->up();
        (new CreateWimsProductAndExpiryTables($db))->up();
        (new CreateWimsInventoryEngineTables($db))->up();
        (new CreateWimsReceivingTables($db))->up();
    }

    protected function tearDown(): void
    {
        $db = Database::connect('tests');
        (new CreateWimsReceivingTables($db))->down();
        (new CreateWimsInventoryEngineTables($db))->down();
        (new CreateWimsProductAndExpiryTables($db))->down();
        (new CreateWimsClientsAndSpaceTables($db))->down();
        (new CreateWimsLocationHierarchyTables($db))->down();
        (new CreateWimsWarehouseMasterTables($db))->down();
        (new CreateWimsTenancyAndSecurityTables($db))->down();
        TenantContext::reset();
        parent::tearDown();
    }

    public function testBlockedRackRefusedCapacityRefusedOverrideRecordedAndLedgerAgrees(): void
    {
        $db     = Database::connect('tests');
        $ctx    = TenantContext::set(1, 1, true, '127.0.0.1', 'req-rcv-1');
        $whId   = (new WarehouseMasterService($db))->create(['warehouse_code' => 'WHR1', 'warehouse_name' => 'Rcv Hub'], $ctx);
        $zoneId = (new LocationHierarchyService($db))->createZone(['warehouse_id' => $whId, 'zone_code' => 'Z01', 'zone_name' => 'Ambient'], $ctx);

        $r1 = (new RackGeneratorService($db))->generate(1, [
            'warehouse_id'      => $whId,
            'zone_id'           => $zoneId,
            'rack_code'         => 'RK001',
            'bays_count'        => 1,
            'levels_count'      => 1,
            'positions_per_bay' => 2,
            'pos_max_weight_kg' => 50.0,
        ], $ctx);
        $r2 = (new RackGeneratorService($db))->generate(1, [
            'warehouse_id'      => $whId,
            'zone_id'           => $zoneId,
            'rack_code'         => 'RK002',
            'bays_count'        => 1,
            'levels_count'      => 1,
            'positions_per_bay' => 1,
            'pos_max_weight_kg' => 50.0,
        ], $ctx);

        // Block rack 2
        $db->table('wims_racks')->where('id', $r2['rack_id'])->update(['inspection_status' => WimsStatus::INSPECTION_BLOCKED]);

        $posR1 = $db->table('wims_positions')->where('rack_id', $r1['rack_id'])->orderBy('id', 'ASC')->get()->getResultArray();
        $posR2 = $db->table('wims_positions')->where('rack_id', $r2['rack_id'])->get()->getRowArray();

        $prodId = (new ProductExpiryService($db))->createProduct(['sku' => 'RCV-1', 'product_name' => 'Carton 5kg', 'weight_kg' => 5.0], $ctx);

        $rcv = new ReceivingService($db);
        $grnId = $rcv->startGoodsReceipt(['warehouse_id' => $whId, 'grn_no' => 'GRN-100'], $ctx);
        $taskId = $rcv->inspectAndCreatePutaway($grnId, [
            'product_id'        => $prodId,
            'received_qty'      => 6, // 30 kg <= 50 kg
            'batch_no'          => 'B-100',
            'inspection_status' => 'passed',
        ], $ctx);

        // 1. Blocked rack refused with RACK_BLOCKED
        try {
            $rcv->confirmPutaway($taskId, $posR2['location_code'], 'idem-blk-1', $ctx, 'Try blocked');
            $this->fail('Expected RACK_BLOCKED');
        } catch (DomainException $e) {
            $this->assertSame('RACK_BLOCKED', $e->getMessage());
        }

        // 2. Override to second position on R1 records override_reason and updates ledger + balance
        $altPos = $posR1[1];
        $txnId  = $rcv->confirmPutaway($taskId, $altPos['location_code'], 'idem-ok-1', $ctx, 'Closer to packing lane');
        $this->assertGreaterThan(0, $txnId);

        $task = $db->table('wims_putaway_tasks')->where('id', $taskId)->get()->getRowArray();
        $this->assertSame('Closer to packing lane', $task['override_reason']);

        $bal = $db->table('wims_inventory_balances')->where('position_id', $altPos['id'])->get()->getRowArray();
        $txn = $db->table('wims_stock_transactions')->where('id', $txnId)->get()->getRowArray();
        $this->assertEqualsWithDelta(6.0, (float) $bal['qty_on_hand'], 0.0001);
        $this->assertEqualsWithDelta((float) $txn['qty'], (float) $bal['qty_on_hand'], 0.0001);

        // 3. Capacity refusal (15 units * 5kg = 75kg > 50kg)
        $taskOver = $rcv->inspectAndCreatePutaway($grnId, [
            'product_id'        => $prodId,
            'received_qty'      => 15,
            'batch_no'          => 'B-101',
            'inspection_status' => 'passed',
        ], $ctx);
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('CAPACITY_EXCEEDED_WEIGHT');
        $rcv->confirmPutaway($taskOver, $posR1[0]['location_code'], 'idem-over-1', $ctx);
    }
}

