<?php

declare(strict_types=1);

namespace FrostyMedia\MSFeaturedImage\Admin;

use FrostyMedia\MSFeaturedImage\Common;
use FrostyMedia\MSFeaturedImage\FeaturedImage;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function absint;
use function add_query_arg;
use function add_settings_field;
use function add_settings_section;
use function do_settings_sections;
use function esc_attr;
use function esc_attr__;
use function esc_url;
use function get_site_option;
use function is_array;
use function method_exists;
use function network_admin_url;
use function printf;
use function sprintf;
use function submit_button;
use function ucfirst;
use function wp_create_nonce;
use function wp_enqueue_media;
use function wp_get_attachment_image;
use function wp_kses_post;
use function wp_parse_args;

/**
 * Class SettingsAPI
 * @package FrostyMedia\MSFeaturedImage\Admin
 */
final class SettingsAPI extends AbstractHookProvider
{

    public const string NONCE_KEY = '_msfi_nonce';
    public const string FIELD_TEXT = 'text';
    public const string FIELD_FILE = 'file';
    private const string CALLBACK_PREFIX = 'callback';

    private string $settings_page_hook = '';

    /** @var array<int, array{id: string, title: string}> $settings_sections */
    private array $settings_sections = [];

    /** @var array<string, array<int, array>> $settings_fields */
    private array $settings_fields = [];

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('admin_enqueue_scripts', [$this, 'adminEnqueueScripts']);
    }

    /**
     * @param string $page_slug
     */
    public function setSettingsPageHook(string $page_slug): void
    {
        $this->settings_page_hook = sprintf('settings_page_%s', $page_slug);
    }

    /**
     * @return string
     */
    public function getSettingsPageHook(): string
    {
        return $this->settings_page_hook;
    }

    /**
     * Set settings sections.
     * @param array $sections
     */
    public function setSections(array $sections): void
    {
        $this->settings_sections = $sections;
    }

    /**
     * Add a single section.
     * @param array{id: string, title: string} $section
     */
    public function addSection(array $section): void
    {
        $this->settings_sections[] = $section;
    }

    /**
     * Set settings fields.
     * @param array $fields
     */
    public function setFields(array $fields): void
    {
        $this->settings_fields = $fields;
    }

    /**
     * Add a single field to a section.
     * @param string $section
     * @param array $field
     */
    public function addField(string $section, array $field): void
    {
        $this->settings_fields[$section][] = wp_parse_args($field, [
            'name' => '',
            'label' => '',
            'desc' => '',
            'type' => self::FIELD_TEXT,
        ]);
    }

    /**
     * Register the settings sections and fields with WordPress.
     */
    public function adminInit(): void
    {
        foreach ($this->settings_sections as $section) {
            add_settings_section($section['id'], $section['title'], '__return_false', $section['id']);
        }

        foreach ($this->settings_fields as $section => $fields) {
            foreach ($fields as $option) {
                $callback = [$this, self::CALLBACK_PREFIX . ucfirst($option['type'] ?? self::FIELD_TEXT)];
                if (!method_exists($this, $callback[1])) {
                    $callback = [$this, self::CALLBACK_PREFIX . ucfirst(self::FIELD_TEXT)];
                }
                add_settings_field(
                    $section . '[' . $option['name'] . ']',
                    $option['label'],
                    $callback,
                    $section,
                    $section,
                    [
                        'id' => $option['name'],
                        'desc' => $option['desc'] ?? '',
                        'label_for' => $section . '[' . $option['name'] . ']',
                        'name' => $option['label'],
                        'section' => $section,
                        'size' => $option['size'] ?? 'regular',
                        'std' => $option['default'] ?? '',
                    ]
                );
            }
        }
    }

    /**
     * Displays a text field (with the hidden attachment ID) for a settings field.
     * @param array $args
     */
    public function callbackText(array $args): void
    {
        $value = $this->getOption($args['id'], $args['section']);

        if (!empty($args['desc'])) {
            printf('<span class="description">%s</span><br>', wp_kses_post($args['desc']));
        }

        printf(
            '<input type="text" class="%1$s-text" id="%2$s[%3$s]" name="%2$s[%3$s][url]" value="%4$s">',
            esc_attr($args['size']),
            esc_attr($args['section']),
            esc_attr($args['id']),
            esc_url($value['url'] ?? '')
        );
        printf(
            '<input type="hidden" name="%1$s[%2$s][id]" value="%3$s">',
            esc_attr($args['section']),
            esc_attr($args['id']),
            esc_attr((string)absint($value['id'] ?? 0))
        );
    }

    /**
     * Displays a media upload field for a settings field.
     * @param array $args
     */
    public function callbackFile(array $args): void
    {
        $value = $this->getOption($args['id'], $args['section']);
        $id = $args['section'] . '[' . $args['id'] . ']';
        $desc = $args['desc'] ?? '';
        $args['desc'] = '';

        echo '<div class="alignone clear">';
        echo $this->getTheImage(absint($value['id'] ?? 0)); // phpcs:ignore WordPress.Security.EscapeOutput
        echo '<div class="alignleft" style="margin-left: 25px">';
        $this->callbackText($args);
        printf(
            '<input type="button" class="button wpsf-browse" id="%1$s_button" value="%2$s" aria-describedby="%1$s_desc">',
            esc_attr($id),
            esc_attr__('Browse', 'ms-featured-image')
        );
        printf(
            '<input type="button" class="button wpsf-clear" id="%1$s_button_clear" value="%2$s" aria-describedby="%1$s_desc">',
            esc_attr($id),
            esc_attr__('Clear', 'ms-featured-image')
        );
        if ($desc !== '') {
            printf('<br><span class="description" id="%s_desc">%s</span>', esc_attr($id), wp_kses_post($desc));
        }
        echo '</div></div>';
    }

    /**
     * Get the value of a settings field.
     * @param string $option Settings field name.
     * @param string $section The section name this field belongs to.
     * @return array{url?: string, id?: int}
     */
    public function getOption(string $option, string $section): array
    {
        $options = get_site_option($section, []);
        $value = is_array($options) ? ($options[$option] ?? []) : [];

        return is_array($value) ? $value : [];
    }

    /**
     * Show the section settings forms (one form per section).
     */
    public function showForms(): void
    {
        $action = add_query_arg(
            [
                'page' => FeaturedImage::PLUGIN_SLUG,
                'action' => FeaturedImage::PLUGIN_SLUG,
                self::NONCE_KEY => wp_create_nonce(FeaturedImage::PLUGIN_SLUG),
            ],
            network_admin_url('settings.php')
        );
        ?>
        <div class="metabox-holder">
            <div class="postbox">
                <?php foreach ($this->settings_sections as $form) : ?>
                    <div id="<?php echo esc_attr($form['id']); ?>" class="group inside">
                        <form method="post" action="<?php echo esc_url($action); ?>">
                            <?php do_settings_sections($form['id']); ?>
                            <div style="padding-left: 10px">
                                <?php submit_button(null, 'primary', FeaturedImage::SUBMIT); ?>
                            </div>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Enqueue the media library on our settings page.
     * @param string $hook
     */
    protected function adminEnqueueScripts(string $hook): void
    {
        if ($hook !== $this->getSettingsPageHook()) {
            return;
        }

        wp_enqueue_media();
    }

    /**
     * Get the attachment thumbnail (or a placeholder).
     * @param int $image_id
     * @return string
     */
    private function getTheImage(int $image_id): string
    {
        $size = FeaturedImageAdmin::COLUMN_IMAGE_SIZE;
        if ($image_id > 0) {
            return '<div class="alignleft">' . wp_get_attachment_image($image_id, [$size, $size]) . '</div>';
        }

        return sprintf(
            '<div class="alignleft"><img src="%s" alt="%s"></div>',
            esc_url(Common::getPlaceholderUrl((string)$size)),
            esc_attr__('Placeholder', 'ms-featured-image')
        );
    }
}
