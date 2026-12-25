<?php

declare(strict_types=1);

return [
    'enabled' => true,

    'table' => 'audit_logs',

    'connection' => null,

    /*
    |--------------------------------------------------------------------------
    | Sensitive Attribute Filtering
    |--------------------------------------------------------------------------
    |
    | Attributes listed in `exclude` are completely omitted from audit diffs.
    | Attributes listed in `redact` are replaced with `redacted_value` if present
    | in nested context payloads.
    |
    */
    'exclude' => [
        'password',
        'password_confirmation',
        'remember_token',
        'api_token',
        'access_token',
        'refresh_token',
        'secret',
        'client_secret',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'private_key',
        'authorization',
        'cookie',
        'updated_at',
    ],

    'redacted_value' => '[REDACTED]',

    /*
    |--------------------------------------------------------------------------
    | Request Metadata Capture
    |--------------------------------------------------------------------------
    */
    'capture_ip' => true,
    'capture_user_agent' => true,
    'capture_url' => true,

    /*
    |--------------------------------------------------------------------------
    | Multi-Tenant Isolation
    |--------------------------------------------------------------------------
    |
    | When `require_tenant_scope` is true, repository queries without an explicit
    | tenant ID throw TenantIsolationException to prevent cross-tenant exposure.
    |
    */
    'tenancy' => [
        'enabled' => false,
        'require_tenant_scope' => false,
        'tenant_column' => 'tenant_id',
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue / Asynchronous Recording
    |--------------------------------------------------------------------------
    */
    'queue' => [
        'enabled' => false,
        'connection' => null,
        'name' => 'default',
        'tries' => 3,
        'backoff' => [5, 30, 120],
    ],

    /*
    |--------------------------------------------------------------------------
    | Retention Policy
    |--------------------------------------------------------------------------
    */
    'retention' => [
        'days' => 365,
    ],

    /*
    |--------------------------------------------------------------------------
    | Integrated Audit Dashboard UI & API Routes
    |--------------------------------------------------------------------------
    */
    'dashboard' => [
        'enabled' => false,
        'middleware' => ['web', 'auth'],
    ],
];
