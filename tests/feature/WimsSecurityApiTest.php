<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\Migrations\CreateWimsTenancyAndSecurityTables;
use App\Database\Seeds\WimsSecuritySeeder;
use App\Services\Wims\CompanyService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\UserService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;

final class WimsSecurityApiTest extends CIUnitTestCase
{
    use FeatureTestTrait;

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

    public function testAuthLoginMeAndDeniedCrossTenantApiCall(): void
    {
        $db      = Database::connect('tests');
        $compSvc = new CompanyService($db);
        $userSvc = new UserService($db);

        $compA     = $compSvc->create(['code' => 'APIA', 'name' => 'API Co A'], TenantContext::set(0, 1, true, '127.0.0.1', 'req-1'));
        $adminRole = $db->table('wims_roles')->where('code', 'company_admin')->get()->getRowArray();

        $userSvc->create([
            'username'  => 'apiadmin',
            'email'     => 'apiadmin@example.com',
            'full_name' => 'API Admin',
            'password'  => 'Secret123!',
            'role_id'   => (int) $adminRole['id'],
        ], TenantContext::set($compA, 1, false, '127.0.0.1', 'req-2'));

        $loginRes = $this->post('/api/v1/auth/login', [
            'identity' => 'apiadmin',
            'password' => 'Secret123!',
        ]);
        $loginRes->assertStatus(200);
        $json = json_decode($loginRes->getJSON(), true);
        $token = $json['data']['token'] ?? '';
        $this->assertNotEmpty($token);

        $meRes = $this->withHeaders(['Authorization' => 'Bearer ' . $token])->get('/api/v1/auth/me');
        $meRes->assertStatus(200);

        // Company Admin cannot create companies (Super Admin / companies.company.create denied)
        $deniedRes = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->post('/api/v1/companies', ['code' => 'NEWC', 'name' => 'Unauthorized']);
        $deniedRes->assertStatus(403);
    }
}

