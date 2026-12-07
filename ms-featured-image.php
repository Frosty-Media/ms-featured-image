<?php
/**
 * Plugin Name: Multisite Featured Image
 * Plugin URI: https://frosty.media/plugins/multisite-featured-image/
 * Description: Adds a featured image to each site in a WordPress Multisite Network.
 * Version: 4.1.0
 * Author: Austin Passy
 * Author URI: https://austin.passy.co
 * Text Domain: ms-featured-image
 * License: GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.txt
 * Network: true
 * GitHub Plugin URI: https://github.com/Frosty-Media/ms-featured-image
 * Update URI: https://github.com/Frosty-Media/ms-featured-image
 * GitHub Branch: master
 * Release Asset: true
 * Requires at least: 6.8
 * Requires PHP: 8.4
 */

// phpcs:disable PSR1.Files.SideEffects.FoundWithSymbols -- plugin bootstrap.
declare(strict_types=1);

// Exit if accessed directly.
defined('ABSPATH') || exit;

// Keep this file parsable on older PHP so the version notice can be shown; PHP 8.4 code lives in src/.
if (PHP_VERSION_ID < 80400) {
    if (defined('WP_CLI') && WP_CLI) {
        WP_CLI::warning(_ms_featured_image_php_version_text());
    }
    add_action('network_admin_notices', '_ms_featured_image_php_version_error');
    return;
}

if (is_readable(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

require_once __DIR__ . '/src/bootstrap.php';

/**
 * Admin notice for incompatible versions of PHP.
 */
function _ms_featured_image_php_version_error(): void
{
    printf('<div class="notice notice-error"><p>%s</p></div>', _ms_featured_image_php_version_text());
}

/**
 * String describing the minimum PHP version.
 * @return string
 */
function _ms_featured_image_php_version_text(): string
{
    return esc_html__(
        'Multisite Featured Image requires PHP 8.4 or higher. Please upgrade PHP to use this plugin.',
        'ms-featured-image'
    );
}
