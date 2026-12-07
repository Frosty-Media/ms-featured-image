<?php

declare(strict_types=1);

use FrostyMedia\MSFeaturedImage\Admin\FeaturedImageAdmin;

if (!($this instanceof FeaturedImageAdmin)) {
    return;
}

?>
<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    <?php $this->getSettingsApi()->showForms(); ?>
</div>
