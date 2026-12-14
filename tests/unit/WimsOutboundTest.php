<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\Migrations\CreateWimsClientsAndSpaceTables;
use App\Database\Migrations\CreateWimsInventoryEngineTables;
use App\Database\Migrations\CreateWimsLocationHierarchyTables;
use App\Database\Migrations\CreateWimsOutboundTables;
use App\Database\Migrations\CreateWimsProductAndExpiryTables;
use App\Database\Migrations\CreateWimsTenancyAndSecurityTables;
use App\Database\Migrations\CreateWimsWarehouseMasterTables;
use App\Services\Wims\LocationHierarchyService;
use App\Services\Wims\OutboundAllocationService;
use App\Services\Wims\OutboundService;
use App\Services\Wims\ProductExpiryService;
use App\Services\Wims\RackGeneratorService;
use App\Services\Wims\StockService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\WarehouseMasterService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use DomainException;

final class WimsOutboundTest extends CIUnitTestCase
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
        (new CreateWimsOutboundTables($db))->up();
    }

    protected function tearDown(): void
    {
        $db = Database::connect('tests');
        (new CreateWimsOutboundTables($db))->down();
        (new CreateWimsInventoryEngineTables($db))->down();
        (new CreateWimsProductAndExpiryTables($db))->down();
        (new CreateWimsClientsAndSpaceTables($db))->down();
        (new CreateWimsLocationHierarchyTables($db))->down();
        (new CreateWimsWarehouseMasterTables($db))->down();
        (new CreateWimsTenancyAndSecurityTables($db))->down();
        TenantContext::reset();
        parent::tearDown();
    }

    public function testFefoOrderTwoOrdersCannotReserveSameUnitsAndExpiredStockRejected(): void
    {
        $db       = Database::connect('tests');
        $ctx      = TenantContext::set(1, 1, true, '127.0.0.1', 'req-out-1');
        $whId     = (new WarehouseMasterService($db))->create(['warehouse_code' => 'WHO1', 'warehouse_name' => 'Out Hub'], $ctx);
        $zoneId   = (new LocationHierarchyService($db))->createZone(['warehouse_id' => $whId, 'zone_code' => 'Z01', 'zone_name' => 'Ambient'], $ctx);
        $rack     = (new RackGeneratorService($db))->generate(1, ['warehouse_id' => $whId, 'zone_id' => $zoneId, 'rack_code' => 'RK001', 'bays_count' => 1, 'levels_count' => 1, 'positions_per_bay' => 3], $ctx);
        $posRows  = $db->table('wims_positions')->where('rack_id', $rack['rack_id'])->orderBy('id', 'ASC')->get()->getResultArray();

        $peSvc  = new ProductExpiryService($db);
        $prodId = $peSvc->createProduct(['sku' => 'OUT-1', 'product_name' => 'Perishable Item'], $ctx);
        $peSvc->saveHandlingRules($prodId, ['pick_rule' => 'FEFO', 'is_perishable' => 1], $ctx);

        $bExpired = $peSvc->createBatch(['product_id' => $prodId, 'batch_no' => 'B-EXP', 'expiry_date' => gmdate('Y-m-d', strtotime('-1 day'))], $ctx);
        $bEarly   = $peSvc->createBatch(['product_id' => $prodId, 'batch_no' => 'B-EARLY', 'expiry_date' => gmdate('Y-m-d', strtotime('+10 days'))], $ctx);
        $bLate    = $peSvc->createBatch(['product_id' => $prodId, 'batch_no' => 'B-LATE', 'expiry_date' => gmdate('Y-m-d', strtotime('+60 days'))], $ctx);

        $stock = new StockService($db);
        $stock->receive(1, 1, 'idem-exp', ['position_id' => $posRows[0]['id'], 'product_id' => $prodId, 'batch_id' => $bExpired, 'qty' => 10], $ctx);
        $stock->receive(1, 1, 'idem-early', ['position_id' => $posRows[1]['id'], 'product_id' => $prodId, 'batch_id' => $bEarly, 'qty' => 10], $ctx);
        $stock->receive(1, 1, 'idem-late', ['position_id' => $posRows[2]['id'], 'product_id' => $prodId, 'batch_id' => $bLate, 'qty' => 10], $ctx);

        $outSvc   = new OutboundService($db);
        $allocSvc = new OutboundAllocationService($db);

        // Order 1 requests 10 -> must pick B-EARLY (not B-EXP, not B-LATE)
        $o1 = $outSvc->createOrder(['warehouse_id' => $whId, 'customer_name' => 'Cust 1', 'items' => [['product_id' => $prodId, 'qty' => 10]]], $ctx);
        $a1 = $allocSvc->allocateOrder($o1, 'idem-o1', $ctx);
        $pl1 = $db->table('wims_pick_lines')->where('pick_list_id', $a1['pick_list_id'])->get()->getRowArray();
        $this->assertSame($bEarly, (int) $pl1['batch_id']);

        // Order 2 requests 15 -> only 10 left in B-LATE (B-EXP is excluded, B-EARLY is reserved) -> fails!
        $o2 = $outSvc->createOrder(['warehouse_id' => $whId, 'customer_name' => 'Cust 2', 'items' => [['product_id' => $prodId, 'qty' => 15]]], $ctx);
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('INSUFFICIENT_AVAILABLE_STOCK');
        $allocSvc->allocateOrder($o2, 'idem-o2', $ctx);
    }
}
