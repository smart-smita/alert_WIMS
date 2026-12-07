<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

class WimsRateLimitFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $throttler = Services::throttler();
        $bucket    = 'wims_' . md5((string) $request->getIPAddress() . '|' . $request->uri->getPath());
        $limit     = (int) ($arguments[0] ?? 20);

        if ($throttler->check($bucket, $limit, MINUTE) === false) {
            if (str_starts_with(trim($request->uri->getPath(), '/'), 'api/')) {
                return Services::response()->setStatusCode(429)->setJSON([
                    'success' => false,
                    'error'   => 'TOO_MANY_REQUESTS',
                ]);
            }
            return Services::response()->setStatusCode(429)->setBody('Too many requests. Please wait a minute.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}

