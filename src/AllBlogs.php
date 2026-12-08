<?php

declare(strict_types=1);

namespace FrostyMedia\MSFeaturedImage;

use WP_Site;
use function absint;
use function array_filter;
use function array_map;
use function array_values;
use function get_blog_option;
use function get_network;
use function get_site_option;
use function get_site_url;
use function get_sites;
use function is_string;
use function ucfirst;
use function wp_parse_args;

/**
 * Trait AllBlogs
 * @package FrostyMedia\MSFeaturedImage
 */
trait AllBlogs
{

    /**
     * Get the public, non-archived, non-spam, non-deleted sites in the network.
     * @param array $args Arguments for `get_sites()`.
     * @return WP_Site[]
     */
    public function getBlogSites(array $args = []): array
    {
        $defaults = [
            'public' => 1,
            'archived' => 0,
            'spam' => 0,
            'deleted' => 0,
        ];

        return get_sites(wp_parse_args($args, $defaults));
    }

    /**
     * Get all blogs in the network.
     * @param array $ignore_blog_ids The blog IDs to ignore.
     * @param array $args Additional arguments for `get_sites()`.
     * @return WP_Site[]
     */
    public function getAllBlogs(array $ignore_blog_ids = [], array $args = []): array
    {
        $ignore_blog_ids = array_values(array_filter(array_map(absint(...), $ignore_blog_ids)));
        if ($ignore_blog_ids !== []) {
            $args['site__not_in'] = $ignore_blog_ids;
        }

        return $this->getBlogSites($args);
    }

    /**
     * Get the network name.
     * @return string
     */
    public function getNetworkName(): string
    {
        $site_name = get_site_option('site_name');
        if (is_string($site_name) && $site_name !== '') {
            return $site_name;
        }

        return ucfirst((string)get_network()?->domain);
    }

    /**
     * Get a blog's name (the `blogname` option).
     * @param int $blog_id
     * @return string
     */
    public function getBlogName(int $blog_id): string
    {
        return (string)get_blog_option($blog_id, 'blogname', '');
    }

    /**
     * Get the public data for a site used by the shortcode, block & REST API.
     * @param WP_Site $site
     * @param string $size
     * @return array{blog_id: int, name: string, url: string, image: string}
     */
    public function getSiteData(WP_Site $site, string $size = Common::DEFAULT_SIZE): array
    {
        $blog_id = (int)$site->blog_id;

        return [
            'blog_id' => $blog_id,
            'name' => $this->getBlogName($blog_id),
            'url' => get_site_url($blog_id),
            'image' => Common::getSiteFeaturedImage($blog_id, $size, false),
        ];
    }
}
