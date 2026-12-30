<?php
/**
 * Minimum versions.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight;

/**
 * Checks PHP, WordPress and WooCommerce before the plugin boots. When something is missing the plugin does
 * nothing but show one notice saying what, on the Plugins screen only, to users who can activate plugins. The
 * notice can be dismissed, and stays dismissed for that user until one of the three versions changes
 * (guideline 11: nothing on the dashboard, nothing that comes back on a schedule).
 */
final class Requirements {

	public const PHP = '8.1';
	public const WP  = '6.6';
	public const WC  = '9.5';

	/**
	 * User meta holding the key of the versions the user dismissed the notice for.
	 */
	public const DISMISSED_META = 'lwwp_requirements_dismissed';

	/**
	 * The admin-ajax action that records a dismissal.
	 */
	public const DISMISS_ACTION = 'lwwp_dismiss_requirements';

	/**
	 * What is missing, as codes: "php", "wp", "wc" (not active) or "wc_version". Empty when everything is met.
	 * No WordPress calls, so it can run at plugins_loaded, before translations may be loaded.
	 *
	 * @param string      $php PHP version.
	 * @param string      $wp  WordPress version.
	 * @param string|null $wc  WooCommerce version, null when WooCommerce is not active.
	 * @return list<string>
	 */
	public static function codes( string $php, string $wp, ?string $wc ): array {
		$codes = array();
		if ( version_compare( $php, self::PHP, '<' ) ) {
			$codes[] = 'php';
		}
		if ( version_compare( $wp, self::WP, '<' ) ) {
			$codes[] = 'wp';
		}
		if ( null === $wc ) {
			$codes[] = 'wc';
		} elseif ( version_compare( $wc, self::WC, '<' ) ) {
			$codes[] = 'wc_version';
		}
		return $codes;
	}

	/**
	 * What is missing, as translated sentences; empty when everything is met. Called from the notice, after init.
	 *
	 * @param string      $php PHP version.
	 * @param string      $wp  WordPress version.
	 * @param string|null $wc  WooCommerce version, null when WooCommerce is not active.
	 * @return string[]
	 */
	public static function missing( string $php, string $wp, ?string $wc ): array {
		$missing = array();
		foreach ( self::codes( $php, $wp, $wc ) as $code ) {
			switch ( $code ) {
				case 'php':
					/* translators: 1: required PHP version, 2: running PHP version. */
					$missing[] = sprintf( __( 'LogicWeft Sell by Weight needs PHP %1$s or later; this site runs %2$s.', 'logicweft-sell-by-weight' ), self::PHP, $php );
					break;
				case 'wp':
					/* translators: 1: required WordPress version, 2: running WordPress version. */
					$missing[] = sprintf( __( 'LogicWeft Sell by Weight needs WordPress %1$s or later; this site runs %2$s.', 'logicweft-sell-by-weight' ), self::WP, $wp );
					break;
				case 'wc':
					$missing[] = __( 'LogicWeft Sell by Weight needs WooCommerce. Install and activate WooCommerce.', 'logicweft-sell-by-weight' );
					break;
				default:
					/* translators: 1: required WooCommerce version, 2: running WooCommerce version. */
					$missing[] = sprintf( __( 'LogicWeft Sell by Weight needs WooCommerce %1$s or later; this site runs %2$s.', 'logicweft-sell-by-weight' ), self::WC, (string) $wc );
			}
		}
		return $missing;
	}

	/**
	 * A key for one set of versions. A dismissal is stored against it, so the notice stays away while nothing
	 * changes and comes back once when a version does, with the new state of affairs.
	 *
	 * @param string      $php PHP version.
	 * @param string      $wp  WordPress version.
	 * @param string|null $wc  WooCommerce version, null when WooCommerce is not active.
	 */
	public static function key( string $php, string $wp, ?string $wc ): string {
		return substr( md5( $php . '|' . $wp . '|' . ( $wc ?? 'none' ) ), 0, 12 );
	}

	/**
	 * Whether this site meets them; when not, hooks the one notice and its dismissal. Nothing is translated here:
	 * this runs at plugins_loaded, and the sentences are built when the notice prints, after init.
	 */
	public static function met(): bool {
		$php = PHP_VERSION;
		$wp  = (string) get_bloginfo( 'version' );
		$wc  = defined( 'WC_VERSION' ) ? (string) WC_VERSION : null;

		if ( array() === self::codes( $php, $wp, $wc ) ) {
			return true;
		}
		$key = self::key( $php, $wp, $wc );
		add_action(
			'admin_enqueue_scripts',
			static function () use ( $key ): void {
				self::enqueue_dismiss( $key );
			}
		);
		add_action(
			'admin_notices',
			static function () use ( $php, $wp, $wc, $key ): void {
				self::notice( self::missing( $php, $wp, $wc ), $key );
			}
		);
		add_action( 'wp_ajax_' . self::DISMISS_ACTION, array( self::class, 'dismiss' ) );
		return false;
	}

	/**
	 * Whether the notice shows for the current user on the current screen: the Plugins screen, a user who can
	 * activate plugins, and no dismissal stored for these versions.
	 *
	 * @param string $key Requirements::key() of the running versions.
	 */
	private static function shows( string $key ): bool {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return false;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( null === $screen || 'plugins' !== $screen->id ) {
			return false;
		}
		$dismissed = (string) get_user_meta( get_current_user_id(), self::DISMISSED_META, true );
		return $key !== $dismissed;
	}

	/**
	 * The notice.
	 *
	 * @param string[] $missing Requirements::missing().
	 * @param string   $key     Requirements::key() of the running versions.
	 */
	private static function notice( array $missing, string $key ): void {
		if ( ! self::shows( $key ) ) {
			return;
		}
		wp_admin_notice(
			implode( ' ', array_map( 'esc_html', $missing ) ),
			array(
				'type'        => 'error',
				'dismissible' => true,
				'id'          => 'lwwp-requirements',
				'attributes'  => array(
					'data-lwwp-key'   => $key,
					'data-lwwp-nonce' => wp_create_nonce( self::DISMISS_ACTION ),
				),
			)
		);
	}

	/**
	 * The script that records a click on the notice's dismiss button, added to WordPress's own admin script.
	 *
	 * @param string $key Requirements::key() of the running versions.
	 */
	private static function enqueue_dismiss( string $key ): void {
		if ( ! self::shows( $key ) ) {
			return;
		}
		wp_add_inline_script(
			'common',
			'document.addEventListener("click",function(e){var b=e.target&&e.target.closest?e.target.closest("#lwwp-requirements .notice-dismiss"):null;if(!b){return;}var n=document.getElementById("lwwp-requirements");if(!n){return;}var d=new URLSearchParams();d.append("action",' . wp_json_encode( self::DISMISS_ACTION ) . ');d.append("_ajax_nonce",n.getAttribute("data-lwwp-nonce"));d.append("key",n.getAttribute("data-lwwp-key"));fetch(window.ajaxurl,{method:"POST",credentials:"same-origin",body:d});});'
		);
	}

	/**
	 * Records the dismissal for the current user (admin-ajax).
	 */
	public static function dismiss(): void {
		check_ajax_referer( self::DISMISS_ACTION );
		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_send_json_error( null, 403 );
		}
		$key     = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
		$current = self::key( PHP_VERSION, (string) get_bloginfo( 'version' ), defined( 'WC_VERSION' ) ? (string) WC_VERSION : null );
		if ( '' === $key || $current !== $key ) {
			wp_send_json_error( null, 400 );
		}
		update_user_meta( get_current_user_id(), self::DISMISSED_META, $key );
		wp_send_json_success();
	}
}
