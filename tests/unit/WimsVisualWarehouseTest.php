<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\Migrations\CreateWimsLocationHierarchyTables;
use App\Database\Migrations\CreateWimsTables;
use App\Database\Migrations\CreateWimsTenancyAndSecurityTables;
use App\Database\Migrations\CreateWimsVisualWarehouseTables;
use App\Database\Migrations\CreateWimsWarehouseMasterTables;
use App\Services\Wims\LayoutEditorService;
use App\Services\Wims\LocationHierarchyService;
use App\Services\Wims\RackGeneratorService;
use App\Services\Wims\StockLedgerService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\VisualSceneService;
use App\Services\Wims\WarehouseMasterService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use DomainException;

final class WimsVisualWarehouseTest extends CIUnitTestCase
{
    protected $DBGroup = 'tests';

    protected function setUp(): void
    {
        parent::setUp();
        $db = Database::connect('tests');
        (new CreateWimsTenancyAndSecurityTables($db))->up();
        (new CreateWimsTables($db))->up();
        (new CreateWimsWarehouseMasterTables($db))->up();
        (new CreateWimsLocationHierarchyTables($db))->up();
        (new CreateWimsVisualWarehouseTables($db))->up();
    }

    protected function tearDown(): void
    {
        $db = Database::connect('tests');
        (new CreateWimsVisualWarehouseTables($db))->down();
        (new CreateWimsLocationHierarchyTables($db))->down();
        (new CreateWimsWarehouseMasterTables($db))->down();
        (new CreateWimsTables($db))->down();
        (new CreateWimsTenancyAndSecurityTables($db))->down();
        TenantContext::reset();
        parent::tearDown();
    }

    public function testOverlapAndBoundaryChecksAndPublishNeverChangesStock(): void
    {
        $db     = Database::connect('tests');
        $ctx    = TenantContext::set(1, 1, true, '127.0.0.1', 'req-vis-1');
        $whSvc  = new WarehouseMasterService($db);
        $edSvc  = new LayoutEditorService($db);

        $whId = $whSvc->create(['warehouse_code' => 'WHV1', 'warehouse_name' => 'Visual Hub'], $ctx);
        $whSvc->saveMeasurements($whId, ['length_val' => 20, 'width_val' => 20, 'height_val' => 10, 'length_unit' => 'm'], $ctx);

        $draftId = $edSvc->createDraft(1, $whId, $ctx);
        $obj1    = $edSvc->upsertObject(1, $draftId, null, ['object_type' => 'rack', 'label' => 'R1', 'x' => 2, 'y' => 0, 'z' => 2, 'width' => 5, 'height' => 4, 'depth' => 2], $ctx);
        // Overlapping object
        $obj2 = $edSvc->upsertObject(1, $draftId, null, ['object_type' => 'rack', 'label' => 'R2', 'x' => 4, 'y' => 0, 'z' => 2, 'width' => 5, 'height' => 4, 'depth' => 2], $ctx);

        $val = $edSvc->validateDraft(1, $draftId);
        $this->assertFalse($val['valid']);
        $this->assertSame('OBJECT_OVERLAP', $val['errors'][0]['code']);

        // Move R2 out of bounds
        $edSvc->upsertObject(1, $draftId, $obj2, ['object_type' => 'rack', 'label' => 'R2', 'x' => 18, 'y' => 0, 'z' => 2, 'width' => 5, 'height' => 4, 'depth' => 2], $ctx);
        $val2 = $edSvc->validateDraft(1, $draftId);
        $this->assertFalse($val2['valid']);
        $this->assertSame('BOUNDARY_EXCEEDED', $val2['errors'][0]['code']);

        // Fix R2 and publish
        $edSvc->upsertObject(1, $draftId, $obj2, ['object_type' => 'rack', 'label' => 'R2', 'x' => 10, 'y' => 0, 'z' => 2, 'width' => 5, 'height' => 4, 'depth' => 2], $ctx);
        $pub = $edSvc->publishDraft(1, $draftId, 'Initial layout', $ctx);
        $this->assertSame(1, $pub['version_number']);
        $this->assertSame(0, $db->table('wims_stock_transactions')->countAllResults());
    }

