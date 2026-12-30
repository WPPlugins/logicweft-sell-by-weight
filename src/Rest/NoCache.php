<?php
/**
 * Keeps page caches and CDNs away from the plugin's REST responses and the weigh list app.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Rest;

use WP_HTTP_Response;
use WP_REST_Request;

/**
 * Besides WordPress's no-cache headers, the signals common caches read (from Bakery's NoCache): `DONOTCACHEPAGE`,
 * `X-LiteSpeed-Cache-Control: no-cache`, `CF-Edge-Cache: no-cache` and `Cache-Control: no-store, private`.
 */
final class NoCache {

	public const REST_NAMESPACE = 'lwwp/v1';

	/**
	 * Headers every app page and REST response of the plugin carries.
	 *
	 * @var array<string, string>
	 */
	public const HEADERS = array(
		'Cache-Control'             => 'no-store, no-cache, must-revalidate, max-age=0, private',
		'X-LiteSpeed-Cache-Control' => 'no-cache',
		'CF-Edge-Cache'             => 'no-cache',
	);

	/**
	 * Hooks the REST headers.
	 */
	public static function register(): void {
		add_filter( 'rest_post_dispatch', array( self::class, 'rest_headers' ), 10, 3 );
	}

	/**
	 * Marks this page request uncacheable and sends the headers.
	 */
	public static function send(): void {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- The caching plugins' shared constant.
		}
		if ( headers_sent() ) {
			return;
		}
		nocache_headers();
		foreach ( self::HEADERS as $name => $value ) {
			header( $name . ': ' . $value );
		}
	}

	/**
	 * Adds the headers to the plugin's REST responses.
	 *
	 * @param mixed           $response Response.
	 * @param mixed           $server   Server.
	 * @param WP_REST_Request $request  Request.
	 * @return mixed
	 */
	public static function rest_headers( $response, $server, $request ) {
		unset( $server );
		if ( $response instanceof WP_HTTP_Response && $request instanceof WP_REST_Request && str_starts_with( $request->get_route(), '/' . self::REST_NAMESPACE . '/' ) ) {
			foreach ( self::HEADERS as $name => $value ) {
				$response->header( $name, $value );
			}
		}
		return $response;
	}
}
