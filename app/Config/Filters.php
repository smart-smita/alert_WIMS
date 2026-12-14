<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\Honeypot;
use App\Filters\AuthFilter;



class Filters extends BaseConfig
{
    /**
     * Configures aliases for Filter classes to
     * make reading things nicer and simpler.
     
     * @var array
     */
    public $aliases = [
        'csrf'     => CSRF::class,
        'toolbar'  => DebugToolbar::class,
        'honeypot' => Honeypot::class,
        'authfilter' => \App\Filters\AuthFilter::class,
        'acl' => \App\Filters\ACLFilter::class,
        'cluster_manager' => \App\Filters\ClusterManagerFilter::class,
        'structure_audit_acl' => \App\Filters\StructureAuditACLFilter::class,
        'wims_auth'      => \App\Filters\WimsAuthFilter::class,
        'wims_tenant'    => \App\Filters\WimsTenantFilter::class,
        'wims_permit'    => \App\Filters\WimsPermitFilter::class,
        'wims_ratelimit' => \App\Filters\WimsRateLimitFilter::class,

    ];

    /**
     * List of filter aliases that are always
     * applied before and after every request.
     *
     * @var array
     */
    public $globals = [
        'before' => [
            'honeypot',
            'csrf' => ['except' => ['api/v1/*', 'wims/safety/execute']],
        ],
        'after' => [
            'toolbar',
            'honeypot',
        ],
    ];

    /**
     * List of filter aliases that works on a
     * particular HTTP method (GET, POST, etc.).
     *
     * Example:
     * 'post' => ['csrf', 'throttle']
     *
     * @var array
     */
    public $methods = [];

    /**
     * List of filter aliases that should run on any
     * before or after URI patterns.
     *
     * Example:
     * 'isLoggedIn' => ['before' => ['account/*', 'profiles/*']]
     *
     * @var array
     */
    public $filters = [
                'authfilter' => ['before' => ['Admin/*','Seller/*','Customer/*','Masters/*','wims','wims/*']]
    ];
}
