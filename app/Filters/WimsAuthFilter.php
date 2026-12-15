<?php

declare(strict_types=1);

namespace App\Filters;

use App\Services\Wims\AuthService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Config\Services;

class WimsAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $authHeader = $request->getHeaderLine('Authorization');
        if (str_starts_with($authHeader, 'Bearer ')) {
            $token = trim(substr($authHeader, 7));
            $user  = (new AuthService(Database::connect()))->findByBearerToken($token);
            if ($user !== null) {
                $request->wimsUser = $user;
                return null;
            }
            return Services::response()->setStatusCode(401)->setJSON(['success' => false, 'error' => 'UNAUTHENTICATED']);
        }

        $session = session();
        $userId  = (int) ($session->get('wims_user_id') ?? 0);
        if ($userId > 0) {
            $user = Database::connect()->table('wims_users')
                ->select('id, company_id, username, email, full_name, is_super_admin, status')
                ->where('id', $userId)
                ->where('status', 'active')
                ->get()
                ->getRowArray();
            if ($user) {
                $request->wimsUser = $user;
                return null;
            }
        }

        // Bridge legacy ALERT authenticated session (e.g. Client Admin / Admin logging in via /Login)
        if ($session->has('role')) {
            $alertEmail = (string) ($session->get('email') ?? $session->get('username') ?? '');
            $db         = Database::connect();
            if ($alertEmail !== '' && $db->tableExists('wims_users')) {
                $matched = $db->table('wims_users')
                    ->select('id, company_id, username, email, full_name, is_super_admin, status')
                    ->groupStart()->where('email', $alertEmail)->orWhere('username', $alertEmail)->groupEnd()
                    ->where('status', 'active')
                    ->get()->getRowArray();
                if ($matched) {
                    $request->wimsUser = $matched;
                    return null;
                }
            }
            $roleStr = strtolower(trim((string) $session->get('role')));
            $isSuper = in_array($roleStr, ['super_admin', 'admin', 'client_admin', 'higher_authority'], true);
            $request->wimsUser = [
                'id'             => (int) ($session->get('login_id') ?? $session->get('user_id') ?? 1),
                'company_id'     => (int) ($session->get('company_id') ?? 1),
                'username'       => (string) ($session->get('username') ?? $session->get('name') ?? 'alert_user'),
                'email'          => $alertEmail,
                'full_name'      => (string) ($session->get('name') ?? 'ALERT User'),
                'is_super_admin' => $isSuper ? 1 : 0,
                'status'         => 'active',
            ];
            return null;
        }

        if (str_starts_with(trim($request->uri->getPath(), '/'), 'api/')) {
            return Services::response()->setStatusCode(401)->setJSON(['success' => false, 'error' => 'UNAUTHENTICATED']);
        }

        return redirect()->to(base_url('wims/login'));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}

