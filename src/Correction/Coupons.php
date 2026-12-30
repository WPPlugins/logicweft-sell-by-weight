<?php
/**
 * An order's coupons, as the correction needs them.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Correction;

use LogicWeft\SellByWeight\Domain\Money;
use WC_Coupon;
use WC_Order;
use WC_Order_Item_Coupon;

/**
 * Reads the coupon types from the order's coupon lines (the coupon as it was at checkout, `coupon_info`, or the
 * coupon itself), and spreads a corrected discount back over the coupon lines.
 */
final class Coupons {

	/**
	 * The order's percentage coupons in basis points, and whether it has a fixed-amount (or unknown) coupon.
	 *
	 * @param WC_Order $order Order.
	 * @return array{percent_bp: int, has_fixed: bool}
	 */
	public static function info( WC_Order $order ): array {
		$percent = 0;
		$fixed   = false;
		foreach ( $order->get_items( 'coupon' ) as $item ) {
			if ( ! $item instanceof WC_Order_Item_Coupon ) {
				continue;
			}
			list( $type, $amount ) = self::type( $item );
			if ( 'percent' === $type ) {
				$percent += (int) round( $amount * 100 );
			} else {
				$fixed = true;
			}
		}
		return array(
			'percent_bp' => min( 10000, $percent ),
			'has_fixed'  => $fixed,
		);
	}

	/**
	 * A coupon line's type and amount.
	 *
	 * @param WC_Order_Item_Coupon $item Coupon line.
	 * @return array{0: string, 1: float}
	 */
	private static function type( WC_Order_Item_Coupon $item ): array {
		$info = $item->get_meta( 'coupon_info', true );
		if ( is_string( $info ) && '' !== $info ) {
			$decoded = json_decode( $info, true );
			if ( is_array( $decoded ) && isset( $decoded[2] ) ) {
				return array( (string) $decoded[2], (float) ( $decoded[3] ?? 0 ) );
			}
		}
		$data = $item->get_meta( 'coupon_data', true );
		if ( is_array( $data ) && isset( $data['discount_type'] ) ) {
			return array( (string) $data['discount_type'], (float) ( $data['amount'] ?? 0 ) );
		}
		$coupon = new WC_Coupon( $item->get_code() );
		return $coupon->get_id() > 0 ? array( (string) $coupon->get_discount_type(), (float) $coupon->get_amount() ) : array( 'unknown', 0.0 );
	}

	/**
	 * Spreads the order's new discount over its coupon lines in proportion to their old discounts.
	 *
	 * @param WC_Order $order        Order, its line totals already corrected.
	 * @param int      $discount     New discount, net, minor units.
	 * @param int      $discount_tax New discount tax, minor units.
	 */
	public static function rescale( WC_Order $order, int $discount, int $discount_tax ): void {
		$decimals = wc_get_price_decimals();
		$items    = array();
		$weights  = array();
		foreach ( $order->get_items( 'coupon' ) as $id => $item ) {
			if ( $item instanceof WC_Order_Item_Coupon ) {
				$items[ (int) $id ]   = $item;
				$weights[ (int) $id ] = max( 0, Money::minor( (float) $item->get_discount(), $decimals ) );
			}
		}
		if ( array() === $items ) {
			return;
		}
		$net = Money::allocate( max( 0, $discount ), $weights );
		$tax = Money::allocate( max( 0, $discount_tax ), $weights );
		foreach ( $items as $id => $item ) {
			$item->set_discount( Money::decimal( $net[ $id ] ?? 0, $decimals ) );
			$item->set_discount_tax( Money::decimal( $tax[ $id ] ?? 0, $decimals ) );
			$item->save();
		}
	}
}
