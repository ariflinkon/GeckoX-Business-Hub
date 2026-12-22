<?php

/**
 * Online tools: separate apps on GeckoX's cloud that customers open from the Tools menu with their website account.
 * The key is the product code on the License Panel (products.license_product_code). See docs/online-tools.md.
 * The secret is shared with the tool's own .env and never leaves the two servers.
 */
return [
    'geckox-tender' => [
        'url' => env('TENDER_URL', 'https://geckox.net/tender'),
        'secret' => env('TENDER_TOOL_SECRET'),
    ],
    'geckox-sitelog' => [
        'url' => env('SITELOG_URL', 'https://geckox.net/sitelog'),
        'secret' => env('SITELOG_TOOL_SECRET'),
        // Has phone and desktop apps, and wants to hear at once when a customer's licence changes.
        'apps' => true,
        'push' => true,
    ],
];
