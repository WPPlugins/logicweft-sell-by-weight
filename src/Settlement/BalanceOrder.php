<?php
/**
 * The order a customer pays a balance with.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Settlement;

use LogicWeft\SellByWeight\Domain\Money;
use LogicWeft\SellByWeight\Domain\OrderMeta;
use WC_Order;
use WC_Order_Item_Fee;

/**
 * A WooCommerce order in Pending payment, a child of the weighed order (the pattern of LogicWeft Bakery's balance
 * order), with one taxable fee line per tax class of the heavier lines and no product lines, so stock and Analytics
 * units are untouched. Its taxes are the weighed lines' own tax differences, set as they are, so the balance equals
 * the difference to the penny.
 */
final class BalanceOrder {

	public const CREATED_VIA = 'logicweft-sell-by-weight';

	/**
	 * Creates the balance order.
	 *
	 * @param WC_Order                                               $main  The weighed order.
	 * @param array<string, array{net: int, taxes: array<int, int>}> $parts Net amount and taxes by tax class.
	 */
	public static function create( WC_Order $main, array $parts ): WC_Order {
		$decimals = wc_get_price_decimals();
		$order    = new WC_Order();
		$order->set_parent_id( $main->get_id() );
		$order->set_created_via( self::CREATED_VIA );
		$order->set_customer_id( $main->get_customer_id() );
		$order->set_currency( $main->get_currency() );
		$order->set_prices_include_tax( $main->get_prices_include_tax() );
		$order->set_address( $main->get_address( 'billing' ), 'billing' );
		$order->set_address( $main->get_address( 'shipping' ), 'shipping' );
		foreach ( $parts as $class => $part ) {
			$fee = new WC_Order_Item_Fee();
			/* translators: %s: the weighed order's number */
			$fee->set_name( sprintf( __( 'Weight balance for order #%s', 'logicweft-sell-by-weight' ), $main->get_order_number() ) );
			$fee->set_tax_class( (string) $class );
			$fee->set_tax_status( array() === $part['taxes'] ? 'none' : 'taxable' );
			$fee->set_amount( Money::decimal( $part['net'], $decimals ) );
			$fee->set_total( Money::decimal( $part['net'], $decimals ) );
			$fee->set_taxes( array( 'total' => array_map( static fn( int $tax ): string => Money::decimal( $tax, $decimals ), $part['taxes'] ) ) );
			$order->add_item( $fee );
		}
		$order->update_meta_data( OrderMeta::BALANCE_FOR, (string) $main->get_id() );
		$order->set_status( 'pending' );
		$order->save();
		$order->update_taxes();
		$order->calculate_totals( false );
		/* translators: %s: the weighed order's number */
		$order->add_order_note( sprintf( __( 'The weight balance of order #%s.', 'logicweft-sell-by-weight' ), $main->get_order_number() ) );
		return $order;
	}

	/**
	 * The weighed order a balance order belongs to, or null for any other order.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function main_of( WC_Order $order ): ?WC_Order {
		$id = (int) $order->get_meta( OrderMeta::BALANCE_FOR, true );
		if ( $id <= 0 ) {
			return null;
		}
		$main = wc_get_order( $id );
		return $main instanceof WC_Order ? $main : null;
	}

	/**
	 * A weighed order's balance order, or null.
	 *
	 * @param WC_Order $main Weighed order.
	 */
	public static function of( WC_Order $main ): ?WC_Order {
		$id = (int) $main->get_meta( OrderMeta::BALANCE_ORDER, true );
		if ( $id <= 0 ) {
			return null;
		}
		$order = wc_get_order( $id );
		return $order instanceof WC_Order ? $order : null;
	}
}
