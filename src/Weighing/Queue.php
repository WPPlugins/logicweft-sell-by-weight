<?php
/**
 * The orders on the weigh list.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Weighing;

use Automattic\WooCommerce\Utilities\OrderUtil;
use LogicWeft\SellByWeight\Domain\OrderMeta;
use LogicWeft\SellByWeight\Order\Lines;
use LogicWeft\SellByWeight\Status\AwaitingWeighing;
use WC_Order;

/**
 * Spec "Every weighed order on the weigh list, however it is paid": orders flagged at checkout (OrderMeta::TO_WEIGH)
 * that are Awaiting weighing, On hold (a held card or a bank transfer) or Processing, oldest first. Through
 * wc_get_orders, so it works on HPOS and legacy storage.
 */
final class Queue {

	/**
	 * Most orders one list returns.
	 */
	public const LIMIT = 200;

	/**
	 * Query var that carries a meta query to legacy order storage.
	 */
	private const QUERY_VAR = 'lwwp_meta_query';

	/**
	 * Hooks legacy storage's query args. HPOS takes `meta_query` itself; the posts data store drops it unless it is
	 * mapped through its own filter.
	 */
	public static function register(): void {
		add_filter( 'woocommerce_order_data_store_cpt_get_orders_query', array( self::class, 'legacy_meta_query' ), 10, 2 );
	}

	/**
	 * Adds this class's meta query to a legacy WP_Query.
	 *
	 * @param array<string, mixed>|mixed $args       WP_Query args.
	 * @param array<string, mixed>|mixed $query_vars wc_get_orders() args.
	 * @return array<string, mixed>|mixed
	 */
	public static function legacy_meta_query( $args, $query_vars ) {
		if ( ! is_array( $args ) || ! is_array( $query_vars ) || ! is_array( $query_vars[ self::QUERY_VAR ] ?? null ) ) {
			return $args;
		}
		$existing           = is_array( $args['meta_query'] ?? null ) ? $args['meta_query'] : array();
		$args['meta_query'] = array_merge( $existing, $query_vars[ self::QUERY_VAR ] ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One meta key.
		return $args;
	}

	/**
	 * Args for wc_get_orders() with a meta query that works on both storages.
	 *
	 * @param array<string, mixed>             $args       Args.
	 * @param array<int, array<string, mixed>> $meta_query Meta query clauses.
	 * @return array<string, mixed>
	 */
	private static function with_meta( array $args, array $meta_query ): array {
		if ( class_exists( OrderUtil::class ) && OrderUtil::custom_orders_table_usage_is_enabled() ) {
			$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One meta key.
		} else {
			$args[ self::QUERY_VAR ] = $meta_query;
		}
		return $args;
	}

	/**
	 * Statuses an order to weigh can be in.
	 *
	 * @return string[]
	 */
	public static function statuses(): array {
		return array( AwaitingWeighing::STATUS, 'on-hold', 'processing' );
	}

	/**
	 * Orders still to weigh.
	 *
	 * @return WC_Order[]
	 */
	public static function to_weigh(): array {
		$orders = wc_get_orders(
			self::with_meta(
				array(
					'type'    => 'shop_order',
					'status'  => self::statuses(),
					'limit'   => self::LIMIT,
					'orderby' => 'date',
					'order'   => 'ASC',
				),
				array(
					array(
						'key'   => OrderMeta::TO_WEIGH,
						'value' => '1',
					),
				)
			)
		);
		return array_values( array_filter( is_array( $orders ) ? $orders : array(), static fn( $order ): bool => $order instanceof WC_Order && Lines::needs_weighing( $order ) ) );
	}

	/**
	 * Orders weighed on a local date, latest first.
	 *
	 * @param string $date Local Y-m-d.
	 * @return WC_Order[]
	 */
	public static function weighed_on( string $date ): array {
		$zone  = wp_timezone();
		$start = date_create_immutable( $date . ' 00:00:00', $zone );
		if ( false === $start ) {
			return array();
		}
		$orders = wc_get_orders(
			self::with_meta(
				array(
					'type'    => 'shop_order',
					'status'  => array_keys( wc_get_order_statuses() ),
					'limit'   => self::LIMIT,
					'orderby' => 'date',
					'order'   => 'DESC',
				),
				array(
					array(
						'key'     => OrderMeta::WEIGHED_AT,
						'value'   => array( $start->getTimestamp(), $start->modify( '+1 day' )->getTimestamp() - 1 ),
						'compare' => 'BETWEEN',
						'type'    => 'NUMERIC',
					),
				)
			)
		);
		return array_values( array_filter( is_array( $orders ) ? $orders : array(), static fn( $order ): bool => $order instanceof WC_Order ) );
	}

	/**
	 * Today, local Y-m-d.
	 */
	public static function today(): string {
		$today = wp_date( 'Y-m-d' );
		return false === $today ? gmdate( 'Y-m-d' ) : $today;
	}
}
