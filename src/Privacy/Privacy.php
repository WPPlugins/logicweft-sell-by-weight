<?php
/**
 * Personal data export and erasure, and the suggested privacy policy text.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Privacy;

use LogicWeft\SellByWeight\Domain\LineMeta;
use LogicWeft\SellByWeight\Domain\OrderMeta;
use LogicWeft\SellByWeight\Domain\Weight;
use LogicWeft\SellByWeight\Order\Lines;
use LogicWeft\SellByWeight\Weighing\Cards;
use WC_Order;
use WC_Order_Item_Product;

/**
 * Spec "Privacy", ADR-006. The plugin stores weights and the staff user who weighed, nothing else, and calls no outside
 * service.
 * - Customers: their orders' weighing (each line's charged and weighed weight, and when) is exported with WooCommerce's
 *   export. When WooCommerce removes an order's personal data, the staff user id goes too; the weights stay with the
 *   order's prices.
 * - Staff: the orders a user weighed are exported, and erasing the user clears their id from those lines.
 */
final class Privacy {

	public const EXPORTER = 'logicweft-sell-by-weight';

	public const PER_PAGE = 10;

	/**
	 * Hooks the exporters, the erasers and the policy text.
	 */
	public static function register(): void {
		add_filter( 'wp_privacy_personal_data_exporters', array( self::class, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( self::class, 'erasers' ) );
		add_action( 'woocommerce_privacy_remove_order_personal_data', array( self::class, 'remove_from_order' ) );
		add_action( 'admin_init', array( self::class, 'policy_text' ) );
	}

	/**
	 * Registers the exporters.
	 *
	 * @param array<string, mixed>|mixed $exporters Exporters.
	 * @return array<string, mixed>|mixed
	 */
	public static function exporters( $exporters ) {
		if ( is_array( $exporters ) ) {
			$exporters[ self::EXPORTER ]            = array(
				'exporter_friendly_name' => __( 'Sell by weight: weighed orders', 'logicweft-sell-by-weight' ),
				'callback'               => array( self::class, 'export_customer' ),
			);
			$exporters[ self::EXPORTER . '-staff' ] = array(
				'exporter_friendly_name' => __( 'Sell by weight: orders weighed by this user', 'logicweft-sell-by-weight' ),
				'callback'               => array( self::class, 'export_staff' ),
			);
		}
		return $exporters;
	}

	/**
	 * Registers the eraser.
	 *
	 * @param array<string, mixed>|mixed $erasers Erasers.
	 * @return array<string, mixed>|mixed
	 */
	public static function erasers( $erasers ) {
		if ( is_array( $erasers ) ) {
			$erasers[ self::EXPORTER . '-staff' ] = array(
				'eraser_friendly_name' => __( 'Sell by weight: who weighed orders', 'logicweft-sell-by-weight' ),
				'callback'             => array( self::class, 'erase_staff' ),
			);
		}
		return $erasers;
	}

	/**
	 * The weighing of a customer's orders.
	 *
	 * @param string $email Email address.
	 * @param int    $page  Page, from 1.
	 * @return array{data: list<array<string, mixed>>, done: bool}
	 */
	public static function export_customer( string $email, int $page = 1 ): array {
		$user   = get_user_by( 'email', $email );
		$query  = array(
			'type'     => 'shop_order',
			'limit'    => self::PER_PAGE,
			'page'     => max( 1, $page ),
			'customer' => false === $user ? array( $email ) : array( $email, $user->ID ),
		);
		$orders = wc_get_orders( $query );
		$orders = is_array( $orders ) ? $orders : array();
		$data   = array();
		foreach ( $orders as $order ) {
			if ( ! $order instanceof WC_Order || array() === Lines::weighed( $order ) ) {
				continue;
			}
			$data[] = array(
				'group_id'    => 'lwwp-weighing',
				'group_label' => __( 'Weighed orders', 'logicweft-sell-by-weight' ),
				'item_id'     => 'lwwp-order-' . $order->get_id(),
				'data'        => self::order_rows( $order ),
			);
		}
		return array(
			'data' => $data,
			'done' => count( $orders ) < self::PER_PAGE,
		);
	}

	/**
	 * The orders a staff user weighed.
	 *
	 * @param string $email Email address.
	 * @param int    $page  Page, from 1.
	 * @return array{data: list<array<string, mixed>>, done: bool}
	 */
	public static function export_staff( string $email, int $page = 1 ): array {
		$user = get_user_by( 'email', $email );
		if ( false === $user ) {
			return array(
				'data' => array(),
				'done' => true,
			);
		}
		$items = self::items_weighed_by( $user->ID, $page );
		$data  = array();
		foreach ( $items as $item_id ) {
			$order_id = (int) wc_get_order_id_by_order_item_id( $item_id );
			$order    = wc_get_order( $order_id );
			if ( ! $order instanceof WC_Order ) {
				continue;
			}
			$data[] = array(
				'group_id'    => 'lwwp-weighed-by',
				'group_label' => __( 'Orders weighed', 'logicweft-sell-by-weight' ),
				'item_id'     => 'lwwp-item-' . $item_id,
				'data'        => array(
					array(
						'name'  => __( 'Order', 'logicweft-sell-by-weight' ),
						'value' => '#' . $order->get_order_number(),
					),
					array(
						'name'  => __( 'Weighed at', 'logicweft-sell-by-weight' ),
						'value' => self::when( (int) wc_get_order_item_meta( $item_id, LineMeta::WEIGHED_AT, true ) ),
					),
				),
			);
		}
		return array(
			'data' => $data,
			'done' => count( $items ) < self::PER_PAGE,
		);
	}

	/**
	 * Clears a staff user's id from the lines they weighed.
	 *
	 * @param string $email Email address.
	 * @param int    $page  Page, from 1 (always the first: erased lines drop out of the query).
	 * @return array{items_removed: bool, items_retained: bool, messages: list<string>, done: bool}
	 */
	public static function erase_staff( string $email, int $page = 1 ): array {
		unset( $page );
		$user    = get_user_by( 'email', $email );
		$removed = false;
		$items   = false === $user ? array() : self::items_weighed_by( $user->ID, 1 );
		foreach ( $items as $item_id ) {
			wc_update_order_item_meta( $item_id, LineMeta::WEIGHED_BY, '0' );
			$removed = true;
		}
		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => count( $items ) < self::PER_PAGE,
		);
	}

