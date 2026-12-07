<?php

declare(strict_types=1);

namespace App\Controllers\Wims;

use App\Controllers\BaseController;
use App\Services\Wims\AuthService;
use Config\Database;
use DomainException;

class SecurityAuth extends BaseController
{
    public function loginForm()
    {
        return view('Wims/security/login', ['title' => 'WIMS Sign In']);
    }

    public function attempt()
    {
        $rules = [
            'identity' => 'required|min_length[2]|max_length[150]',
            'password' => 'required|min_length[4]|max_length[255]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }

        try {
            $res  = (new AuthService(Database::connect()))->attemptLogin(
                (string) $this->request->getPost('identity'),
                (string) $this->request->getPost('password'),
                (string) $this->request->getIPAddress(),
                bin2hex(random_bytes(8))
            );
            $user = $res['user'];
            session()->set([
                'wims_user_id'    => (int) $user['id'],
                'wims_company_id' => (int) $user['company_id'],
                'name'            => $user['full_name'],
                'username'        => $user['username'],
                'role'            => (int) $user['is_super_admin'] === 1 ? 'super_admin' : 'wims_user',
            ]);
            return redirect()->to(base_url('wims'));
        } catch (DomainException $e) {
            return redirect()->back()->with('error', 'Invalid username/email or password.');
        }
    }

    public function logout()
    {
        $uid = (int) (session()->get('wims_user_id') ?? 0);
        $cid = (int) (session()->get('wims_company_id') ?? 0);
        if ($uid > 0) {
            (new AuthService(Database::connect()))->logout($cid, $uid, (string) $this->request->getIPAddress(), bin2hex(random_bytes(8)));
        }
        session()->destroy();
        return redirect()->to(base_url('wims/login'));
    }
}

