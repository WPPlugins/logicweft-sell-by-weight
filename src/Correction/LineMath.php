<?php
/**
 * A weighed line's new amounts.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Correction;

use Closure;
use LogicWeft\SellByWeight\Domain\Weight;

/**
 * Works out a line's amounts at its actual weight (spec "The correction"). The new price before discounts is the unit
 * price times the actual weight, in the order's price entry mode (with tax when its prices include tax). The line's
 * discount scales with its weight for percentage coupons and keeps its amount for fixed-amount coupons, capped at the
 * new line price. Taxes are worked out at the line's own rates by $tax (WooCommerce's tax maths, injected). Pure.
 */
final class LineMath {

	/**
	 * The line's amounts at its actual weight. The checkout rounds the price of one piece or step and multiplies it, so
	 * unit price × weight can differ from what was charged by a few pence. That never becomes a refund or a balance: the
	 * charged weight keeps the charged amounts, a lighter line never costs more and a heavier one never costs less.
	 *
	 * @param Amounts $old              The line as charged.
	 * @param int     $unit_price_minor Unit price in the entry mode, minor units.
	 * @param int     $ordered          Weight the line was charged for, thousandths.
	 * @param int     $actual           Actual weight, thousandths.
	 * @param bool    $inclusive        Whether the order's prices include tax.
	 * @param int     $percent_bp       Sum of the order's percentage coupons, basis points.
	 * @param bool    $has_fixed        Whether the order has a fixed-amount (or unknown) coupon.
	 * @param Closure $tax              Taxes on an amount (minor units, inclusive?) by rate id.
	 * @phpstan-param Closure(int, bool): array<int, int> $tax
	 */
	public static function at_actual( Amounts $old, int $unit_price_minor, int $ordered, int $actual, bool $inclusive, int $percent_bp, bool $has_fixed, Closure $tax ): Amounts {
		if ( $actual === $ordered ) {
			return $old;
		}
		$old_sub  = $inclusive ? $old->gross_subtotal() : $old->subtotal;
		$old_tot  = $inclusive ? $old->gross_total() : $old->total;
		$discount = max( 0, $old_sub - $old_tot );
		$new_sub  = Weight::price( $unit_price_minor, $actual );
		$new_sub  = $actual < $ordered ? min( $old_sub, $new_sub ) : max( $old_sub, $new_sub );
		$new_tot  = $new_sub - self::discount( $discount, $old_sub, $new_sub, min( 10000, max( 0, $percent_bp ) ), $has_fixed );

		$sub_taxes = $tax( $new_sub, $inclusive );
		$tot_taxes = $tax( $new_tot, $inclusive );
		return new Amounts(
			$inclusive ? $new_sub - array_sum( $sub_taxes ) : $new_sub,
			$sub_taxes,
			$inclusive ? $new_tot - array_sum( $tot_taxes ) : $new_tot,
			$tot_taxes
		);
	}

	/**
	 * The line's new discount, in the entry mode.
	 *
	 * @param int  $discount   Old discount.
	 * @param int  $old_sub    Old price before discounts.
	 * @param int  $new_sub    New price before discounts.
	 * @param int  $percent_bp Percentage coupons, basis points.
	 * @param bool $has_fixed  Whether there is a fixed-amount coupon.
	 */
	public static function discount( int $discount, int $old_sub, int $new_sub, int $percent_bp, bool $has_fixed ): int {
		if ( 0 === $discount || $old_sub <= 0 ) {
			return 0;
		}
		if ( ! $has_fixed ) {
			// Percentage coupons only: the discount keeps its share of the price.
			return min( $new_sub, intdiv( $discount * $new_sub * 2 + $old_sub, $old_sub * 2 ) );
		}
		$percent_old = min( $discount, intdiv( $old_sub * $percent_bp + 5000, 10000 ) );
		$fixed       = $discount - $percent_old;
		$percent_new = intdiv( $new_sub * $percent_bp + 5000, 10000 );
		return min( $new_sub, $percent_new + $fixed );
	}
}
