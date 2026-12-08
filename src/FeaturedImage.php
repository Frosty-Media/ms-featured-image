<?php

declare(strict_types=1);

namespace FrostyMedia\MSFeaturedImage;

/**
 * Plugin-wide constants.
 * @package FrostyMedia\MSFeaturedImage
 */
final class FeaturedImage
{

    public const string VERSION = '4.0.0';
    public const string OPTION_NAME = 'ms_featured_image';
    public const string OPTION_UPDATE = self::OPTION_NAME . '_update';
    public const string PLUGIN_SLUG = 'ms-featured-image';
    public const string SUBMIT = self::PLUGIN_SLUG . '_submit';
    public const string GITHUB_REPOSITORY = 'Frosty-Media/ms-featured-image';
}
