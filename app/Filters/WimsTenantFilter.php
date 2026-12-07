<?php

declare(strict_types=1);

namespace App\Filters;

use App\Services\Wims\TenantContext;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

class WimsTenantFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = $request->wimsUser ?? null;
        if (!is_array($user) || empty($user['id'])) {
            return Services::response()->setStatusCode(401)->setJSON(['success' => false, 'error' => 'UNAUTHENTICATED']);
        }

        $requestId = $request->getHeaderLine('X-Request-Id') ?: bin2hex(random_bytes(8));

        // company_id always comes from the authenticated user, never from the request
        TenantContext::set(
            (int) $user['company_id'],
            (int) $user['id'],
            (int) ($user['is_super_admin'] ?? 0) === 1,
            (string) $request->getIPAddress(),
            $requestId
        );

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        TenantContext::reset();
        return null;
    }
}

