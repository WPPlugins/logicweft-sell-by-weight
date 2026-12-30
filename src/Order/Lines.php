<?php
/**
 * An order's weighed lines.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Order;

use LogicWeft\SellByWeight\Correction\TaxRates;
use LogicWeft\SellByWeight\Domain\LineMeta;
use LogicWeft\SellByWeight\Domain\Money;
use LogicWeft\SellByWeight\Domain\ProductRule;
use LogicWeft\SellByWeight\Domain\Weight;
use WC_Order;
use WC_Order_Item_Product;

/**
 * Reads the `_lwwp_*` line meta written at checkout (Cart\CartPricing) and at weighing (Correction\Corrector).
 */
final class Lines {

	/**
	 * The order's weighed lines, by item id.
	 *
	 * @param WC_Order $order Order.
	 * @return array<int, WC_Order_Item_Product>
	 */
	public static function weighed( WC_Order $order ): array {
		$out = array();
		foreach ( $order->get_items( 'line_item' ) as $id => $item ) {
			if ( $item instanceof WC_Order_Item_Product && '' !== (string) $item->get_meta( LineMeta::MODE, true ) ) {
				$out[ (int) $id ] = $item;
			}
		}
		return $out;
	}

	/**
	 * Whether the order has a weighed line still to weigh.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function needs_weighing( WC_Order $order ): bool {
		foreach ( self::weighed( $order ) as $item ) {
			if ( null === self::actual( $item ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether the order has weighed lines and every one is weighed.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function is_weighed( WC_Order $order ): bool {
		return array() !== self::weighed( $order ) && ! self::needs_weighing( $order );
	}

	/**
	 * A line's rule, as it was at checkout.
	 *
	 * @param WC_Order_Item_Product $item Line.
	 */
	public static function rule( WC_Order_Item_Product $item ): ?ProductRule {
		return ProductRule::make(
			(string) $item->get_meta( LineMeta::MODE, true ),
			(string) $item->get_meta( LineMeta::UNIT, true ),
			self::weight( $item, LineMeta::MIN ) ?? 0,
			self::weight( $item, LineMeta::TYPICAL ) ?? 0,
			self::weight( $item, LineMeta::MAX ) ?? 0
		);
	}

	/**
	 * The line's unit (kg or lb).
	 *
	 * @param WC_Order_Item_Product $item Line.
	 */
	public static function unit( WC_Order_Item_Product $item ): string {
		$unit = (string) $item->get_meta( LineMeta::UNIT, true );
		return in_array( $unit, Weight::units(), true ) ? $unit : Weight::KG;
	}

	/**
	 * The weight the line was charged for at checkout.
	 *
	 * @param WC_Order_Item_Product $item Line.
	 */
	public static function ordered( WC_Order_Item_Product $item ): int {
		return self::weight( $item, LineMeta::ORDERED ) ?? 0;
	}

	/**
	 * The weighed weight, or null when not weighed yet.
	 *
	 * @param WC_Order_Item_Product $item Line.
	 */
	public static function actual( WC_Order_Item_Product $item ): ?int {
		return self::weight( $item, LineMeta::ACTUAL );
	}

	/**
	 * The line's price for one unit with tax, minor units.
	 *
	 * @param WC_Order_Item_Product $item Line.
	 */
	public static function unit_price( WC_Order_Item_Product $item ): int {
		$decimals = wc_get_price_decimals();
		$price    = Money::minor( (string) $item->get_meta( LineMeta::UNIT_PRICE, true ), $decimals );
		$order    = $item->get_order();
		if ( $order instanceof WC_Order && $order->get_prices_include_tax() ) {
			return $price;
		}
		return $price + (int) array_sum( TaxRates::for_item( $item, $decimals )( $price, false ) );
	}

	/**
	 * The line's price at its weighed weight with tax, before coupons, minor units; null before weighing.
	 *
	 * @param WC_Order_Item_Product $item Line.
	 */
	public static function final_price( WC_Order_Item_Product $item ): ?int {
		$price = (string) $item->get_meta( LineMeta::FINAL_PRICE, true );
		return '' === $price ? null : Money::minor( $price, wc_get_price_decimals() );
	}

	/**
	 * A weight meta value.
	 *
	 * @param WC_Order_Item_Product $item Line.
	 * @param string                $key  Meta key.
	 */
	private static function weight( WC_Order_Item_Product $item, string $key ): ?int {
		$value = (string) $item->get_meta( $key, true );
		return '' === $value ? null : Weight::parse( $value );
	}
}
