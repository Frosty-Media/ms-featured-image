<?php

declare(strict_types=1);

namespace FrostyMedia\MSFeaturedImage;

use function absint;
use function apply_filters;
use function array_map;
use function get_site_option;
use function implode;
use function is_array;
use function max;
use function min;
use function rawurlencode;
use function sanitize_html_class;
use function sprintf;
use function wp_get_attachment_image;
use function wp_get_attachment_image_src;

/**
 * Class Common
 * @package FrostyMedia\MSFeaturedImage
 */
final class Common
{

    public const string OPTION_KEY_PREFIX = 'blog_id_';
    public const string PLACEHOLDER_URL = 'https://placeholdit.com/%s/dddddd/999999?text=%s';
    public const string PLACEHOLDER_TEXT = 'FM';
    public const string DEFAULT_SIZE = 'thumbnail';
    public const string SITES_CLASS = 'ms-featured-image-sites';
    public const string GRID_CLASS = self::SITES_CLASS . '__grid';
    public const string ITEM_CLASS = self::SITES_CLASS . '__item';
    public const string CSS_VAR_COLUMNS = '--ms-featured-image-columns';
    public const string CSS_VAR_COLUMNS_SMALL = '--ms-featured-image-columns-sm';
    public const int MIN_COLUMNS = 1;
    public const int MAX_COLUMNS = 6;
    public const int DEFAULT_COLUMNS = 3;
    public const int SMALL_SCREEN_COLUMNS = 2;

    /**
     * Get the option key for a blog.
     * @param int|string $blog_id
     * @return string
     */
    public static function getOptionKey(int|string $blog_id): string
    {
        return self::OPTION_KEY_PREFIX . $blog_id;
    }

    /**
     * Get the saved featured image attachment ID for a blog (0 when none).
     * @param int|string $blog_id
     * @return int
     */
    public static function getSiteFeaturedImageId(int|string $blog_id): int
    {
        $options = get_site_option(FeaturedImage::OPTION_NAME, []);
        if (!is_array($options)) {
            return 0;
        }

        return absint($options[self::getOptionKey($blog_id)]['id'] ?? 0);
    }

    /**
     * Get the attachment image for a specific blog.
     * @param int|string $blog_id
     * @param string|int[] $size Any registered image size, or an array of width and height.
     * @param bool $image Return the `<img>` HTML (`wp_get_attachment_image`)
     *                    vs. the URL (`wp_get_attachment_image_src`).
     * @return string
     */
    public static function getSiteFeaturedImage(
        int|string $blog_id,
        string|array $size = self::DEFAULT_SIZE,
        bool $image = true
    ): string {
        $image_id = self::getSiteFeaturedImageId($blog_id);
        if ($image_id === 0) {
            return '';
        }

        if ($image) {
            return wp_get_attachment_image($image_id, $size);
        }

        return wp_get_attachment_image_src($image_id, $size)[0] ?? '';
    }

    /**
     * Output the featured image.
     * @param int|string $blog_id
     * @param string|int[] $size
     */
    public static function siteFeaturedImage(int|string $blog_id, string|array $size = self::DEFAULT_SIZE): void
    {
        echo self::getSiteFeaturedImage($blog_id, $size); // phpcs:ignore WordPress.Security.EscapeOutput
    }

    /**
     * Build a placeholder image URL.
     * @param string $dimensions E.g. "50" or "600x400".
     * @param string $text
     * @return string
     */
    public static function getPlaceholderUrl(string $dimensions, string $text = self::PLACEHOLDER_TEXT): string
    {
        return sprintf(self::PLACEHOLDER_URL, $dimensions, rawurlencode($text));
    }

    /**
     * Get the CSS class(es) for each site in the grid (filterable).
     * @return string
     */
    public static function getItemClass(): string
    {
        $classes = (array)apply_filters('ms_featured_image_wrapper_classes', [self::ITEM_CLASS]);

        return implode(' ', array_map(sanitize_html_class(...), $classes));
    }

    /**
     * Clamp a column count to the supported range.
     * @param int $columns
     * @return int
     */
    public static function clampColumns(int $columns): int
    {
        return max(self::MIN_COLUMNS, min(self::MAX_COLUMNS, $columns));
    }

    /**
     * Inline CSS custom properties that set the grid's column counts.
     * @param int $columns
     * @return string
     */
    public static function getGridStyle(int $columns): string
    {
        $columns = self::clampColumns($columns);

        return sprintf(
            '%s:%d;%s:%d;',
            self::CSS_VAR_COLUMNS,
            $columns,
            self::CSS_VAR_COLUMNS_SMALL,
            min($columns, self::SMALL_SCREEN_COLUMNS)
        );
    }
}
