<?php

declare(strict_types=1);

namespace FrostyMedia\MSFeaturedImage;

use TheFrosty\WpUtilities\RestApi\Http\RegisterGetRoute;
use WP_Error;
use WP_Http;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
use WP_Site;
use function array_map;
use function esc_html__;
use function explode;
use function get_site;
use function in_array;
use function is_multisite;
use function is_numeric;
use function is_string;
use function rest_ensure_response;

/**
 * Class RestApi
 * @package FrostyMedia\MSFeaturedImage
 */
final class RestApi extends RegisterGetRoute
{

    use AllBlogs;

    public const string PARAM_EXCLUDE = 'exclude';
    public const string PARAM_BLOG_ID = 'blog_id';
    public const string PARAM_SIZE = 'size';
    public const string ROUTE_NAMESPACE = FeaturedImage::PLUGIN_SLUG . '/v1';
    public const array IMAGE_SIZES = ['thumbnail', 'medium', 'large', 'full'];

    /**
     * Register REST API routes (on `rest_api_init`, via RouteService::addHooks()).
     * @param WP_REST_Server $server
     */
    public function initializeRoute(WP_REST_Server $server): void
    {
        $size = [
            'description' => esc_html__('Image size to return.', 'ms-featured-image'),
            'type' => 'string',
            'enum' => self::IMAGE_SIZES,
            'default' => Common::DEFAULT_SIZE,
        ];
        $args = [
            self::ARG_PERMISSION_CALLBACK => '__return_true',
            'args' => [
                self::PARAM_EXCLUDE => [
                    'description' => esc_html__('Comma separated blog IDs to ignore.', 'ms-featured-image'),
                    'type' => 'string',
                    'default' => '',
                ],
                self::PARAM_SIZE => $size,
            ],
        ];

        // /ms-featured-image/v1/sites/?exclude=1,2
        $this->registerRoute(self::ROUTE_NAMESPACE, '/sites', [$this, 'getSites'], $args);
        // /ms-featured-image/v1/sites/1,2
        $this->registerRoute(
            self::ROUTE_NAMESPACE,
            '/sites/(?P<' . self::PARAM_EXCLUDE . '>[\d,]+)',
            [$this, 'getSites'],
            $args
        );

        $args = [
            self::ARG_PERMISSION_CALLBACK => '__return_true',
            'args' => [
                self::PARAM_BLOG_ID => [
                    'description' => esc_html__('Blog ID.', 'ms-featured-image'),
                    'type' => 'integer',
                    'required' => true,
                    'validate_callback' => static fn(mixed $param): bool => is_numeric($param),
                ],
                self::PARAM_SIZE => $size,
            ],
        ];

        // /ms-featured-image/v1/blog/?blog_id=1
        $this->registerRoute(self::ROUTE_NAMESPACE, '/blog', [$this, 'getBlog'], $args);
        // /ms-featured-image/v1/blog/1
        $this->registerRoute(
            self::ROUTE_NAMESPACE,
            '/blog/(?P<' . self::PARAM_BLOG_ID . '>\d+)',
            [$this, 'getBlog'],
            $args
        );
    }

    /**
     * List the public sites in the network.
     * @param WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function getSites(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        if (!is_multisite()) {
            return $this->notMultisiteError();
        }

        $exclude = $request->get_param(self::PARAM_EXCLUDE);
        $size = $this->getSize($request);
        $sites = $this->getAllBlogs(is_string($exclude) && $exclude !== '' ? explode(',', $exclude) : []);

        return rest_ensure_response(
            array_map(fn(WP_Site $site): array => $this->getSiteData($site, $size), $sites)
        );
    }

    /**
     * Get a single public site.
     * @param WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function getBlog(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        if (!is_multisite()) {
            return $this->notMultisiteError();
        }

        $site = get_site((int)$request->get_param(self::PARAM_BLOG_ID));
        if (
            !$site instanceof WP_Site ||
            $site->public !== '1' ||
            $site->archived === '1' ||
            $site->deleted === '1' ||
            $site->spam === '1'
        ) {
            return new WP_Error(
                'site_not_found',
                esc_html__('Site not found.', 'ms-featured-image'),
                ['status' => WP_Http::NOT_FOUND]
            );
        }

        return rest_ensure_response($this->getSiteData($site, $this->getSize($request)));
    }

    /**
     * Get the requested (validated) image size.
     * @param WP_REST_Request $request
     * @return string
     */
    private function getSize(WP_REST_Request $request): string
    {
        $size = $request->get_param(self::PARAM_SIZE);

        return in_array($size, self::IMAGE_SIZES, true) ? $size : Common::DEFAULT_SIZE;
    }

    /**
     * @return WP_Error
     */
    private function notMultisiteError(): WP_Error
    {
        return new WP_Error(
            'multisite_not_enabled',
            esc_html__('Multisite not enabled.', 'ms-featured-image'),
            ['status' => WP_Http::NOT_ACCEPTABLE]
        );
    }
}
