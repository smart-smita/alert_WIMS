<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\Migrations\CreateWimsLocationHierarchyTables;
use App\Database\Migrations\CreateWimsTenancyAndSecurityTables;
use App\Database\Migrations\CreateWimsWarehouseMasterTables;
use App\Database\Seeds\WimsRackTypeSeeder;
use App\Libraries\Wims\WimsStatus;
use App\Services\Wims\LocationHierarchyService;
use App\Services\Wims\RackGeneratorService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\WarehouseMasterService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use DomainException;

final class WimsLocationHierarchyTest extends CIUnitTestCase
{
    protected $DBGroup = 'tests';

    protected function setUp(): void
    {
        parent::setUp();
        $db = Database::connect('tests');
        (new CreateWimsTenancyAndSecurityTables($db))->up();
        (new CreateWimsWarehouseMasterTables($db))->up();
        (new CreateWimsLocationHierarchyTables($db))->up();
        (new WimsRackTypeSeeder($db))->run();
    }

    protected function tearDown(): void
    {
        $db = Database::connect('tests');
        (new CreateWimsLocationHierarchyTables($db))->down();
        (new CreateWimsWarehouseMasterTables($db))->down();
        (new CreateWimsTenancyAndSecurityTables($db))->down();
        TenantContext::reset();
        parent::tearDown();
    }

    public function testBulkGeneratorCreates1000PositionsAtomicallyAndRejectsDuplicates(): void
    {
        $db     = Database::connect('tests');
        $ctx    = TenantContext::set(1, 1, false, '127.0.0.1', 'req-loc-1');
        $whId   = (new WarehouseMasterService($db))->create(['warehouse_code' => 'WH01', 'warehouse_name' => 'Hub 1'], $ctx);
        $locSvc = new LocationHierarchyService($db);
        $zoneId = $locSvc->createZone(['warehouse_id' => $whId, 'zone_code' => 'Z01', 'zone_name' => 'Ambient'], $ctx);

        $gen = new RackGeneratorService($db);
        $res = $gen->generate(1, [
            'warehouse_id'      => $whId,
            'zone_id'           => $zoneId,
            'aisle_code'        => 'A01',
            'rack_row'          => 'RR01',
            'rack_code'         => 'RK001',
            'bays_count'        => 10,
            'levels_count'      => 10,
            'positions_per_bay' => 10,
        ], $ctx);

        $this->assertSame(1000, $res['positions_created']);
        $this->assertSame(1000, $db->table('wims_positions')->where('rack_id', $res['rack_id'])->countAllResults());

        // Duplicate rack/location codes must be rejected
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('DUPLICATE_LOCATION_CODE');
        $gen->generate(1, [
            'warehouse_id'      => $whId,
            'zone_id'           => $zoneId,
            'aisle_code'        => 'A01',
            'rack_row'          => 'RR01',
            'rack_code'         => 'RK001',
            'bays_count'        => 1,
            'levels_count'      => 1,
            'positions_per_bay' => 1,
        ], $ctx);
    }

    public function testBlockedRackRejectsPutaway(): void
    {
        $db     = Database::connect('tests');
        $ctx    = TenantContext::set(1, 1, false, '127.0.0.1', 'req-loc-2');
        $whId   = (new WarehouseMasterService($db))->create(['warehouse_code' => 'WH02', 'warehouse_name' => 'Hub 2'], $ctx);
        $locSvc = new LocationHierarchyService($db);
        $zoneId = $locSvc->createZone(['warehouse_id' => $whId, 'zone_code' => 'Z01', 'zone_name' => 'Ambient'], $ctx);

        $res = (new RackGeneratorService($db))->generate(1, [
            'warehouse_id'      => $whId,
            'zone_id'           => $zoneId,
            'rack_code'         => 'RK002',
            'bays_count'        => 1,
            'levels_count'      => 1,
            'positions_per_bay' => 1,
        ], $ctx);

        $pos = $db->table('wims_positions')->where('rack_id', $res['rack_id'])->get()->getRowArray();
        $db->table('wims_racks')->where('id', $res['rack_id'])->update(['inspection_status' => WimsStatus::INSPECTION_BLOCKED]);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('RACK_BLOCKED');
        $locSvc->assertPutawayAllowed(1, (int) $pos['id']);
    }
}

