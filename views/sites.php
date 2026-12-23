<?php
/**
 * Grid of network sites, shared by the shortcode and the block.
 * @var array<int, array{blog_id: int, name: string, url: string, image: string}> $sites
 * @var string $section_attributes Pre-escaped HTML attributes for the wrapping <section>.
 */

declare(strict_types=1);

use FrostyMedia\MSFeaturedImage\Common;

$sites ??= [];
$section_attributes ??= sprintf('class="%s"', esc_attr(Common::SITES_CLASS));
$item_class = Common::getItemClass();

?>
<section <?php echo $section_attributes; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
    <header>
        <h2><?php esc_html_e('Sites in the network', 'ms-featured-image'); ?></h2>
    </header>
    <div class="<?php echo esc_attr(Common::GRID_CLASS); ?>">
        <?php foreach ($sites as $site) : ?>
            <div class="<?php echo esc_attr($item_class); ?>">
                <figure>
                    <figcaption>
                        <a href="<?php echo esc_url($site['url']); ?>"><?php echo esc_html($site['name']); ?></a>
                    </figcaption>
                    <?php if ($site['image'] !== '') : ?>
                        <?php // The same link as above, so it's only for the mouse. ?>
                        <a href="<?php echo esc_url($site['url']); ?>" aria-hidden="true" tabindex="-1">
                            <img src="<?php echo esc_url($site['image']); ?>" alt="">
                        </a>
                    <?php endif; ?>
                </figure>
            </div>
        <?php endforeach; ?>
    </div>
</section>
