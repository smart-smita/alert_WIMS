<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\Migrations\CreateWimsClientsAndSpaceTables;
use App\Database\Migrations\CreateWimsInventoryEngineTables;
use App\Database\Migrations\CreateWimsLocationHierarchyTables;
use App\Database\Migrations\CreateWimsProductAndExpiryTables;
use App\Database\Migrations\CreateWimsTenancyAndSecurityTables;
use App\Database\Migrations\CreateWimsWarehouseMasterTables;
use App\Services\Wims\AdjustmentCountService;
use App\Services\Wims\LocationHierarchyService;
use App\Services\Wims\ProductExpiryService;
use App\Services\Wims\RackGeneratorService;
use App\Services\Wims\StockService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\WarehouseMasterService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use DomainException;

final class WimsInventoryEngineTest extends CIUnitTestCase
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
    }

    protected function tearDown(): void
    {
        $db = Database::connect('tests');
        (new CreateWimsInventoryEngineTables($db))->down();
        (new CreateWimsProductAndExpiryTables($db))->down();
        (new CreateWimsClientsAndSpaceTables($db))->down();
        (new CreateWimsLocationHierarchyTables($db))->down();
        (new CreateWimsWarehouseMasterTables($db))->down();
        (new CreateWimsTenancyAndSecurityTables($db))->down();
        TenantContext::reset();
        parent::tearDown();
    }

    private function seedBasicSetup(): array
    {
        $db     = Database::connect('tests');
        $ctx    = TenantContext::set(1, 1, true, '127.0.0.1', 'req-inv-setup');
        $whId   = (new WarehouseMasterService($db))->create(['warehouse_code' => 'WHI1', 'warehouse_name' => 'Inv Hub'], $ctx);
        $zoneId = (new LocationHierarchyService($db))->createZone(['warehouse_id' => $whId, 'zone_code' => 'Z01', 'zone_name' => 'Ambient'], $ctx);
        $rack   = (new RackGeneratorService($db))->generate(1, [
            'warehouse_id'      => $whId,
            'zone_id'           => $zoneId,
            'rack_code'         => 'RK001',
            'bays_count'        => 1,
            'levels_count'      => 1,
            'positions_per_bay' => 2,
            'pos_max_weight_kg' => 100.0,
        ], $ctx);
        $positions = $db->table('wims_positions')->where('rack_id', $rack['rack_id'])->orderBy('id', 'ASC')->get()->getResultArray();
        $prodId    = (new ProductExpiryService($db))->createProduct(['sku' => 'INV-SKU-1', 'product_name' => 'Box 2kg', 'weight_kg' => 2.0], $ctx);

        return [$db, $ctx, $whId, (int) $positions[0]['id'], (int) $positions[1]['id'], $prodId];
    }

    public function test100IssuesNeverGoNegativeAndIdempotencyKeyDeduplicates(): void
    {
        [$db, $ctx, $whId, $pos1, $pos2, $prodId] = $this->seedBasicSetup();
        $stock = new StockService($db);

        // Receive 25 units; repeated idempotency key returns same txn_id and writes once
        $t1 = $stock->receive(1, 1, 'idem-rcv-1', ['position_id' => $pos1, 'product_id' => $prodId, 'qty' => 25], $ctx);
        $t2 = $stock->receive(1, 1, 'idem-rcv-1', ['position_id' => $pos1, 'product_id' => $prodId, 'qty' => 25], $ctx);
        $this->assertSame($t1, $t2);
        $this->assertSame(1, $db->table('wims_stock_transactions')->where('idempotency_key', 'idem-rcv-1')->countAllResults());

        // 100 issue attempts of 1 unit each -> 25 succeed, 75 fail, balance = 0
        $ok = 0;
        $fail = 0;
        for ($i = 1; $i <= 100; $i++) {
            try {
                $stock->issue(1, 1, 'idem-iss-' . $i, ['position_id' => $pos1, 'product_id' => $prodId, 'qty' => 1], $ctx);
                $ok++;
            } catch (DomainException $e) {
                $fail++;
            }
        }
        $this->assertSame(25, $ok);
        $this->assertSame(75, $fail);

        $bal = $db->table('wims_inventory_balances')->where('position_id', $pos1)->get()->getRowArray();
        $this->assertEqualsWithDelta(0.0, (float) $bal['qty_on_hand'], 0.0001);
    }

    public function testPutawayNeverExceedsCapacityAndReversalRestoresQuantities(): void
    {
        [$db, $ctx, $whId, $pos1, $pos2, $prodId] = $this->seedBasicSetup();
        $stock = new StockService($db);

        // Max weight is 100kg, product is 2kg/unit -> 60 units = 120kg must fail
        try {
            $stock->receive(1, 1, 'idem-cap-fail', ['position_id' => $pos1, 'product_id' => $prodId, 'qty' => 60], $ctx);
            $this->fail('Expected CAPACITY_EXCEEDED_WEIGHT');
        } catch (DomainException $e) {
            $this->assertSame('CAPACITY_EXCEEDED_WEIGHT', $e->getMessage());
        }

        // Receive 30 units (60kg), then transfer 10 to pos2, then reverse the transfer
        $stock->receive(1, 1, 'idem-rcv-30', ['position_id' => $pos1, 'product_id' => $prodId, 'qty' => 30], $ctx);
        $trfTxnId = $stock->transfer(1, 1, 'idem-trf-10', ['from_position_id' => $pos1, 'to_position_id' => $pos2, 'product_id' => $prodId, 'qty' => 10], $ctx);

        $stock->reverse(1, 1, 'idem-rev-trf', $trfTxnId, 'Wrong destination', $ctx);

        $b1 = $db->table('wims_inventory_balances')->where('position_id', $pos1)->get()->getRowArray();
        $b2 = $db->table('wims_inventory_balances')->where('position_id', $pos2)->get()->getRowArray();
        $this->assertEqualsWithDelta(30.0, (float) $b1['qty_on_hand'], 0.0001);
        $this->assertEqualsWithDelta(0.0, (float) $b2['qty_on_hand'], 0.0001);
    }

    public function testAdjustmentBlocksSelfApproval(): void
    {
        [$db, $ctx, $whId, $pos1, $pos2, $prodId] = $this->seedBasicSetup();
        $adjSvc = new AdjustmentCountService($db);

        $reqId = $adjSvc->requestAdjustment([
            'warehouse_id' => $whId,
            'position_id'  => $pos1,
            'product_id'   => $prodId,
            'qty_delta'    => 5,
            'reason_notes' => 'Found extra carton',
        ], $ctx);

        try {
            $adjSvc->approveAdjustment($reqId, 'idem-adj-self', $ctx);
            $this->fail('Expected SELF_APPROVAL_BLOCKED');
        } catch (DomainException $e) {
            $this->assertSame('SELF_APPROVAL_BLOCKED', $e->getMessage());
        }

        // Different approver succeeds
        $txnId = $adjSvc->approveAdjustment($reqId, 'idem-adj-ok', TenantContext::set(1, 99, false, '127.0.0.1', 'req-app'));
        $this->assertGreaterThan(0, $txnId);
    }
}

