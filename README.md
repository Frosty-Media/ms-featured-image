# Multisite Featured Image

* Contributors: [thefrosty](https://github.com/thefrosty)
* Tags: multisite, multisite-network, featured-image 
* Requires at least: 6.8
* Requires PHP: 8.4
* Tested up to: 7.2.0
* Stable tag: master
* Donate link: [PayPal](https://www.paypal.me/AustinPassy)
* License: GPLv2 or later
* License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds a featured image to each site in a WordPress Multisite Network.

## Description

This plugin can only be Network Activated.
 
## Example Usage

#### Via the block
Add the **Multisite Featured Image** block to any post or page. Choose the number of columns, the image size,
whether to show a placeholder for sites without a featured image, and which sites to show (**Sites to show** panel;
unchecked sites are saved as the `ignoreBlogIds` attribute).

#### Via a shortcode
This will get **all** sites in the network, except the IDs passed to the `ignore-blog-ids`
attribute as a comma separated list. `columns` sets the number of columns on wide screens (1–6, default 3).

```
[multisite-featured-image ignore-blog-ids="1,3,5" columns="4"]
```

#### Via a function
Get the featured image of a specific site in the network. By default, it returns the `<img>` HTML; pass `false` as
the third argument to get the image URL instead.

```php
use function FrostyMedia\MSFeaturedImage\get_site_featured_image;

$url = get_site_featured_image(get_current_blog_id(), 'thumbnail', false);
if ($url !== '') {
    printf('<img src="%s" alt="">', esc_url($url));
}
```

**Or use the method directly:**
```php
use FrostyMedia\MSFeaturedImage\Common;

echo Common::getSiteFeaturedImage(get_current_blog_id(), 'medium');
```

#### Via the REST API
Both endpoints accept an optional `size` (`thumbnail`, `medium`, `large` or `full`) and return
`blog_id`, `name`, `url` and `image` for each public site.

- `GET /wp-json/ms-featured-image/v1/sites?exclude=1,2` (or `/sites/1,2`)
- `GET /wp-json/ms-featured-image/v1/blog/2` (or `/blog?blog_id=2`)

## Filters

- `ms_featured_image_wrapper_classes` — the CSS classes on each site in the shortcode and block grid
  (default `ms-featured-image-sites__item`).
- `ms_featured_image_placeholder_image` — the placeholder `<img>` HTML on the Network Sites screen.

## Installation

- **Release zip:** download `ms-featured-image.zip` from the latest GitHub release; it includes `vendor/`.
- **Composer:** add the repository, then require the package (it installs to `wp-content/plugins` via
  `composer/installers`):
  ```json
  "repositories": [{"type": "vcs", "url": "https://github.com/Frosty-Media/ms-featured-image"}]
  ```
  ```
  composer require frosty-media/ms-featured-image
  ```

## Development

The block has no build step: `blocks/index.js` is plain JavaScript using WordPress' `wp.*` scripts, and
`blocks/style.css` is plain CSS. If you use another `wp.*` package in `index.js`, add its handle to
`blocks/index.asset.php`.

```
composer install && composer phpcs
vendor/bin/plugin-zip.sh # builds build/ms-featured-image.zip from the last commit
```
