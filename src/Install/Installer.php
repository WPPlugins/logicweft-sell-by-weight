<?php
/**
 * Activation, deactivation and uninstall.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Install;

use LogicWeft\SellByWeight\Requirements;
use LogicWeft\SellByWeight\Status\AwaitingWeighing;
use WC_Order;

/**
 * No custom tables: product settings are product meta, weighing data is order item meta, and settings are one
 * option. Uninstall removes the plugin's options; order data stays with the orders.
 */
final class Installer {

	/**
	 * Activation hook.
	 */
	public static function activate(): void {
		Roles::install();
	}

	/**
	 * Deactivation hook: orders awaiting weighing move to Processing. WooCommerce leaves an order in a status nobody
	 * registers off its orders list, and its edit screen offers "Pending payment" for it. The orders stay on the weigh
	 * list if the plugin is activated again, as Processing orders with lines to weigh do (Weighing\Queue).
	 */
	public static function deactivate(): void {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return;
		}
		$ids = wc_get_orders(
			array(
				'type'   => 'shop_order',
				'status' => array( AwaitingWeighing::STATUS ),
				'limit'  => -1,
				'return' => 'ids',
			)
		);
		foreach ( is_array( $ids ) ? $ids : array() as $id ) {
			$order = wc_get_order( $id );
			if ( $order instanceof WC_Order ) {
				$order->update_status( 'processing', __( 'LogicWeft Sell by Weight was deactivated before this order was weighed.', 'logicweft-sell-by-weight' ) );
			}
		}
	}

	/**
	 * Uninstall: remove every option, transient and user meta the plugin set.
	 */
	public static function uninstall(): void {
		global $wpdb;
		Roles::uninstall();
		delete_metadata( 'user', 0, Requirements::DISMISSED_META, '', true );
		$like = $wpdb->esc_like( 'lwwp_' ) . '%';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Removing our own options and transients on uninstall.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", $like, '_transient_' . $like, '_transient_timeout_' . $like ) );
		wp_cache_flush();
	}
}
