<?php

declare(strict_types=1);

use FrostyMedia\MSFeaturedImage\Shortcode;

if (!($this instanceof Shortcode)) {
    return;
}

/** @var array<int, array{blog_id: int, name: string, url: string, image: string}> $sites */
$sites ??= [];
$classes = (array)apply_filters('ms_featured_image_wrapper_classes', ['col-xs-12', 'col-sm-6', 'col-md-4']);
$class = implode(' ', array_map(sanitize_html_class(...), $classes));

?>
<section class="container-fluid" id="sites">
    <header>
        <h2><?php esc_html_e('Sites in the network', 'ms-featured-image'); ?></h2>
    </header>
    <article>
        <div class="row">
            <?php foreach ($sites as $site) : ?>
                <div class="<?php echo esc_attr($class); ?>">
                    <figure>
                        <figcaption>
                            <a href="<?php echo esc_url($site['url']); ?>" class="animate">
                                <?php echo esc_html($site['name']); ?></a>
                        </figcaption>
                        <?php if ($site['image'] !== '') : ?>
                            <a href="<?php echo esc_url($site['url']); ?>"><img
                                    src="<?php echo esc_url($site['image']); ?>"
                                    alt="<?php echo esc_attr($site['name']); ?>"></a>
                        <?php endif; ?>
                    </figure>
                </div>
            <?php endforeach; ?>
        </div>
    </article>
</section><!-- #sites -->
