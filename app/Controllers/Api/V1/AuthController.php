<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Wims\AuthService;
use App\Services\Wims\TenantContext;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use DomainException;

class AuthController extends BaseController
{
    public function login(): ResponseInterface
    {
        $rules = [
            'identity' => 'required|min_length[2]|max_length[150]',
            'password' => 'required|min_length[4]|max_length[255]',
        ];

        if (!$this->validate($rules)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'error'   => 'VALIDATION_FAILED',
                'details' => $this->validator->getErrors(),
            ]);
        }

        $payload   = $this->request->getJSON(true) ?: $this->request->getPost();
        $requestId = $this->request->getHeaderLine('X-Request-Id') ?: bin2hex(random_bytes(8));

        try {
            $result = (new AuthService(Database::connect()))->attemptLogin(
                (string) ($payload['identity'] ?? ''),
                (string) ($payload['password'] ?? ''),
                (string) $this->request->getIPAddress(),
                $requestId
            );
            return $this->response->setJSON(['success' => true, 'data' => $result]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(401)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function logout(): ResponseInterface
    {
        $ctx = TenantContext::current();
        (new AuthService(Database::connect()))->logout($ctx->companyId, $ctx->userId, $ctx->ipAddress, $ctx->requestId);
        return $this->response->setJSON(['success' => true]);
    }

    public function me(): ResponseInterface
    {
        return $this->response->setJSON([
            'success' => true,
            'data'    => $this->request->wimsUser ?? null,
        ]);
    }
}

