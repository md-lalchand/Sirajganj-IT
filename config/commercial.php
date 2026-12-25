<?php

return [
    'license' => [
        'enforced' => (bool) env('COMMERCIAL_LICENSE_ENFORCED', false),
        'server_url' => rtrim((string) env('COMMERCIAL_LICENSE_SERVER_URL', ''), '/'),
        'private_key' => str_replace('\\n', "\n", (string) env('COMMERCIAL_LICENSE_PRIVATE_KEY', '')),
        'public_key' => str_replace('\\n', "\n", (string) env('COMMERCIAL_LICENSE_PUBLIC_KEY', '')),
        'offline_grace_days' => (int) env('COMMERCIAL_LICENSE_OFFLINE_GRACE_DAYS', 7),
    ],
    'saas' => [
        'root_domain' => env('COMMERCIAL_SAAS_ROOT_DOMAIN', ''),
        'enabled' => (bool) env('COMMERCIAL_SAAS_ENABLED', false),
        'default_trial_days' => (int) env('COMMERCIAL_SAAS_TRIAL_DAYS', 14),
        'workspace_slug_length' => 48,
    ],
];
