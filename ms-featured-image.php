<?php
/**
 * Plugin Name: Multisite Featured Image
 * Plugin URI: https://frosty.media/plugins/multisite-featured-image/
 * Description: Adds a featured image to each site in a WordPress Multisite Network.
 * Version: 4.1.1
 * Author: Austin Passy
 * Author URI: https://austin.passy.co
 * Requires at least: 6.8
 * Requires PHP: 8.4
 * Text Domain: ms-featured-image
 * License: GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.txt
 * Network: true
 * GitHub Plugin URI: https://github.com/Frosty-Media/ms-featured-image
 * Update URI: https://github.com/Frosty-Media/ms-featured-image
 * GitHub Branch: master
 * Release Asset: true
 */

// phpcs:disable PSR1.Files.SideEffects.FoundWithSymbols -- plugin bootstrap.
declare(strict_types=1);

use FrostyMedia\MSFeaturedImage\Admin\FeaturedImageAdmin;
use FrostyMedia\MSFeaturedImage\Admin\OptionsMigration;
use FrostyMedia\MSFeaturedImage\Admin\SettingsAPI;
use FrostyMedia\MSFeaturedImage\Block;
use FrostyMedia\MSFeaturedImage\FeaturedImage;
use FrostyMedia\MSFeaturedImage\RestApi;
use FrostyMedia\MSFeaturedImage\Shortcode;
use TheFrosty\WpUtilities\Plugin\PluginFactory;
use TheFrosty\WpUtilities\Utils\Composer;
use TheFrosty\WpUtilities\WpAdmin\DisablePluginAutoUpdates;
use TheFrosty\WpUtilities\WpAdmin\DisablePluginUpdateCheck;
use TheFrosty\WpUtilities\WpAdmin\GitHubUpdateChecker;

// Exit if accessed directly.
defined('ABSPATH') || exit;

if (is_readable(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

$plugin = PluginFactory::create(FeaturedImage::PLUGIN_SLUG, __FILE__);
$plugin
    ->add(new Block())
    ->add(new RestApi());

if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
    // Composer installs are updated by Composer, so keep WordPress from offering or auto-installing updates.
    $is_composer_install = Composer::isComposerInstall($plugin);
    $settings_api = new SettingsAPI();
    $plugin
        ->addIfCondition(DisablePluginUpdateCheck::class, $is_composer_install)
        ->addIfCondition(DisablePluginAutoUpdates::class, $is_composer_install)
        ->add(new GitHubUpdateChecker(FeaturedImage::GITHUB_REPOSITORY))
        ->add($settings_api)
        ->add(new FeaturedImageAdmin($settings_api))
        ->add(new OptionsMigration());
} else {
    $plugin->add(new Shortcode());
}

add_action('plugins_loaded', $plugin->initialize(...));
