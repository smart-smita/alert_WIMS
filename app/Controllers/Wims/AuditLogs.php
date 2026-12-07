<?php

declare(strict_types=1);

namespace App\Controllers\Wims;

use App\Controllers\BaseController;
use App\Services\Wims\TenantContext;
use Config\Database;

class AuditLogs extends BaseController
{
    public function index()
    {
        $_SESSION['active_tag'] = 'WimsAuditLogs';
        $ctx  = TenantContext::current();
        $logs = Database::connect()->table('wims_audit_logs')
            ->where('company_id', $ctx->companyId)
            ->orderBy('id', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();

        return view('Wims/security/audit_logs', [
            'title' => 'Audit Logs',
            'logs'  => $logs,
        ]);
    }
}

