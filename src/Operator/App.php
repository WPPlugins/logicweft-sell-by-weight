<?php
/**
 * The weigh list app on the shared library's shell.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Operator;

use Automattic\WooCommerce\Utilities\OrderUtil;
use LogicWeft\SellByWeight\Install\Roles;
use LogicWeft\SellByWeight\Rest\NoCache;
use LogicWeft\SellByWeight\Settings\Settings;
use LogicWeft\SellByWeight\Weighing\Queue;
use LogicWeft\SellByWeight\Vendor\WcOpsCore\Assets\ViteManifest;
use LogicWeft\SellByWeight\Vendor\WcOpsCore\Operator\AppDefinition;
use LogicWeft\SellByWeight\Vendor\WcOpsCore\Operator\ManifestData;
use LogicWeft\SellByWeight\Vendor\WcOpsCore\Operator\ManifestEndpoint;
use LogicWeft\SellByWeight\Vendor\WcOpsCore\Operator\OperatorApp;
use LogicWeft\SellByWeight\Vendor\WcOpsCore\Operator\ShellStrings;

/**
 * `/{app_slug}/` (default `/weigh-list/`): the staff app (ADR-005). wc-ops-core serves the shell, the sign-in and staff
 * gate, the service worker and the manifest; this class gives it the plugin's names, words, screens and config, and
 * its own shell template, which adds the `LwwpOps` panel registry.
 */
final class App {

	public const CONFIG_GLOBAL = 'LWWP_OPERATOR';

	public const ROOT_ID = 'lwwp-operator';

	/**
	 * Surface colour of the splash screen (apps/ui tokens `--lwwp-surface`).
	 */
	private const BACKGROUND_COLOR = '#faf7f2';

	/**
	 * Brand colour (apps/ui tokens `--lwwp-brand`).
	 */
	private const BRAND_COLOR = '#1e6b4f';

	/**
	 * The app, once built.
	 *
	 * @var OperatorApp|null
	 */
	private static ?OperatorApp $app = null;

	/**
	 * Hooks the shell, the manifest route, the panels bundle and the no-cache rules.
	 */
	public static function register(): void {
		self::app()->register();
		add_action( 'rest_api_init', array( self::class, 'register_routes' ) );
		add_action( 'template_redirect', array( self::class, 'mark_no_cache' ), -1 );
		add_action( 'lwwp_operator_enqueue', array( Registry::class, 'enqueue_panels' ) );
		add_filter( 'lwwp_app_slug', 'sanitize_title', 10 );
	}

	/**
	 * The shared library's app.
	 */
	public static function app(): OperatorApp {
		if ( null === self::$app ) {
			self::$app = new OperatorApp( self::definition() );
		}
		return self::$app;
	}

	/**
	 * The app definition.
	 */
	public static function definition(): AppDefinition {
		return new AppDefinition(
			prefix: 'lwwp',
			rest_namespace: NoCache::REST_NAMESPACE,
			slug: array( self::class, 'slug' )( ... ),
			staff_capabilities: array( Roles::CAP_WEIGH ),
			assets: self::assets(),
			version: LWWP_VERSION,
			config_global: self::CONFIG_GLOBAL,
			config: array( self::class, 'config' )( ... ),
			manifest: array( self::class, 'manifest' )( ... ),
			strings: array( self::class, 'strings' )( ... ),
			screens: array( Screens::class, 'register' )( ... ),
			root_id: self::ROOT_ID,
			body_class: 'lwwp-operator-page',
			template: LWWP_PATH . 'templates/operator/shell.php',
		);
	}

	/**
	 * The built app (assets/operator).
	 */
	public static function assets(): ViteManifest {
		// A developer's Vite server, only on a local development site.
		$dev = 'local' === wp_get_environment_type() && defined( 'LWWP_VITE_DEV' ) && is_string( LWWP_VITE_DEV ) ? LWWP_VITE_DEV : null;
		return new ViteManifest( LWWP_PATH . 'assets/', LWWP_URL . 'assets/', $dev );
	}

	/**
	 * The app's URL slug: the `app_slug` setting, filterable.
	 */
	public static function slug(): string {
		/**
		 * The weigh list app's URL slug (default from the `app_slug` setting, "weigh-list"). The plugin sanitizes it at
		 * priority 10.
		 *
		 * @since 1.0.0
		 * @param string $slug Slug.
		 */
		$slug = (string) apply_filters( 'lwwp_app_slug', Settings::get( Settings::APP_SLUG ) ); // Hooks::APP_SLUG.
		return '' === $slug ? 'weigh-list' : $slug;
	}

