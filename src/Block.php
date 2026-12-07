<?php

declare(strict_types=1);

namespace FrostyMedia\MSFeaturedImage;

use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function register_block_type;

/**
 * Class Block
 * @package FrostyMedia\MSFeaturedImage
 */
final class Block extends AbstractHookProvider
{

    public const int MAX_SITES = 100;
    public const int DEFAULT_COLUMNS = 3;
    public const string DEFAULT_SIZE = 'medium';
    public const string PLACEHOLDER_SIZE = '600x400';

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('init', [$this, 'registerBlock']);
    }

    /**
     * Register block(s) from `blocks/block.json`.
     */
    protected function registerBlock(): void
    {
        register_block_type($this->getPlugin()->getPath('blocks/'));
    }
}
