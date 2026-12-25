<?php

return [
    'route_prefix' => env('CMS_ADDONS_ROUTE_PREFIX', ''),
    'admin_url' => env('CMS_ADDONS_ADMIN_URL', '/admin/login'),
    'modules' => [
        'website_services' => [
            'name' => 'Website development services',
            'enabled' => env('CMS_ADDON_WEBSITE_SERVICES', true),
        ],
        'software_store' => [
            'name' => 'Software store',
            'enabled' => env('CMS_ADDON_SOFTWARE_STORE', true),
        ],
        'sslcommerz' => [
            'name' => 'SSLCommerz',
            'enabled' => env('CMS_ADDON_SSLCOMMERZ_ENABLED', true),
        ],
    ],
    'payments' => [
        'bkash' => env('PAYMENT_BKASH_NUMBER', ''),
        'nagad' => env('PAYMENT_NAGAD_NUMBER', ''),
        'rocket' => env('PAYMENT_ROCKET_NUMBER', ''),
        'bank' => env('PAYMENT_BANK_DETAILS', ''),
    ],
    'addons' => [
        'public_key' => str_replace('\\n', "\n", (string) env('CMS_ADDON_PUBLIC_KEY', '')),
    ],
    'sslcommerz' => [
        'mode' => env('SSLCOMMERZ_MODE', 'sandbox'),
        'store_id' => env('SSLCOMMERZ_STORE_ID', ''),
        'store_password' => env('SSLCOMMERZ_STORE_PASSWORD', ''),
    ],
    'download_link_days' => env('SOFTWARE_DOWNLOAD_LINK_DAYS', 7),
];
