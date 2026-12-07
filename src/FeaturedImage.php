<?php

declare(strict_types=1);

namespace FrostyMedia\MSFeaturedImage;

use FrostyMedia\MSFeaturedImage\Admin\FeaturedImageAdmin;
use FrostyMedia\MSFeaturedImage\Admin\SettingsAPI;
use WP_Screen;
use function add_action;
use function attachment_url_to_postid;
use function filter_var;
use function get_site_option;
use function is_admin;
use function is_array;
use function is_string;
use function is_super_admin;
use function update_site_option;
use function wp_doing_ajax;
use function wp_doing_cron;
use const FILTER_VALIDATE_BOOLEAN;

/**
 * Class FeaturedImage
 * @package FrostyMedia\MSFeaturedImage
 */
final class FeaturedImage
{

    public const string VERSION = '4.0.0';
    public const string OPTION_NAME = 'ms_featured_image';
    public const string OPTION_UPDATE = self::OPTION_NAME . '_update';
    public const string PLUGIN_SLUG = 'ms-featured-image';
    public const string SUBMIT = self::PLUGIN_SLUG . '_submit';
    public const string FILE_CONSTANT = 'MS_FEATURED_IMAGE_FILE';

    private static ?self $instance = null;

    /**
     * Return (and on first call, boot) the plugin instance.
     * @return self
     */
    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
            self::$instance->instantiations();
        }

        return self::$instance;
    }

    /**
     * Setup our classes.
     */
    private function instantiations(): void
    {
        require_once __DIR__ . '/functions.php';

        new Block()->addHooks();
        new RestApi()->addHooks();
        if ($this->isAdmin()) {
            new FeaturedImageAdmin(new SettingsAPI())->addHooks();
        } else {
            new Shortcode()->addHooks();
        }
        add_action('current_screen', function (WP_Screen $screen): void {
            if (!$screen->in_admin('network') || !is_super_admin()) {
                return;
            }
            $this->maybeMigrateOptions();
        });
    }

    /**
     * Migrate pre-v3.4 options (blog_id_N => url) to the url/id array format, once.
     */
    private function maybeMigrateOptions(): void
    {
        add_action('shutdown', static function (): void {
            if (filter_var(get_site_option(self::OPTION_UPDATE), FILTER_VALIDATE_BOOLEAN)) {
                return;
            }
            $options = get_site_option(self::OPTION_NAME, []);
            if (!is_array($options)) {
                $options = [];
            }
            foreach ($options as $option => $value) {
                if (!is_string($value)) {
                    continue;
                }
                $options[$option] = [
                    'url' => $value,
                    'id' => $value !== '' ? attachment_url_to_postid($value) : 0,
                ];
            }
            update_site_option(self::OPTION_NAME, $options);
            update_site_option(self::OPTION_UPDATE, 1);
        });
    }

    /**
     * Whether we're in an admin, AJAX or cron context.
     * @return bool
     */
    private function isAdmin(): bool
    {
        return is_admin() || wp_doing_ajax() || wp_doing_cron();
    }
}
