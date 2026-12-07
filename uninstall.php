<?php

declare(strict_types=1);

// If uninstall is not called from WordPress, then exit.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_site_option('ms_featured_image');
delete_site_option('ms_featured_image_update');
