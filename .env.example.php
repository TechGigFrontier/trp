<?php

declare(strict_types=1);

/**
 * Copy to .env.php and fill in local / production values.
 * Never commit .env.php.
 */
return [
    'app_name' => 'Ops ERP',
    'app_env' => 'local', // local | staging | production
    'app_url' => 'http://localhost/trp/public',
    'app_debug' => true,
    'app_key' => 'change-me-to-a-long-random-string',

    // Local XAMPP / shared host fallback when Host does not match a tenant domain
    'default_tenant_slug' => 'vimascope',

    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'trp_ops',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],

    'session' => [
        'name' => 'trp_session',
        'lifetime' => 7200,
    ],

    'security' => [
        'csrf_key' => 'csrf_token',
    ],
];
