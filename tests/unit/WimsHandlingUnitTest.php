<?php

declare(strict_types=1);

use App\Libraries\Wims\WimsStatus;
use App\Services\Wims\HandlingUnitService;
use App\Services\Wims\SsccService;
use App\Services\Wims\TenantContext;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class WimsHandlingUnitTest extends CIUnitTestCase
{
    public function testSsccCheckDigitGenerationAndValidation(): void
    {
        $ssccService = new SsccService();

        $sscc = $ssccService->generateSscc('1234567', 42, 0);
        $this->assertSame(18, strlen($sscc));
        $this->assertTrue($ssccService->isValidSscc($sscc));

        // Corrupt last digit -> must fail validation
        $badDigit = ((int) $sscc[17] + 1) % 10;
        $corrupt  = substr($sscc, 0, 17) . (string) $badDigit;
        $this->assertFalse($ssccService->isValidSscc($corrupt));
    }

    public function testIllegalStatusTransitionDeliveredToStoredIsRejected(): void
    {
        $this->assertFalse(HandlingUnitService::canTransition(WimsStatus::HU_DELIVERED, WimsStatus::HU_STORED));
        $this->assertTrue(HandlingUnitService::canTransition(WimsStatus::HU_DELIVERED, WimsStatus::HU_RETURNED));
        $this->assertTrue(HandlingUnitService::canTransition(WimsStatus::HU_CREATED, WimsStatus::HU_RECEIVED));
        $this->assertTrue(HandlingUnitService::canTransition(WimsStatus::HU_STORED, WimsStatus::HU_AT_STAGING));
    }

    public function testScanCreatesMovementAndChildIdentityPreservedOnParentMove(): void
    {
        try {
            $db = Database::connect();
            $db->initialize();
        } catch (\Throwable $e) {
            $this->markTestSkipped('Database unavailable in test environment: ' . $e->getMessage());
        }

        if (!$db->tableExists('wims_handling_units')) {
            $this->markTestSkipped('wims_handling_units table not migrated.');
        }

        $service = new HandlingUnitService($db);
        $ctx     = new TenantContext(1, 1, 'company_admin', '127.0.0.1', 'test-hu-req');

        $huType = $db->table('wims_hu_types')->where('code', 'pallet')->get()->getRowArray();
        $carton = $db->table('wims_hu_types')->where('code', 'carton')->get()->getRowArray();
        if (!$huType || !$carton) {
            $this->markTestSkipped('HU types not seeded.');
        }

        $parent = $service->createHandlingUnit([
            'warehouse_id' => 1,
            'hu_type_id'   => (int) $huType['id'],
            'hu_no'        => 'TEST-PALLET-' . bin2hex(random_bytes(3)),
        ], $ctx);

        $child = $service->createHandlingUnit([
            'warehouse_id' => 1,
            'hu_type_id'   => (int) $carton['id'],
            'hu_no'        => 'TEST-CARTON-' . bin2hex(random_bytes(3)),
        ], $ctx);

        $itemRef = 'CHILD-ITEM-' . bin2hex(random_bytes(3));
        $service->addContentItem((int) $child['id'], ['item_ref' => $itemRef, 'qty' => 5], $ctx);

        $service->packChildIntoParent((int) $child['id'], (int) $parent['id'], $ctx);
        $scanRes = $service->scanByCode($parent['hu_no'], 2, WimsStatus::HU_STORED, 'Putaway scan', $ctx);

        $this->assertGreaterThanOrEqual(1, $scanRes['moved_children']);

        $childMovements = $db->table('wims_hu_movements')
            ->where('handling_unit_id', (int) $child['id'])
            ->where('event_type', 'parent_move')
            ->countAllResults();
        $this->assertGreaterThanOrEqual(1, $childMovements);

        $childTimeline = $service->getHistoryTimeline((int) $child['id'], 1);
        $this->assertSame($itemRef, $childTimeline['contents'][0]['item_ref']);
    }
}
