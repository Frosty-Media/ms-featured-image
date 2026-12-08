<?php

declare(strict_types=1);

namespace FrostyMedia\MSFeaturedImage;

use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function generate_block_asset_handle;
use function register_block_type;

/**
 * Class Block
 * @package FrostyMedia\MSFeaturedImage
 */
final class Block extends AbstractHookProvider
{

    public const string NAME = 'frosty-media/ms-featured-image';
    public const int MAX_SITES = 100;
    public const string DEFAULT_SIZE = 'medium';
    public const string PLACEHOLDER_SIZE = '600x400';

    /**
     * The style handle WordPress registers for the block's `style` (shared with the shortcode).
     * @return string
     */
    public static function getStyleHandle(): string
    {
        return generate_block_asset_handle(self::NAME, 'style');
    }

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('init', [$this, 'registerBlock']);
    }

    /**
     * Register the block from `blocks/block.json`.
     */
    protected function registerBlock(): void
    {
        register_block_type($this->getPlugin()->getPath('blocks/'));
    }
}