	/**
	 * The app's URL.
	 */
	public static function url(): string {
		return self::app()->app_url();
	}

	/**
	 * Tells page caches to leave the app alone.
	 */
	public static function mark_no_cache(): void {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		$app  = untrailingslashit( self::app()->app_path() );
		if ( '' !== (string) get_query_var( self::app()->query_var() ) || $path === $app || str_starts_with( $path, $app . '/' ) ) {
			NoCache::send();
		}
	}

	/**
	 * The plugin's config keys.
	 *
	 * @return array<string, mixed>
	 */
	public static function config(): array {
		$user = wp_get_current_user();
		return array(
			'user'           => array(
				'id'   => $user->ID,
				'name' => $user->display_name,
				'role' => self::role_label(),
			),
			'caps'           => array_values( array_filter( Roles::capabilities(), static fn( string $cap ): bool => current_user_can( $cap ) ) ),
			'logoutUrl'      => wp_specialchars_decode( wp_logout_url( self::app()->app_url() ) ), // wp_logout_url() returns it HTML-escaped; the config is JSON.
			'ordersUrl'      => current_user_can( 'edit_shop_orders' ) ? self::orders_url() : null,
			'settingsUrl'    => current_user_can( 'manage_woocommerce' ) ? admin_url( 'admin.php?page=wc-settings&tab=products&section=lwwp' ) : null,
			'locale'         => str_replace( '_', '-', get_user_locale() ),
			'today'          => Queue::today(),
			'decimalPoint'   => wc_get_price_decimal_separator(),
			'pollMs'         => 30000,
			'registryGlobal' => Registry::JS_GLOBAL,
			'strings'        => Words::all(),
		);
	}

	/**
	 * WooCommerce's orders list in wp-admin, on either order storage.
	 */
	public static function orders_url(): string {
		$hpos = class_exists( OrderUtil::class ) && OrderUtil::custom_orders_table_usage_is_enabled();
		return admin_url( $hpos ? 'admin.php?page=wc-orders' : 'edit.php?post_type=shop_order' );
	}

	/**
	 * The user's role in words.
	 */
	public static function role_label(): string {
		$user  = wp_get_current_user();
		$roles = wp_roles();
		foreach ( $user->roles as $role ) {
			if ( isset( $roles->role_names[ $role ] ) ) {
				return translate_user_role( $roles->role_names[ $role ] );
			}
		}
		return '';
	}

	/**
	 * Manifest names, colours and icons.
	 */
	public static function manifest(): ManifestData {
		$icons = LWWP_URL . 'assets/operator/';
		return new ManifestData(
			name: __( 'Weigh list', 'logicweft-sell-by-weight' ),
			short_name: __( 'Weigh list', 'logicweft-sell-by-weight' ),
			theme_color: self::BRAND_COLOR,
			background_color: self::BACKGROUND_COLOR,
			icons: array(
				array(
					'src'   => $icons . 'icon-192.png',
					'sizes' => '192x192',
					'type'  => 'image/png',
				),
				array(
					'src'     => $icons . 'icon-512.png',
					'sizes'   => '512x512',
					'type'    => 'image/png',
					'purpose' => 'any maskable',
				),
			),
		);
	}

	/**
	 * The shell's words, in the user's locale.
	 */
	public static function strings(): ShellStrings {
		return new ShellStrings(
			title: __( 'Weigh list', 'logicweft-sell-by-weight' ),
			needs_javascript: __( 'Turn on JavaScript to use the weigh list.', 'logicweft-sell-by-weight' ),
			not_built: __( 'The weigh list app is not built. Run pnpm build.', 'logicweft-sell-by-weight' ),
			forbidden_title: __( 'No access to the weigh list', 'logicweft-sell-by-weight' ),
			forbidden_text: __( 'Your account cannot weigh orders. Ask the shop owner to give you the Weighing staff role.', 'logicweft-sell-by-weight' ),
			forbidden_link: __( 'Log in as someone else', 'logicweft-sell-by-weight' ),
		);
	}

	/**
	 * `GET lwwp/v1/public/manifest`: public, as browsers fetch a manifest without credentials.
	 */
	public static function register_routes(): void {
		$endpoint = new ManifestEndpoint( self::app() );
		register_rest_route(
			NoCache::REST_NAMESPACE,
			'/public/manifest',
			array(
				'methods'             => 'GET',
				'callback'            => array( $endpoint, 'respond' ),
				'permission_callback' => '__return_true',
				'args'                => ManifestEndpoint::args(),
			)
		);
	}
}
