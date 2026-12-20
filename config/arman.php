<?php

return [
    'version' => '8.0.0',
    'update_repository' => env('ARMAN_UPDATE_REPOSITORY', 'arashpf/arman-template'),
    'backup_path' => env('ARMAN_BACKUP_PATH', storage_path('app/backups')),

    'zibal' => [
        'request_url' => env('ZIBAL_REQUEST_URL', 'https://gateway.zibal.ir/v1/request'),
        'verify_url' => env('ZIBAL_VERIFY_URL', 'https://gateway.zibal.ir/v1/verify'),
        'start_url' => env('ZIBAL_START_URL', 'https://gateway.zibal.ir/start/'),
        // Outbound payment calls must stay on the gateway host even if the
        // URLs above are overridden in .env (SSRF / credential-leak guard).
        'allowed_hosts' => ['gateway.zibal.ir'],
    ],

    /*
    | Outbound HTTP / SSRF policy (v6), used by
    | App\Services\Security\OutboundUrlGuard for webhooks, the AI assistant
    | and the update checker. Private/reserved IPs, localhost names and
    | hostnames resolving to them are refused. allow_private exists ONLY
    | for local development. Allowlists: exact hosts or "*.example.com".
    */
    'security' => [
        'outbound' => [
            'allow_private' => env('ARMAN_OUTBOUND_ALLOW_PRIVATE', false),
            'webhook_allow_private' => env('ARMAN_WEBHOOK_ALLOW_PRIVATE', false),
            'webhook_allowed_hosts' => array_filter(array_map('trim', explode(',', (string) env('ARMAN_WEBHOOK_ALLOWED_HOSTS', '')))),
            'ai_allowed_hosts' => array_filter(array_map('trim', explode(',', (string) env('ARMAN_AI_ALLOWED_HOSTS', 'api.openai.com')))),
            'update_allowed_hosts' => ['api.github.com'],
            'allow_custom_ports' => env('ARMAN_OUTBOUND_ALLOW_CUSTOM_PORTS', false),
            'max_redirects' => 0,
        ],
        'no_store_prefixes' => [
            'admin', 'account', 'checkout', 'cart', 'invoice', 'download',
            'two-factor', 'install', 'payment', 'builder', 'learn', 'api',
        ],
    ],

    /*
    | ZIP module loader (v6). loader_enabled=false is the kill switch: no
    | module code is autoloaded/registered. verify_checksum refuses to
    | load a package whose files changed after activation.
    */
    'modules' => [
        'loader_enabled' => env('ARMAN_MODULE_LOADER', true),
        'verify_checksum' => env('ARMAN_MODULE_VERIFY_CHECKSUM', true),
        'quarantine_path' => storage_path('app/modules-quarantine'),
        'modules_path' => storage_path('app/modules'),
        'backup_path' => storage_path('app/modules-backup'),
        'backup_keep_days' => 30,
    ],

    'backup' => [
        'keep' => (int) env('ARMAN_BACKUP_KEEP', 14),
        'checksum' => true,
        'test_restore_path' => storage_path('app/backup-test'),
    ],

    'health' => [
        'disk_warn_percent' => 15,
        'disk_fail_percent' => 5,
        'backup_warn_hours' => 48,
        'queue_warn_pending' => 500,
    ],

    /*
    | PWA (v6): basic and switchable. The per-site "pwa_enabled" setting
    | wins over this default. The service worker caches only public
    | static assets + an offline page, never admin/checkout/account HTML.
    */
    'pwa' => [
        'enabled' => env('ARMAN_PWA_ENABLED', true),
        'name' => env('ARMAN_PWA_NAME'),
        'short_name' => env('ARMAN_PWA_SHORT_NAME'),
        'theme_color' => env('ARMAN_PWA_THEME_COLOR', '#111827'),
        'background_color' => env('ARMAN_PWA_BACKGROUND_COLOR', '#ffffff'),
        'display' => 'standalone',
        'start_url' => '/',
        'scope' => '/',
    ],

    'notifications' => [
        'scan_hours' => 72,
        'keep_read_days' => 90,
    ],

    'multisite' => [
        // Unknown Host header: "primary" (v5 behaviour) or "404" (strict).
        'unknown_domain' => env('ARMAN_UNKNOWN_DOMAIN', 'primary'),
    ],

    /*
    | V8 section A (commerce/accounting/shipping/notifications/experiments/
    | privacy/performance). Defaults are conservative: anything that sends
    | messages, charges money or posts ledger entries starts OFF or in
    | manual/log mode; the site owner opts in per feature. Existing module
    | toggles (config/modules.php: dynamic_pricing, subscriptions,
    | marketplace, shop...) still gate their own areas on top of these.
    */
    'v8' => [
        'accounting' => [
            'enabled' => env('ARMAN_V8_ACCOUNTING', false),
            // Auto-post sale/wallet/commission/payout entries (idempotent).
            'auto_post' => env('ARMAN_V8_ACCOUNTING_AUTO', true),
        ],
        'subscriptions' => [
            // Gateway key for RecurringChargeGateway; "manual" = no charge
            // is attempted, the customer/admin pays manually (default).
            'gateway' => env('ARMAN_V8_SUBSCRIPTION_GATEWAY', 'manual'),
            'max_attempts' => (int) env('ARMAN_V8_SUBSCRIPTION_MAX_ATTEMPTS', 4),
            // Backoff in days between attempts (last value repeats).
            'retry_backoff_days' => [1, 3, 7],
            'grace_days' => (int) env('ARMAN_V8_SUBSCRIPTION_GRACE_DAYS', 7),
        ],
        'shipping' => [
            'enabled' => env('ARMAN_V8_SHIPPING', true),
            'default_carrier' => env('ARMAN_V8_SHIPPING_CARRIER', 'manual'),
            // Tracking URL template per carrier: {code} is replaced.
            'tracking_urls' => [
                'manual' => null,
                'post' => 'https://tracking.post.ir/?id={code}',
                'tipax' => 'https://tipaxco.com/tracking?code={code}',
            ],
            'notify_customer' => env('ARMAN_V8_SHIPPING_NOTIFY', true),
        ],
        'notifications' => [
            'enabled' => env('ARMAN_V8_NOTIFICATIONS', true),
            'sms' => [
                'enabled' => env('ARMAN_V8_SMS', false),
                // "log" (default, sends nothing) or "http" (generic provider
                // endpoint below, SSRF-guarded, token from env only).
                'provider' => env('ARMAN_V8_SMS_PROVIDER', 'log'),
                'endpoint' => env('ARMAN_V8_SMS_ENDPOINT'),
                'sender' => env('ARMAN_V8_SMS_SENDER'),
            ],
            'push' => [
                // Secure skeleton: subscriptions + VAPID keys work, payload
                // delivery needs a Web Push library (see docs/v8-commerce-fa.md).
                'enabled' => env('ARMAN_V8_PUSH', false),
                'subject' => env('ARMAN_V8_VAPID_SUBJECT', 'mailto:admin@example.com'),
            ],
            // Per-recipient hourly cap per channel (0 = unlimited).
            'rate_limit_per_hour' => (int) env('ARMAN_V8_NOTIFICATION_RATE', 20),
            'log_keep_days' => (int) env('ARMAN_V8_NOTIFICATION_LOG_DAYS', 180),
        ],
        'experiments' => [
            'enabled' => env('ARMAN_V8_EXPERIMENTS', false),
        ],
        'privacy' => [
            'enabled' => env('ARMAN_V8_PRIVACY', true),
            // Retention (days) for automatic cleanup; 0 = keep forever.
            // Financial records (orders/payments/ledger) are never auto-deleted.
            'retention_days' => [
                'notification_logs' => 180,
                'page_views' => 365,
                'login_attempts' => 90,
                'abandoned_carts' => 90,
                'read_notifications' => 90,
                'experiment_events' => 730,
                'security_events' => 365,
            ],
        ],
        'performance' => [
            // Budgets evaluated in PerformanceHealth::budgetReport().
            'budgets' => [
                'queue_pending_max' => (int) env('ARMAN_V8_BUDGET_QUEUE', 500),
                'failed_jobs_max' => (int) env('ARMAN_V8_BUDGET_FAILED_JOBS', 0),
                'uploads_bytes_max' => (int) env('ARMAN_V8_BUDGET_UPLOADS_BYTES', 5 * 1024 * 1024 * 1024),
                'orders_rows_warn' => (int) env('ARMAN_V8_BUDGET_ORDERS', 100000),
                'page_views_rows_warn' => (int) env('ARMAN_V8_BUDGET_PAGE_VIEWS', 1000000),
            ],
            // Lazy ZIP-module loading: manifest "lazy":true packages only
            // register their autoloader at boot; provider/routes load on
            // ModuleLoader::loadLazy(). Default off (v7 behaviour).
            'lazy_modules' => env('ARMAN_V8_LAZY_MODULES', false),
            'fragment_cache_ttl' => (int) env('ARMAN_V8_FRAGMENT_TTL', 600),
        ],
        'modules' => [
            // Extra caps for the deep ZIP scan (installer constants remain
            // the hard ceiling; these can only tighten them).
            'max_files' => (int) env('ARMAN_V8_MODULE_MAX_FILES', 500),
            'require_permission_approval' => env('ARMAN_V8_MODULE_PERMISSION_APPROVAL', true),
        ],
    ],
];
