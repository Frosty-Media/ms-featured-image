<?php

declare(strict_types=1);

namespace FrostyMedia\MSFeaturedImage;

use WP_Site;
use function absint;
use function add_action;
use function add_shortcode;
use function array_filter;
use function array_map;
use function defined;
use function dirname;
use function explode;
use function is_array;
use function is_numeric;
use function ob_get_clean;
use function ob_start;
use function plugins_url;
use function shortcode_atts;
use function wp_enqueue_style;
use function wp_register_style;

/**
 * Class Shortcode
 * @package FrostyMedia\MSFeaturedImage
 */
final class Shortcode implements WpHooksInterface
{

    use AllBlogs;

    public const string IGNORE_BLOG_ID = 'ignore-blog-id';
    public const string IGNORE_BLOG_IDS = 'ignore-blog-ids';
    public const string SHORTCODE_SLUG = 'multisite-featured-image';
    public const string IMAGE_SIZE = 'full';

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        add_action('init', [$this, 'addShortcode']);
        add_action('wp_enqueue_scripts', [$this, 'registerStyles']);
    }

    /**
     * Add the shortcode.
     */
    public function addShortcode(): void
    {
        add_shortcode(self::SHORTCODE_SLUG, [$this, 'allSitesShortcode']);
    }

    /**
     * Register shortcode styles.
     */
    public function registerStyles(): void
    {
        wp_register_style(
            FeaturedImage::PLUGIN_SLUG,
            plugins_url('assets/css/sites.css', Common::getBaseFile()),
            [],
            FeaturedImage::VERSION
        );
    }

    /**
     * Render all sites in the network.
     * @param array|string $atts Shortcode attributes (an empty string when none are passed).
     * @return string
     */
    public function allSitesShortcode(array|string $atts): string
    {
        $site_id = defined('SITE_ID_CURRENT_SITE') && is_numeric(SITE_ID_CURRENT_SITE) ? SITE_ID_CURRENT_SITE : '';

        $atts = shortcode_atts([
            self::IGNORE_BLOG_ID => $site_id,
            self::IGNORE_BLOG_IDS => '',
        ], is_array($atts) ? $atts : [], self::SHORTCODE_SLUG);

        wp_enqueue_style(FeaturedImage::PLUGIN_SLUG);

        $sites = array_map(
            fn(WP_Site $site): array => $this->getSiteData($site, self::IMAGE_SIZE),
            $this->getAllBlogs($this->getIgnoredBlogIds($atts))
        );

        ob_start();
        include dirname(__DIR__) . '/views/shortcode.php';

        return (string)ob_get_clean();
    }

    /**
     * Parse the ignored blog IDs (falls back to version 2's `ignore-blog-id` attribute).
     * @param array $atts
     * @return int[]
     */
    private function getIgnoredBlogIds(array $atts): array
    {
        $ids = array_filter(array_map(absint(...), explode(',', (string)$atts[self::IGNORE_BLOG_IDS])));
        if ($ids !== []) {
            return $ids;
        }

        return is_numeric($atts[self::IGNORE_BLOG_ID]) ? [absint($atts[self::IGNORE_BLOG_ID])] : [];
    }
}
