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
$columns = max(1, (int)($attributes['columns'] ?? Block::DEFAULT_COLUMNS));
$show_placeholder = (bool)($attributes['showPlaceholder'] ?? true);
$size = in_array($attributes['size'] ?? null, RestApi::IMAGE_SIZES, true) ? $attributes['size'] : Block::DEFAULT_SIZE;

$all_blogs = new class {
    use AllBlogs;
};
$sites = $all_blogs->getBlogSites(['number' => Block::MAX_SITES]);

if ($sites === []) {
    printf(
        '<div class="multisite-grid-error">%s</div>',
        esc_html__('No sites found in the multisite network.', 'ms-featured-image')
    );
    return;
}

$classes = (array)apply_filters('ms_featured_image_wrapper_classes', ['col-xs-12', 'col-sm-6', 'col-md-4']);
$class = implode(' ', array_map(sanitize_html_class(...), $classes));

?>
<section <?php echo get_block_wrapper_attributes(['class' => 'container-fluid multisite-grid-columns-' . $columns]); ?>>
    <header>
        <h2><?php esc_html_e('Sites in the network', 'ms-featured-image'); ?></h2>
    </header>
    <article>
        <div class="row">
            <?php
            foreach ($sites as $blog) :
                $site = $all_blogs->getSiteData($blog, $size);
                $image = $site['image'];
                if ($image === '' && $show_placeholder) {
                    $image = Common::getPlaceholderUrl(Block::PLACEHOLDER_SIZE, $site['name']);
                }
                ?>
                <div class="<?php echo esc_attr($class); ?>">
                    <figure>
                        <figcaption>
                            <a href="<?php echo esc_url($site['url']); ?>" class="animate">
                                <?php echo esc_html($site['name']); ?></a>
                        </figcaption>
                        <?php if ($image !== '') : ?>
                            <a href="<?php echo esc_url($site['url']); ?>">
                                <img src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr($site['name']); ?>">
                            </a>
                        <?php endif; ?>
                    </figure>
                </div>
            <?php endforeach; ?>
        </div>
    </article>
</section>