	/**
	 * With WooCommerce's order data removal: who weighed the order goes; the weights stay with the prices.
	 *
	 * @param WC_Order|mixed $order Order.
	 */
	public static function remove_from_order( $order ): void {
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		foreach ( Lines::weighed( $order ) as $item ) {
			if ( $item instanceof WC_Order_Item_Product && '' !== (string) $item->get_meta( LineMeta::WEIGHED_BY, true ) ) {
				$item->update_meta_data( LineMeta::WEIGHED_BY, '0' );
				$item->save_meta_data();
			}
		}
	}

	/**
	 * Suggested privacy policy text (Settings → Privacy).
	 */
	public static function policy_text(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		wp_add_privacy_policy_content(
			__( 'LogicWeft Sell by Weight', 'logicweft-sell-by-weight' ),
			'<p>' . esc_html__( 'For items sold by weight, we keep the weight you were charged for at checkout and the weight we packed with your order, so we can work out the final price and refund or ask for any difference. We also note which member of staff weighed your order and when. This is kept with your order for as long as we keep the order.', 'logicweft-sell-by-weight' ) . '</p>'
		);
	}

	/**
	 * Export rows of one order.
	 *
	 * @param WC_Order $order Order.
	 * @return list<array{name: string, value: string}>
	 */
	private static function order_rows( WC_Order $order ): array {
		$rows = array(
			array(
				'name'  => __( 'Order', 'logicweft-sell-by-weight' ),
				'value' => '#' . $order->get_order_number(),
			),
		);
		foreach ( Lines::weighed( $order ) as $item ) {
			$actual = Lines::actual( $item );
			$unit   = Lines::unit( $item );
			$rows[] = array(
				'name'  => Cards::line_title( $item ),
				'value' => null === $actual
					/* translators: %s: weight. */
					? sprintf( __( 'Charged for %s, not weighed yet', 'logicweft-sell-by-weight' ), Weight::format( Lines::ordered( $item ), $unit ) )
					/* translators: 1: charged weight, 2: weighed weight. */
					: sprintf( __( 'Charged for %1$s, weighed %2$s', 'logicweft-sell-by-weight' ), Weight::format( Lines::ordered( $item ), $unit ), Weight::format( $actual, $unit ) ),
			);
		}
		$at = (int) $order->get_meta( OrderMeta::WEIGHED_AT, true );
		if ( $at > 0 ) {
			$rows[] = array(
				'name'  => __( 'Weighed at', 'logicweft-sell-by-weight' ),
				'value' => self::when( $at ),
			);
		}
		return $rows;
	}

	/**
	 * Order item ids a user weighed, a page at a time. Order items live in the same tables on HPOS and legacy storage.
	 *
	 * @param int $user_id User id.
	 * @param int $page    Page, from 1.
	 * @return list<int>
	 */
	private static function items_weighed_by( int $user_id, int $page ): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A privacy request; order item meta has no query API by value.
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT order_item_id FROM {$wpdb->prefix}woocommerce_order_itemmeta WHERE meta_key = %s AND meta_value = %s ORDER BY order_item_id LIMIT %d OFFSET %d",
				LineMeta::WEIGHED_BY,
				(string) $user_id,
				self::PER_PAGE,
				( max( 1, $page ) - 1 ) * self::PER_PAGE
			)
		);
		return array_values( array_map( 'intval', is_array( $ids ) ? $ids : array() ) );
	}

	/**
	 * A timestamp in the site's date and time format.
	 *
	 * @param int $at Timestamp.
	 */
	private static function when( int $at ): string {
		return $at > 0 ? (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $at ) : '';
	}
}
