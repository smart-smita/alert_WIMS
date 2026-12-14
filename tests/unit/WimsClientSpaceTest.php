<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\Migrations\CreateWimsClientsAndSpaceTables;
use App\Database\Migrations\CreateWimsLocationHierarchyTables;
use App\Database\Migrations\CreateWimsTenancyAndSecurityTables;
use App\Database\Migrations\CreateWimsWarehouseMasterTables;
use App\Database\Seeds\WimsSecuritySeeder;
use App\Services\Wims\AllocationService;
use App\Services\Wims\ClientService;
use App\Services\Wims\LocationHierarchyService;
use App\Services\Wims\RackGeneratorService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\UserService;
use App\Services\Wims\WarehouseMasterService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use DomainException;

final class WimsClientSpaceTest extends CIUnitTestCase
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
        (new WimsSecuritySeeder($db))->run();
    }

    protected function tearDown(): void
    {
        $db = Database::connect('tests');
        (new CreateWimsClientsAndSpaceTables($db))->down();
        (new CreateWimsLocationHierarchyTables($db))->down();
        (new CreateWimsWarehouseMasterTables($db))->down();
        (new CreateWimsTenancyAndSecurityTables($db))->down();
        TenantContext::reset();
        parent::tearDown();
    }

    public function testSevenMeasuresReconcileAndOverlappingAllocationRejected(): void
    {
        $db       = Database::connect('tests');
        $ctx      = TenantContext::set(1, 1, true, '127.0.0.1', 'req-cs-1');
        $whSvc    = new WarehouseMasterService($db);
        $clSvc    = new ClientService($db);
        $allocSvc = new AllocationService($db);
        $locSvc   = new LocationHierarchyService($db);

        $whId = $whSvc->create(['warehouse_code' => 'WHC1', 'warehouse_name' => 'Client Hub'], $ctx);
        $whSvc->saveMeasurements($whId, [
            'length_val'          => 100,
            'width_val'           => 100,
            'height_val'          => 10,
            'length_unit'         => 'm',
            'total_floor_area'    => 10000,
            'usable_storage_area' => 8000,
        ], $ctx);
        $zoneId = $locSvc->createZone(['warehouse_id' => $whId, 'zone_code' => 'Z01', 'zone_name' => 'Zone 1'], $ctx);

        $clientA = $clSvc->create(['code' => 'CLA', 'name' => 'Client A'], $ctx);
        $clientB = $clSvc->create(['code' => 'CLB', 'name' => 'Client B'], $ctx);

        $allocA = $allocSvc->createAllocation([
            'client_id'    => $clientA,
            'warehouse_id' => $whId,
            'scope_level'  => 'zone',
            'scope_id'     => $zoneId,
            'area_sqm'     => 5000,
            'valid_from'   => '2026-01-01',
            'valid_to'     => '2026-12-31',
        ], $ctx);

        $allocSvc->createReservation([
            'client_id'     => $clientA,
            'warehouse_id'  => $whId,
            'allocation_id' => $allocA,
            'area_sqm'      => 500,
            'reserved_from' => '2026-06-01',
            'reserved_to'   => '2026-06-30',
        ], $ctx);

        // Example reconciliation: 5,000 allocated, 3,500 occupied, 500 reserved => 1,000 available
        $m = $allocSvc->calculateSevenMeasures($ctx, $clientA, $whId, 3500.0);
        $this->assertEqualsWithDelta(10000.0, $m['total'], 0.01);
        $this->assertEqualsWithDelta(8000.0, $m['usable'], 0.01);
        $this->assertEqualsWithDelta(5000.0, $m['allocated'], 0.01);
        $this->assertEqualsWithDelta(3500.0, $m['occupied'], 0.01);
        $this->assertEqualsWithDelta(500.0, $m['reserved'], 0.01);
        $this->assertEqualsWithDelta(1000.0, $m['available_within_allocation'], 0.01);
        $this->assertEqualsWithDelta(3000.0, $m['unallocated'], 0.01);

        // Overlapping allocation to Client B on the same zone must fail
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('OVERLAPPING_ALLOCATION');
        $allocSvc->createAllocation([
            'client_id'    => $clientB,
            'warehouse_id' => $whId,
            'scope_level'  => 'zone',
            'scope_id'     => $zoneId,
            'area_sqm'     => 1000,
            'valid_from'   => '2026-06-01',
            'valid_to'     => '2026-08-01',
        ], $ctx);
    }

    public function testClientACannotSeeOrUseClientBSpaceWithoutApprovedOverride(): void
    {
        $db       = Database::connect('tests');
        $superCtx = TenantContext::set(1, 1, true, '127.0.0.1', 'req-cs-2');
        $clSvc    = new ClientService($db);
        $allocSvc = new AllocationService($db);
        $locSvc   = new LocationHierarchyService($db);

        $whId   = (new WarehouseMasterService($db))->create(['warehouse_code' => 'WHC2', 'warehouse_name' => 'Hub 2'], $superCtx);
        $zoneId = $locSvc->createZone(['warehouse_id' => $whId, 'zone_code' => 'Z01', 'zone_name' => 'Zone B'], $superCtx);
        $rack   = (new RackGeneratorService($db))->generate(1, ['warehouse_id' => $whId, 'zone_id' => $zoneId, 'rack_code' => 'RK001', 'bays_count' => 1, 'levels_count' => 1, 'positions_per_bay' => 1], $superCtx);
        $pos    = $db->table('wims_positions')->where('rack_id', $rack['rack_id'])->get()->getRowArray();

        $clientA = $clSvc->create(['code' => 'CA', 'name' => 'Client A'], $superCtx);
        $clientB = $clSvc->create(['code' => 'CB', 'name' => 'Client B'], $superCtx);

        // Allocate zone exclusively to Client B
        $allocB = $allocSvc->createAllocation([
            'client_id'    => $clientB,
            'warehouse_id' => $whId,
            'scope_level'  => 'zone',
            'scope_id'     => $zoneId,
            'area_sqm'     => 500,
            'valid_from'   => gmdate('Y-m-d', strtotime('-1 day')),
            'valid_to'     => gmdate('Y-m-d', strtotime('+30 days')),
        ], $superCtx);

        // Scoped user for Client A cannot see Client B
        $opRole = $db->table('wims_roles')->where('code', 'operator')->get()->getRowArray();
        $userA  = (new UserService($db))->create([
            'username'  => 'client_a_user',
            'email'     => 'ca@example.com',
            'full_name' => 'Client A User',
            'password'  => 'Secret123!',
            'role_id'   => (int) $opRole['id'],
            'client_id' => $clientA,
        ], $superCtx);

        $ctxA    = TenantContext::set(1, $userA, false, '127.0.0.1', 'req-cs-3');
        $visible = $clSvc->listForUser($ctxA);
        $this->assertCount(1, $visible);
        $this->assertSame($clientA, (int) $visible[0]['id']);

        // Client A cannot use Client B's space without override
        try {
            $allocSvc->assertCanUseSpace(1, $clientA, $whId, (int) $pos['id']);
            $this->fail('Expected CLIENT_SPACE_RESTRICTED');
        } catch (DomainException $e) {
            $this->assertSame('CLIENT_SPACE_RESTRICTED', $e->getMessage());
        }

        // Request override by User A; User A cannot self-approve, User 2 approves
        $ovId = $allocSvc->requestOverride([
            'requesting_client_id' => $clientA,
            'owner_client_id'      => $clientB,
            'warehouse_id'         => $whId,
            'allocation_id'        => $allocB,
            'reason'               => 'Overflow staging',
            'expires_at'           => gmdate('Y-m-d H:i:s', strtotime('+1 day')),
        ], $ctxA);

        $allocSvc->approveOverride($ovId, TenantContext::set(1, 99, false, '127.0.0.1', 'req-cs-4'));
        $allocSvc->assertCanUseSpace(1, $clientA, $whId, (int) $pos['id']);
        $this->assertTrue(true);
    }
}

