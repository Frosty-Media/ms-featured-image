<?php

declare(strict_types=1);

namespace FrostyMedia\MSFeaturedImage\Admin;

use FrostyMedia\MSFeaturedImage\AllBlogs;
use FrostyMedia\MSFeaturedImage\Common;
use FrostyMedia\MSFeaturedImage\FeaturedImage;
use FrostyMedia\MSFeaturedImage\WpHooksInterface;
use WP_Http;
use function __;
use function absint;
use function add_action;
use function add_filter;
use function add_query_arg;
use function add_submenu_page;
use function apply_filters;
use function current_user_can;
use function dirname;
use function esc_attr;
use function esc_attr__;
use function esc_html;
use function esc_html__;
use function esc_url;
use function esc_url_raw;
use function get_blog_option;
use function get_current_screen;
use function get_site_option;
use function is_array;
use function network_admin_url;
use function plugins_url;
use function sanitize_text_field;
use function sprintf;
use function str_replace;
use function update_site_option;
use function wp_add_inline_style;
use function wp_die;
use function wp_enqueue_script;
use function wp_enqueue_style;
use function wp_get_attachment_image;
use function wp_register_style;
use function wp_safe_redirect;
use function wp_unslash;
use function wp_verify_nonce;

/**
 * Class FeaturedImageAdmin
 * @package FrostyMedia\MSFeaturedImage\Admin
 */
final class FeaturedImageAdmin implements WpHooksInterface
{

    use AllBlogs;

    public const string COLUMN_NAME = FeaturedImage::PLUGIN_SLUG;
    public const string CAPABILITY = 'manage_network_options';
    public const int COLUMN_IMAGE_SIZE = 50;
    public const int COLUMN_WIDTH = 62;
    private const string SITES_SCREEN = 'sites.php';
    private const string HANDLE_ADMIN = FeaturedImage::PLUGIN_SLUG . '-admin';

    private ?string $plugin_screen_hook_suffix = null;

    /**
     * Initialize the plugin by loading admin scripts & styles and adding a settings page and menu.
     * @param SettingsAPI $settings_api
     */
    public function __construct(private readonly SettingsAPI $settings_api)
    {
        $this->settings_api->setSettingsPageHook(FeaturedImage::PLUGIN_SLUG);
        $this->settings_api->addHooks();
    }

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        add_action('admin_enqueue_scripts', [$this, 'enqueueAdminScripts']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueSitesScreenStyle']);
        add_action('network_admin_menu', [$this, 'addPluginAdminMenu']);
        add_action('load-' . $this->settings_api->getSettingsPageHook(), [$this, 'saveNetworkSettings'], 10, 0);
        add_filter('wpmu_blogs_columns', [$this, 'featuredImageColumn']);
        add_action('manage_sites_custom_column', [$this, 'featuredImageCustomColumn'], 10, 2);
    }

    /**
     * @return SettingsAPI
     */
    public function getSettingsApi(): SettingsAPI
    {
        return $this->settings_api;
    }

    /**
     * Register and enqueue admin-specific scripts on the settings page.
     */
    public function enqueueAdminScripts(): void
    {
        if ($this->plugin_screen_hook_suffix === null) {
            return;
        }

        if ($this->plugin_screen_hook_suffix !== str_replace('-network', '', (string)get_current_screen()?->id)) {
            return;
        }

        wp_enqueue_style(
            self::HANDLE_ADMIN,
            plugins_url('assets/css/admin.css', Common::getBaseFile()),
            [],
            FeaturedImage::VERSION
        );
        wp_enqueue_script(
            self::HANDLE_ADMIN,
            plugins_url('assets/js/admin.js', Common::getBaseFile()),
            ['jquery'],
            FeaturedImage::VERSION,
            ['in_footer' => true]
        );
    }

    /**
     * Register the network admin settings page.
     */
    public function addPluginAdminMenu(): void
    {
        $hook = add_submenu_page(
            'settings.php',
            __('Multisite Featured Image(s)', 'ms-featured-image'),
            __('Featured Image(s)', 'ms-featured-image'),
            self::CAPABILITY,
            FeaturedImage::PLUGIN_SLUG,
            [$this, 'settingsCallback']
        );
        $this->plugin_screen_hook_suffix = $hook !== false ? $hook : null;

        $this->settings_api->setSections($this->getSettingsSections());
        $this->settings_api->setFields($this->getSettingsFields());
        $this->settings_api->adminInit();
    }

    /**
     * Render the settings page for this plugin.
     */
    public function settingsCallback(): void
    {
        include dirname(__DIR__, 2) . '/views/admin.php';
    }

