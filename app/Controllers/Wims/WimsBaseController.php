<?php

namespace App\Controllers\Wims;

use App\Controllers\BaseController;
use App\Services\Wims\WimsRoleService;
use App\Services\Wims\WimsSchemaService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class WimsBaseController extends BaseController
{
    protected BaseConnection $db;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->db = \Config\Database::connect();
        (new WimsSchemaService($this->db))->ensureTablesExist();
        if (\App\Services\Wims\TenantContext::current()->userId === 0 && !empty($request->wimsUser)) {
            (new \App\Filters\WimsTenantFilter())->before($request);
        }
    }

    protected function denyUnless(bool $allowed, string $message = 'You do not have permission for this WIMS action.')
    {
        if (!$allowed) {
            return redirect()->back()->with('error', $message);
        }
        return null;
    }

    protected function wimsUserId(): ?int
    {
        $id = $_SESSION['user_id'] ?? $_SESSION['login_id'] ?? null;
        return $id ? (int) $id : null;
    }

    protected function wimsUserName(): string
    {
        return (string) ($_SESSION['name'] ?? $_SESSION['username'] ?? $_SESSION['user_name'] ?? 'System User');
    }
}

