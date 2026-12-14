<?php

declare(strict_types=1);

use App\Services\Wims\PeopleService;
use App\Services\Wims\TenantContext;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class WimsOperationsSupportTest extends CIUnitTestCase
{
    public function testLateAndOvertimeCalculation(): void
    {
        $db      = Database::connect();
        $service = new PeopleService($db);

        // Shift 09:00-17:00, 10m grace, 8.0h standard. Check-in 09:25 (25m late), check-out 19:00, 30m break.
        // Active = 575 - 30 = 545 mins -> Overtime = 545 - 480 = 65 mins.
        $metrics = $service->calculateShiftMetrics(
            '09:00:00',
            '17:00:00',
            10,
            8.0,
            '2026-12-14 09:25:00',
            '2026-12-14 19:00:00',
            30
        );

        $this->assertSame(1, $metrics['is_late']);
        $this->assertSame(25, $metrics['late_minutes']);
        $this->assertSame(545, $metrics['active_minutes']);
        $this->assertSame(65, $metrics['overtime_minutes']);
        $this->assertSame(0, $metrics['is_early_leave']);
    }

    public function testCorrectionRequiresSupervisorApprovalAndScopeLimitsStaff(): void
    {
        try {
            $db = Database::connect();
            $db->initialize();
        } catch (\Throwable $e) {
            $this->markTestSkipped('Database unavailable in test environment: ' . $e->getMessage());
        }

        if (!$db->tableExists('wims_attendance_corrections')) {
            $this->markTestSkipped('Operations support tables not migrated.');
        }

        $service  = new PeopleService($db);
        $requester = new TenantContext(1, 101, 'operator', '127.0.0.1', 'req-1');
        $supervisor = new TenantContext(1, 102, 'supervisor', '127.0.0.1', 'req-2');

        $empId = $service->createEmployee([
            'warehouse_id'  => 1,
            'employee_code' => 'EMP-' . bin2hex(random_bytes(3)),
            'full_name'     => 'Test Operator',
            'collar_type'   => 'blue_collar',
            'designation'   => 'Picker',
        ], $supervisor);

        $log = $service->checkIn($empId, '2026-12-14 09:00:00', null, null, $requester);
        $corrId = $service->requestCorrection((int) $log['id'], '2026-12-14 08:55:00', null, 'Badge delay', $requester);

        // Self-approval must throw
        $selfBlocked = false;
        try {
            $service->approveCorrection($corrId, true, $requester);
        } catch (\DomainException $e) {
            $selfBlocked = true;
        }
        $this->assertTrue($selfBlocked);

        // Supervisor approval succeeds
        $service->approveCorrection($corrId, true, $supervisor);

        // Scope limit: warehouse 999999 sees 0 staff from warehouse 1
        $scoped = $service->listEmployees($supervisor, 999999);
        $this->assertSame([], $scoped);
    }
}