    public function testElevationMatchesInventoryQuantityAndMovingStockedRackCreatesRelocation(): void
    {
        $db     = Database::connect('tests');
        $ctx    = TenantContext::set(1, 1, true, '127.0.0.1', 'req-vis-2');
        $whSvc  = new WarehouseMasterService($db);
        $locSvc = new LocationHierarchyService($db);
        $edSvc  = new LayoutEditorService($db);

        $whId   = $whSvc->create(['warehouse_code' => 'WHV2', 'warehouse_name' => 'Visual Hub 2'], $ctx);
        $whSvc->saveMeasurements($whId, ['length_val' => 40, 'width_val' => 40, 'height_val' => 10, 'length_unit' => 'm'], $ctx);
        $zoneId = $locSvc->createZone(['warehouse_id' => $whId, 'zone_code' => 'Z01', 'zone_name' => 'Ambient'], $ctx);
        $rack   = (new RackGeneratorService($db))->generate(1, ['warehouse_id' => $whId, 'zone_id' => $zoneId, 'rack_code' => 'RK001', 'bays_count' => 1, 'levels_count' => 1, 'positions_per_bay' => 1], $ctx);
        $pos    = $db->table('wims_positions')->where('rack_id', $rack['rack_id'])->get()->getRowArray();

        $db->table('wims_products')->insert(['sku' => 'SKU-V1', 'product_name' => 'Widget', 'status' => 1]);
        $prodId = (int) $db->insertID();

        (new StockLedgerService($db))->receive(['warehouse_id' => $whId, 'position_id' => $pos['id'], 'product_id' => $prodId, 'qty' => 25], 1, 'Tester');

        // Elevation quantity must match inventory balance (25)
        $elev = (new VisualSceneService($db))->getRackElevation(1, $rack['rack_id']);
        $this->assertEqualsWithDelta(25.0, (float) $elev['positions'][0]['qty_sum'], 0.01);

        // Publish initial layout with rack at x=2
        $d1 = $edSvc->createDraft(1, $whId, $ctx);
        $o1 = $edSvc->upsertObject(1, $d1, null, ['object_type' => 'rack', 'ref_table' => 'wims_racks', 'ref_id' => $rack['rack_id'], 'label' => 'RK001', 'x' => 2, 'y' => 0, 'z' => 2, 'width' => 4, 'height' => 4, 'depth' => 1.5], $ctx);
        $edSvc->publishDraft(1, $d1, 'v1', $ctx);

        // Draft v2 moves stocked rack -> publish must be blocked and relocation request created
        $d2 = $edSvc->createDraft(1, $whId, $ctx);
        $objInD2 = $db->table('wims_map_objects')->where('layout_version_id', $d2)->get()->getRowArray();
        $edSvc->upsertObject(1, $d2, (int) $objInD2['id'], ['object_type' => 'rack', 'ref_table' => 'wims_racks', 'ref_id' => $rack['rack_id'], 'label' => 'RK001', 'x' => 12, 'y' => 0, 'z' => 2, 'width' => 4, 'height' => 4, 'depth' => 1.5], $ctx);

        try {
            $edSvc->publishDraft(1, $d2, 'Move stocked rack', $ctx);
            $this->fail('Expected RELOCATION_REQUIRED');
        } catch (DomainException $e) {
            $this->assertStringStartsWith('RELOCATION_REQUIRED:', $e->getMessage());
        }

        $this->assertSame(1, $db->table('wims_relocation_requests')->where('warehouse_id', $whId)->countAllResults());
        $this->assertSame(1, $db->table('wims_relocation_lines')->where('rack_id', $rack['rack_id'])->countAllResults());
    }
}

