<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\Migrations\CreateWimsTables;
use App\Database\Migrations\CreateWimsTenancyAndSecurityTables;
use App\Database\Migrations\CreateWimsWarehouseMasterTables;
use App\Database\Seeds\WimsWarehouseCategorySeeder;
use App\Libraries\Wims\UnitConverter;
use App\Services\Wims\CapacityCalculator;
use App\Services\Wims\TenantContext;
use App\Services\Wims\WarehouseMasterService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use DomainException;

final class WimsWarehouseMasterTest extends CIUnitTestCase
{
    protected $DBGroup = 'tests';

    protected function setUp(): void
    {
        parent::setUp();
        $db = Database::connect('tests');
        (new CreateWimsTenancyAndSecurityTables($db))->up();
        (new CreateWimsTables($db))->up();
        (new CreateWimsWarehouseMasterTables($db))->up();
        (new WimsWarehouseCategorySeeder($db))->run();
    }

    protected function tearDown(): void
    {
        $db = Database::connect('tests');
        (new CreateWimsWarehouseMasterTables($db))->down();
        (new CreateWimsTables($db))->down();
        (new CreateWimsTenancyAndSecurityTables($db))->down();
        TenantContext::reset();
        parent::tearDown();
    }

    public function testCapacityCalculatorAndOverLimitWarning(): void
    {
        $db  = Database::connect('tests');
        $ctx = TenantContext::set(1, 1, false, '127.0.0.1', 'req-wh-1');
        $svc = new WarehouseMasterService($db);

        $whId = $svc->create(['warehouse_code' => 'WH10', 'warehouse_name' => 'Test Hub', 'ownership_type' => 'owned'], $ctx);
        $svc->saveMeasurements($whId, [
            'length_val'          => 50,
            'width_val'           => 20,
            'height_val'          => 10,
            'length_unit'         => 'm',
            'total_floor_area'    => 1000,
            'usable_storage_area' => 800,
        ], $ctx);

        // Enter approved rack limit of 4000 kg
        $svc->saveLoadLimits($whId, [
            'rack_limit_kg'      => 4000,
            'approved_by_name'   => 'Chief Structural Eng',
            'approval_reference' => 'ENG-2026-001',
        ], $ctx);

        // Insert a rack exceeding 4000 kg
        $db->table('wims_racks')->insert([
            'warehouse_id' => $whId,
            'zone_id'      => 1,
            'rack_code'    => 'RK001',
            'max_load_kg'  => 6000,
        ]);

        $calc = (new CapacityCalculator($db))->calculate(1, $whId);
        $this->assertEqualsWithDelta(1000.0, $calc['floor_area_sqm'], 0.01);
        $this->assertEqualsWithDelta(800.0, $calc['usable_storage_area_sqm'], 0.01);
        $this->assertEqualsWithDelta(200.0, $calc['non_storage_area_sqm'], 0.01);
        $this->assertEqualsWithDelta(8000.0, $calc['storage_volume_cum'], 0.01);
        $this->assertNotEmpty($calc['warnings']);
        $this->assertSame('RACK_LIMIT_EXCEEDED', $calc['warnings'][0]['code']);

        // Unit conversion sanity check
        $this->assertEqualsWithDelta(3.048, (float) UnitConverter::convert('10', 'ft', 'm'), 0.001);
    }

    public function testWarehouseWithTransactionsCannotBeDeletedOrDeactivated(): void
    {
        $db  = Database::connect('tests');
        $ctx = TenantContext::set(1, 1, false, '127.0.0.1', 'req-wh-2');
        $svc = new WarehouseMasterService($db);

        $whId = $svc->create(['warehouse_code' => 'WH11', 'warehouse_name' => 'Active Hub'], $ctx);
        $db->table('wims_stock_transactions')->insert([
            'warehouse_id' => $whId,
            'txn_type'     => 'RECEIVE',
            'product_id'   => 1,
            'qty'          => 10,
            'created_at'   => gmdate('Y-m-d H:i:s'),
        ]);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('WAREHOUSE_HAS_TRANSACTIONS');
        $svc->deleteOrDeactivate($whId, $ctx);
    }
}