    /**
     * Save the settings.
     */
    public function saveNetworkSettings(): void
    {
        // phpcs:disable SlevomatCodingStandard.Variables.DisallowSuperGlobalVariable
        if (!isset($_POST[FeaturedImage::SUBMIT]) || empty($_POST[FeaturedImage::OPTION_NAME])) {
            return;
        }

        $nonce = sanitize_text_field(wp_unslash($_REQUEST[SettingsAPI::NONCE_KEY] ?? ''));
        if (!current_user_can(self::CAPABILITY) || !wp_verify_nonce($nonce, FeaturedImage::PLUGIN_SLUG)) {
            wp_die(
                esc_html__('You are not allowed to update these settings.', 'ms-featured-image'),
                '',
                ['response' => WP_Http::FORBIDDEN]
            );
        }

        $posted = wp_unslash($_POST[FeaturedImage::OPTION_NAME]);
        // phpcs:enable
        $posted = is_array($posted) ? $posted : [];
        $options = get_site_option(FeaturedImage::OPTION_NAME, []);
        $options = is_array($options) ? $options : [];
        unset($options[0]);

        foreach ($this->getBlogSites() as $site) {
            $key = Common::getOptionKey($site->blog_id);
            $url = $posted[$key]['url'] ?? '';
            $options[$key] = [
                'url' => $url !== '' ? esc_url_raw($url) : '',
                'id' => absint($posted[$key]['id'] ?? 0),
            ];
        }

        update_site_option(FeaturedImage::OPTION_NAME, $options);

        wp_safe_redirect(
            add_query_arg(
                [
                    'page' => FeaturedImage::PLUGIN_SLUG,
                    'updated' => 'true',
                ],
                network_admin_url('settings.php')
            )
        );
        exit;
    }

    /**
     * Size the image column on the Network Sites screen.
     * @param string $hook_suffix The current admin page.
     */
    public function enqueueSitesScreenStyle(string $hook_suffix): void
    {
        if ($hook_suffix !== self::SITES_SCREEN) {
            return;
        }

        wp_register_style(FeaturedImage::PLUGIN_SLUG, false, [], FeaturedImage::VERSION);
        wp_enqueue_style(FeaturedImage::PLUGIN_SLUG);
        wp_add_inline_style(
            FeaturedImage::PLUGIN_SLUG,
            sprintf('.column-%s {width:%dpx;}', self::COLUMN_NAME, self::COLUMN_WIDTH)
        );
    }

    /**
     * Add our image column before the site name column.
     * @param mixed $columns
     * @return array
     */
    public function featuredImageColumn(mixed $columns): array
    {
        if (!is_array($columns)) {
            $columns = [];
        }

        $new = [];
        foreach ($columns as $key => $title) {
            if ($key === 'blogname') {
                $new[self::COLUMN_NAME] = __('Image', 'ms-featured-image');
            }
            $new[$key] = $title;
        }

        return $new;
    }

    /**
     * Load our custom column with our featured image.
     * @param string $column_name
     * @param mixed $blog_id
     */
    public function featuredImageCustomColumn(string $column_name, mixed $blog_id): void
    {
        if ($column_name !== self::COLUMN_NAME) {
            return;
        }

        $image_id = Common::getSiteFeaturedImageId(absint($blog_id));
        if ($image_id > 0) {
            echo wp_get_attachment_image($image_id, [self::COLUMN_IMAGE_SIZE, self::COLUMN_IMAGE_SIZE]);
            return;
        }

        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- filterable HTML.
        echo apply_filters(
            'ms_featured_image_placeholder_image',
            sprintf(
                '<img src="%s" alt="%s">',
                esc_url(Common::getPlaceholderUrl((string)self::COLUMN_IMAGE_SIZE)),
                esc_attr__('Placeholder', 'ms-featured-image')
            )
        );
    }

    /**
     * Register the settings sections (tabs).
     * @return array
     */
    private function getSettingsSections(): array
    {
        return [
            [
                'id' => FeaturedImage::OPTION_NAME,
                'title' => __('All Sites', 'ms-featured-image'),
            ],
        ];
    }

    /**
     * Returns all the settings fields.
     * @return array
     */
    private function getSettingsFields(): array
    {
        $fields = [];

        foreach ($this->getBlogSites() as $site) {
            $blog_id = (int)$site->blog_id;
            $blogname = (string)get_blog_option($blog_id, 'blogname', '');
            $fields[] = [
                'name' => Common::getOptionKey($blog_id),
                'label' => sprintf(
                    '<span title="%s">%s</span>',
                    esc_attr(
                        sprintf(
                            /* translators: 1: site title, 2: site ID. */
                            __('Featured Image for site titled “%1$s” with site ID “%2$d”', 'ms-featured-image'),
                            $blogname,
                            $blog_id
                        )
                    ),
                    esc_html__('Featured Image', 'ms-featured-image')
                ),
                'desc' => sprintf(
                    /* translators: 1: site title, 2: site ID, 3: site URL. */
                    __(
                        'Featured Image for <code title="Site ID: %2$d">%1$s</code>, URL: <code>%3$s</code>',
                        'ms-featured-image'
                    ),
                    esc_html($blogname),
                    $blog_id,
                    esc_html($site->domain . $site->path)
                ),
                'type' => SettingsAPI::FIELD_FILE,
                'default' => '',
            ];
        }

        return [
            FeaturedImage::OPTION_NAME => $fields,
        ];
    }
}
