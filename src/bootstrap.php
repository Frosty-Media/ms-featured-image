<?php

declare(strict_types=1);

namespace FrostyMedia\MSFeaturedImage;

use FrostyMedia\MSFeaturedImage\Admin\FeaturedImageAdmin;
use FrostyMedia\MSFeaturedImage\Admin\OptionsMigration;
use FrostyMedia\MSFeaturedImage\Admin\SettingsAPI;
use TheFrosty\WpUtilities\Plugin\PluginFactory;
use TheFrosty\WpUtilities\WpAdmin\DisablePluginUpdateCheck;
use function add_action;
use function dirname;
use function is_admin;
use function wp_doing_ajax;
use function wp_doing_cron;

$plugin = PluginFactory::create(FeaturedImage::PLUGIN_SLUG, dirname(__DIR__) . '/ms-featured-image.php');

$plugin
    ->add(new Block())
    ->add(new RestApi());

if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
    $settings_api = new SettingsAPI();
    $plugin
        ->add(new DisablePluginUpdateCheck())
        ->add($settings_api)
        ->add(new FeaturedImageAdmin($settings_api))
        ->add(new OptionsMigration());
} else {
    $plugin->add(new Shortcode());
}

add_action('plugins_loaded', static function () use ($plugin): void {
    $plugin->initialize();
});
