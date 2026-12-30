<?php
/**
 * Plugin Name:          LogicWeft Sell by Weight – Butcher, Deli & Catch Weight Pricing for WooCommerce
 * Plugin URI:           https://logicweft.com/plugins
 * Description:          Sell meat, fish, cheese and deli goods by weight. Customers pay an estimate, staff weigh each line, and the order is corrected to the actual weight with a refund or a balance to pay.
 * Version:              1.0.1
 * Author:               LogicWeft
 * Author URI:           https://logicweft.com
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          logicweft-sell-by-weight
 * Domain Path:          /languages
 * Requires at least:    6.6
 * Requires PHP:         8.1
 * Requires Plugins:     woocommerce
 * WC requires at least: 9.5
 * WC tested up to:      11.4
 *
 * @package LogicWeft\SellByWeight
 */

defined( 'ABSPATH' ) || exit;

define( 'LWWP_VERSION', '1.0.1' );
define( 'LWWP_FILE', __FILE__ );
define( 'LWWP_PATH', plugin_dir_path( __FILE__ ) );
define( 'LWWP_URL', plugin_dir_url( __FILE__ ) );

require_once LWWP_PATH . 'logicweft-sell-by-weight-autoload.php';

add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', LWWP_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', LWWP_FILE, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function (): void {
		if ( ! \LogicWeft\SellByWeight\Requirements::met() ) {
			return; // Requirements shows its one notice, on the Plugins screen, dismissible.
		}
		\LogicWeft\SellByWeight\Plugin::boot();
	}
);

register_activation_hook( __FILE__, array( \LogicWeft\SellByWeight\Install\Installer::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \LogicWeft\SellByWeight\Install\Installer::class, 'deactivate' ) );
