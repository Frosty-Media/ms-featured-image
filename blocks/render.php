<?php
/**
 * Server-side render for the Multisite Featured Image block.
 * @see https://github.com/WordPress/gutenberg/blob/trunk/docs/reference-guides/block-api/block-metadata.md#render
 * @var array $attributes
 */

declare(strict_types=1);

use FrostyMedia\MSFeaturedImage\AllBlogs;
use FrostyMedia\MSFeaturedImage\Block;
use FrostyMedia\MSFeaturedImage\Common;
use FrostyMedia\MSFeaturedImage\RestApi;

$attributes ??= [];
$columns = Common::clampColumns((int)($attributes['columns'] ?? Common::DEFAULT_COLUMNS));
$show_placeholder = (bool)($attributes['showPlaceholder'] ?? true);
$ignore_blog_ids = (array)($attributes['ignoreBlogIds'] ?? []);
$size = in_array($attributes['size'] ?? null, RestApi::IMAGE_SIZES, true) ? $attributes['size'] : Block::DEFAULT_SIZE;

$all_blogs = new class {
    use AllBlogs;
};
$blogs = $all_blogs->getAllBlogs($ignore_blog_ids, ['number' => Block::MAX_SITES]);

if ($blogs === []) {
    printf(
        '<div class="%s__empty">%s</div>',
        esc_attr(Common::SITES_CLASS),
        esc_html__('No sites found in the multisite network.', 'ms-featured-image')
    );
    return;
}

$sites = [];
foreach ($blogs as $blog) {
    $site = $all_blogs->getSiteData($blog, $size);
    if ($site['image'] === '' && $show_placeholder) {
        $site['image'] = Common::getPlaceholderUrl(Block::PLACEHOLDER_SIZE, $site['name']);
    }
    $sites[] = $site;
}

// phpcs:ignore SlevomatCodingStandard.Variables.UnusedVariable.UnusedVariable -- Read by the included views/sites.php.
$section_attributes = get_block_wrapper_attributes([
    'class' => Common::SITES_CLASS,
    'style' => Common::getGridStyle($columns),
]);

include dirname(__DIR__) . '/views/sites.php';
