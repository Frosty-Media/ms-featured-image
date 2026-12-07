<?php

declare(strict_types=1);

namespace FrostyMedia\MSFeaturedImage;

/**
 * Get the attachment image for a specific blog.
 * @param int $blog_id
 * @param string|int[] $size Any registered image size (defaults to 'thumbnail'), or an array of width and height.
 * @param bool $image Return the `<img>` HTML (`wp_get_attachment_image`) vs. the URL (`wp_get_attachment_image_src`).
 * @return string
 */
function get_site_featured_image(int $blog_id, string|array $size = Common::DEFAULT_SIZE, bool $image = true): string
{
    return Common::getSiteFeaturedImage($blog_id, $size, $image);
}

/**
 * Output the attachment image for a specific blog.
 * @param int $blog_id
 * @param string|int[] $size Any registered image size (defaults to 'thumbnail'), or an array of width and height.
 */
function site_featured_image(int $blog_id, string|array $size = Common::DEFAULT_SIZE): void
{
    Common::siteFeaturedImage($blog_id, $size);
}
