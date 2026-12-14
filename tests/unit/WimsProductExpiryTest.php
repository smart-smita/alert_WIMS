<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\Migrations\CreateWimsProductAndExpiryTables;
use App\Database\Migrations\CreateWimsTenancyAndSecurityTables;
use App\Services\Wims\ExpiryColourService;
use App\Services\Wims\ProductExpiryService;
use App\Services\Wims\TenantContext;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use DomainException;

final class WimsProductExpiryTest extends CIUnitTestCase
{
    protected $DBGroup = 'tests';

    protected function setUp(): void
    {
        parent::setUp();
        $db = Database::connect('tests');
        (new CreateWimsTenancyAndSecurityTables($db))->up();
        (new CreateWimsProductAndExpiryTables($db))->up();
    }

    protected function tearDown(): void
    {
        $db = Database::connect('tests');
        (new CreateWimsProductAndExpiryTables($db))->down();
        (new CreateWimsTenancyAndSecurityTables($db))->down();
        TenantContext::reset();
        parent::tearDown();
    }

    public function testColourBoundariesAndScopeThresholds(): void
    {
        $db        = Database::connect('tests');
        $ctx       = TenantContext::set(1, 1, true, '127.0.0.1', 'req-pe-1');
        $svc       = new ProductExpiryService($db);
        $colourSvc = new ExpiryColourService($db);

        $prodId = $svc->createProduct(['sku' => 'PHARMA-1', 'product_name' => 'Vaccine'], $ctx);

        // Default company thresholds (30/15/7)
        $def = $colourSvc->resolveThresholds(1, $prodId);
        $this->assertSame('default', $def['source']);

        $this->assertSame('green', $colourSvc->evaluate('2026-02-15', $def, '2026-01-01')['colour']);  // 45 days
        $this->assertSame('yellow', $colourSvc->evaluate('2026-01-31', $def, '2026-01-01')['colour']); // 30 days
        $this->assertSame('orange', $colourSvc->evaluate('2026-01-16', $def, '2026-01-01')['colour']); // 15 days
        $this->assertSame('red', $colourSvc->evaluate('2026-01-08', $def, '2026-01-01')['colour']);    // 7 days
        $this->assertTrue($colourSvc->evaluate('2025-12-31', $def, '2026-01-01')['is_expired']);

        // Product-level threshold overrides company default
        $svc->saveThreshold(['scope_type' => 'product', 'scope_id' => $prodId, 'yellow_days' => 60, 'orange_days' => 30, 'red_days' => 14], $ctx);
        $prodThresh = $colourSvc->resolveThresholds(1, $prodId);
        $this->assertSame('product', $prodThresh['source']);
        $this->assertSame('yellow', $colourSvc->evaluate('2026-02-15', $prodThresh, '2026-01-01')['colour']); // 45 days is now yellow
    }

    public function testExpiredStockCannotBeReservedWithoutException(): void
    {
        $db  = Database::connect('tests');
        $ctx = TenantContext::set(1, 1, true, '127.0.0.1', 'req-pe-2');
        $svc = new ProductExpiryService($db);

        $prodId  = $svc->createProduct(['sku' => 'FOOD-1', 'product_name' => 'Dairy'], $ctx);
        $batchId = $svc->createBatch([
            'product_id'  => $prodId,
            'batch_no'    => 'B-EXP-1',
            'expiry_date' => gmdate('Y-m-d', strtotime('-2 days')),
        ], $ctx);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('EXPIRED_OR_QUARANTINED_STOCK');
        $svc->assertBatchReservable(1, $batchId);
    }
}

