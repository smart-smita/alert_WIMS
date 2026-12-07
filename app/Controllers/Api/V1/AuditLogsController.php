<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Wims\TenantContext;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class AuditLogsController extends BaseController
{
    public function index(): ResponseInterface
    {
        $ctx   = TenantContext::current();
        $limit = min(100, max(1, (int) ($this->request->getGet('limit') ?? 50)));
        $page  = max(1, (int) ($this->request->getGet('page') ?? 1));

        $rows = Database::connect()->table('wims_audit_logs')
            ->where('company_id', $ctx->companyId)
            ->orderBy('id', 'DESC')
            ->limit($limit, ($page - 1) * $limit)
            ->get()
            ->getResultArray();

        return $this->response->setJSON(['success' => true, 'data' => $rows]);
    }
}

