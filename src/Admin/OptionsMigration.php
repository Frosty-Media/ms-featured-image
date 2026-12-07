<?php

declare(strict_types=1);

namespace FrostyMedia\MSFeaturedImage\Admin;

use FrostyMedia\MSFeaturedImage\FeaturedImage;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use WP_Screen;
use function attachment_url_to_postid;
use function filter_var;
use function get_site_option;
use function is_array;
use function is_string;
use function is_super_admin;
use function update_site_option;
use const FILTER_VALIDATE_BOOLEAN;

/**
 * One-time migration of pre-v3.4 options (`blog_id_N => url`) to the `url`/`id` array format.
 * Runs on the first network admin screen a super admin loads.
 * @package FrostyMedia\MSFeaturedImage\Admin
 */
final class OptionsMigration extends AbstractHookProvider
{

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('current_screen', [$this, 'maybeScheduleMigration']);
    }

    /**
     * Schedule the migration for `shutdown` on network admin screens.
     * @param WP_Screen $screen
     */
    protected function maybeScheduleMigration(WP_Screen $screen): void
    {
        if (!$screen->in_admin('network') || !is_super_admin() || $this->hasRun()) {
            return;
        }

        $this->addActionOnce('shutdown', [$this, 'migrate'], 10, 0);
    }

    /**
     * Convert legacy string values to `['url' => ..., 'id' => ...]`.
     */
    protected function migrate(): void
    {
        $options = get_site_option(FeaturedImage::OPTION_NAME, []);
        $options = is_array($options) ? $options : [];

        foreach ($options as $option => $value) {
            if (!is_string($value)) {
                continue;
            }
            $options[$option] = [
                'url' => $value,
                'id' => $value !== '' ? attachment_url_to_postid($value) : 0,
            ];
        }

        update_site_option(FeaturedImage::OPTION_NAME, $options);
        update_site_option(FeaturedImage::OPTION_UPDATE, 1);
    }

    /**
     * Whether the migration already ran.
     * @return bool
     */
    private function hasRun(): bool
    {
        return filter_var(get_site_option(FeaturedImage::OPTION_UPDATE), FILTER_VALIDATE_BOOLEAN);
    }
}
