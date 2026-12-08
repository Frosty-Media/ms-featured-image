<?php
/**
 * Script dependencies for blocks/index.js (no build step, so this file is maintained by hand).
 * Keep `dependencies` in sync with the `wp.*` packages destructured at the top of index.js.
 */

declare(strict_types=1);

use FrostyMedia\MSFeaturedImage\FeaturedImage;

return [
    'dependencies' => [
        'wp-api-fetch',
        'wp-block-editor',
        'wp-blocks',
        'wp-components',
        'wp-element',
        'wp-i18n',
        'wp-url',
    ],
    'version' => FeaturedImage::VERSION,
];
