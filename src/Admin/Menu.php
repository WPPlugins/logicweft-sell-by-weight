<?php
/**
 * The plugin's links in wp-admin.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Admin;

use LogicWeft\SellByWeight\Install\Roles;
use LogicWeft\SellByWeight\Operator\App;

/**
 * "Weigh list" under WooCommerce, opening the app, and "Settings" and "Weigh list" on the Plugins row. No notices.
 */
final class Menu {

	/**
	 * Hooks the menu and the Plugins row.
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 60 );
		add_filter( 'plugin_action_links_' . plugin_basename( LWWP_FILE ), array( self::class, 'plugin_links' ) );
	}

	/**
	 * WooCommerce → Weigh list, a link to the app.
	 */
	public static function menu(): void {
		add_submenu_page( 'woocommerce', __( 'Weigh list', 'logicweft-sell-by-weight' ), __( 'Weigh list', 'logicweft-sell-by-weight' ), Roles::CAP_WEIGH, App::url() );
	}

	/**
	 * Settings and Weigh list on the Plugins row.
	 *
	 * @param array<int|string, string>|mixed $links Links.
	 * @return array<int|string, string>|mixed
	 */
	public static function plugin_links( $links ) {
		if ( ! is_array( $links ) ) {
			return $links;
		}
		return array_merge(
			array(
				'settings' => '<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=products&section=' . SettingsSection::SECTION ) ) . '">' . esc_html__( 'Settings', 'logicweft-sell-by-weight' ) . '</a>',
				'weigh'    => '<a href="' . esc_url( App::url() ) . '">' . esc_html__( 'Weigh list', 'logicweft-sell-by-weight' ) . '</a>',
			),
			$links
		);
	}
}
