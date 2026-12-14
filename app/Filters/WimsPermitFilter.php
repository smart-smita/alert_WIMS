<?php

declare(strict_types=1);

namespace App\Filters;

use App\Services\Wims\AuditService;
use App\Services\Wims\PermissionService;
use App\Services\Wims\TenantContext;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Config\Services;

class WimsPermitFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $permCode = (string) ($arguments[0] ?? '');
        if ($permCode === '') {
            return null;
        }

        $ctx = TenantContext::current();
        if ($ctx->userId === 0) {
            $authRes = (new WimsAuthFilter())->before($request);
            if ($authRes !== null) {
                return $authRes;
            }
            $tenantRes = (new WimsTenantFilter())->before($request);
            if ($tenantRes !== null) {
                return $tenantRes;
            }
            $ctx = TenantContext::current();
        }
        $db  = Database::connect();

        $allowed = (new PermissionService($db))->userHasPermission(
            $ctx->companyId,
            $ctx->userId,
            $permCode,
            $ctx->isSuperAdmin,
            strtoupper($request->getMethod())
        );

        if ($allowed) {
            return null;
        }

        (new AuditService($db))->logDenied(
            $ctx->companyId,
            $ctx->userId ?: null,
            $permCode,
            $request->uri->getPath(),
            $ctx->ipAddress,
            $ctx->requestId
        );

        if (str_starts_with(trim($request->uri->getPath(), '/'), 'api/')) {
            return Services::response()->setStatusCode(403)->setJSON([
                'success' => false,
                'error'   => 'FORBIDDEN',
                'code'    => $permCode,
            ]);
        }

        return Services::response()->setStatusCode(403)->setBody('403 Forbidden: missing permission ' . esc($permCode));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}

