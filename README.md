# Multisite Featured Image

* Contributors: [thefrosty](https://github.com/thefrosty)
* Tags: plugin, wordpress, multisite, multisite-network, featured-image 
* Requires at least: 6.8
* Requires PHP: 8.4
* Tested up to: 6.9.0
* Stable tag: master
* Donate link: [PayPal](https://www.paypal.me/AustinPassy)
* License: GPLv2 or later
* License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds a featured image to each site in a WordPress Multisite Network.

## Description

This plugin can only be Network Activated.

To stay up to date with this plugin, I suggest installing [GitHub Updater](https://github.com/afragen/github-updater)
 
## Example Usage

#### Via the block
Add the **Multisite Featured Image** block to any post or page. Choose the number of columns, the image size and
whether to show a placeholder for sites without a featured image.

#### Via a shortcode
This will get **all** sites in the network, except the IDs passed to the `ignore-blog-ids`
attribute as a comma separated list.

```
[multisite-featured-image ignore-blog-ids="1,3,5"]
```

#### Via a function
Get the featured image of a specific site in the network. By default it returns the `<img>` HTML; pass `false` as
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

- `ms_featured_image_wrapper_classes` — the column classes used by the shortcode and block.
- `ms_featured_image_placeholder_image` — the placeholder `<img>` HTML on the Network Sites screen.

## Development

```
composer install && composer phpcs
npm install && npm run build
```

The plugin depends on [thefrosty/wp-utilities](https://github.com/thefrosty/wp-utilities), so run `composer install`
when installing from source. Release zips already include the `vendor/` directory.

```
npm run plugin-zip
```
