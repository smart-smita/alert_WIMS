<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\Migrations\CreateWimsTenancyAndSecurityTables;
use App\Database\Seeds\WimsSecuritySeeder;
use App\Services\Wims\AuditService;
use App\Services\Wims\CompanyService;
use App\Services\Wims\PermissionService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\UserService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use DomainException;

final class WimsTenancySecurityTest extends CIUnitTestCase
{
    protected $DBGroup = 'tests';

    protected function setUp(): void
    {
        parent::setUp();
        $db = Database::connect('tests');
        (new CreateWimsTenancyAndSecurityTables($db))->up();
        (new WimsSecuritySeeder(Database::connect('tests')))->run();
    }

    protected function tearDown(): void
    {
        $db = Database::connect('tests');
        (new CreateWimsTenancyAndSecurityTables($db))->down();
        TenantContext::reset();
        parent::tearDown();
    }

    public function testCompanyIsolationPreventsCrossTenantReadAndWrite(): void
    {
        $db      = Database::connect('tests');
        $compSvc = new CompanyService($db);
        $userSvc = new UserService($db);

        $superCtx = TenantContext::set(0, 1, true, '127.0.0.1', 'req-1');
        $compA    = $compSvc->create(['code' => 'COMPA', 'name' => 'Company A'], $superCtx);
        $compB    = $compSvc->create(['code' => 'COMPB', 'name' => 'Company B'], $superCtx);

        $adminRole = $db->table('wims_roles')->where('code', 'company_admin')->get()->getRowArray();

        $ctxA  = TenantContext::set($compA, 1, false, '127.0.0.1', 'req-2');
        $userA = $userSvc->create([
            'username'  => 'admin_a',
            'email'     => 'a@example.com',
            'full_name' => 'Admin A',
            'password'  => 'Secret123!',
            'role_id'   => (int) $adminRole['id'],
        ], $ctxA);

        $ctxB  = TenantContext::set($compB, 2, false, '127.0.0.1', 'req-3');
        $userB = $userSvc->create([
            'username'  => 'admin_b',
            'email'     => 'b@example.com',
            'full_name' => 'Admin B',
            'password'  => 'Secret123!',
            'role_id'   => (int) $adminRole['id'],
        ], $ctxB);

        // User of Company A cannot read or mutate Company B user
        TenantContext::set($compA, $userA, false, '127.0.0.1', 'req-4');
        $this->assertNull($userSvc->findForCompany($compA, $userB));

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('NOT_FOUND');
        $userSvc->update($userB, ['full_name' => 'Hacked'], TenantContext::current());
    }

    public function testRolePermissionsAndAuditorReadOnlyRule(): void
    {
        $db      = Database::connect('tests');
        $compSvc = new CompanyService($db);
        $userSvc = new UserService($db);
        $permSvc = new PermissionService($db);

        $compId = $compSvc->create(['code' => 'COMP1', 'name' => 'Company One'], TenantContext::set(0, 1, true, '127.0.0.1', 'req-1'));
        $ctx    = TenantContext::set($compId, 1, false, '127.0.0.1', 'req-2');

        $auditorRole  = $db->table('wims_roles')->where('code', 'auditor')->get()->getRowArray();
        $operatorRole = $db->table('wims_roles')->where('code', 'operator')->get()->getRowArray();

        $auditorId = $userSvc->create([
            'username'  => 'auditor1',
            'email'     => 'aud@example.com',
            'full_name' => 'Auditor One',
            'password'  => 'Secret123!',
            'role_id'   => (int) $auditorRole['id'],
        ], $ctx);

        $operatorId = $userSvc->create([
            'username'  => 'op1',
            'email'     => 'op@example.com',
            'full_name' => 'Operator One',
            'password'  => 'Secret123!',
            'role_id'   => (int) $operatorRole['id'],
        ], $ctx);

        // Auditor can view, cannot write
        $this->assertTrue($permSvc->userHasPermission($compId, $auditorId, 'inventory.stock.view', false, 'GET'));
        $this->assertFalse($permSvc->userHasPermission($compId, $auditorId, 'inventory.transfer.create', false, 'POST'));

        // Operator can transfer, cannot deactivate users
        $this->assertTrue($permSvc->userHasPermission($compId, $operatorId, 'inventory.transfer.create', false, 'POST'));
        $this->assertFalse($permSvc->userHasPermission($compId, $operatorId, 'users.user.deactivate', false, 'POST'));
    }

    public function testSelfApprovalBlockedAndLastCompanyAdminProtectedAndAuditLogged(): void
    {
        $db      = Database::connect('tests');
        $compSvc = new CompanyService($db);
        $userSvc = new UserService($db);
        $permSvc = new PermissionService($db);
        $audit   = new AuditService($db);

        $compId    = $compSvc->create(['code' => 'COMP2', 'name' => 'Company Two'], TenantContext::set(0, 1, true, '127.0.0.1', 'req-1'));
        $adminRole = $db->table('wims_roles')->where('code', 'company_admin')->get()->getRowArray();
        $ctx       = TenantContext::set($compId, 1, false, '127.0.0.1', 'req-2');

        $adminId = $userSvc->create([
            'username'  => 'only_admin',
            'email'     => 'only@example.com',
            'full_name' => 'Only Admin',
            'password'  => 'Secret123!',
            'role_id'   => (int) $adminRole['id'],
        ], $ctx);

        // Audit row exists for create
        $auditCount = $db->table('wims_audit_logs')->where('company_id', $compId)->where('action', 'create')->countAllResults();
        $this->assertGreaterThanOrEqual(1, $auditCount);

        // Self-approval blocked
        try {
            $permSvc->assertNotSelfApproval($adminId, $adminId);
            $this->fail('Expected SELF_APPROVAL_BLOCKED');
        } catch (DomainException $e) {
            $this->assertSame('SELF_APPROVAL_BLOCKED', $e->getMessage());
        }

        // Denied log works
        $audit->logDenied($compId, $adminId, 'users.user.deactivate', '/api/v1/users/1/deactivate', '127.0.0.1', 'req-deny');
        $deniedCount = $db->table('wims_audit_logs')->where('company_id', $compId)->where('action', 'denied')->countAllResults();
        $this->assertSame(1, $deniedCount);

        // Cannot deactivate last active Company Admin
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('LAST_COMPANY_ADMIN_REQUIRED');
        $userSvc->deactivate($adminId, $ctx);
    }
}

