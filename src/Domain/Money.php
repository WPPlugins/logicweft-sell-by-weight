<?php
/**
 * Amounts in minor units.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Domain;

/**
 * Converts between WooCommerce's decimal amounts and integer minor units (pence, cents) at the store's number of
 * decimals, so differences, refunds and balances add up exactly. Pure.
 */
final class Money {

	/**
	 * A decimal amount ("17.10", 17.1) in minor units at $decimals, rounded half away from zero.
	 *
	 * @param string|float|int $amount   Amount.
	 * @param int              $decimals Store decimals.
	 */
	public static function minor( string|float|int $amount, int $decimals ): int {
		return (int) round( (float) $amount * ( 10 ** $decimals ), 0, PHP_ROUND_HALF_UP );
	}

	/**
	 * Minor units as a decimal string, e.g. 1539 → "15.39".
	 *
	 * @param int $minor    Amount in minor units.
	 * @param int $decimals Store decimals.
	 */
	public static function decimal( int $minor, int $decimals ): string {
		if ( 0 === $decimals ) {
			return (string) $minor;
		}
		$sign = $minor < 0 ? '-' : '';
		$abs  = abs( $minor );
		$div  = 10 ** $decimals;
		return $sign . intdiv( $abs, $div ) . '.' . str_pad( (string) ( $abs % $div ), $decimals, '0', STR_PAD_LEFT );
	}

	/**
	 * Splits $total across $weights in proportion, in whole minor units that add up to $total exactly (largest
	 * remainders get the leftover units).
	 *
	 * @param int                    $total   Amount to split, zero or more.
	 * @param array<int|string, int> $weights Non-negative shares, keyed.
	 * @return array<int|string, int> The same keys.
	 */
	public static function allocate( int $total, array $weights ): array {
		$sum = array_sum( $weights );
		if ( 0 === $sum || $total <= 0 ) {
			return array_map( static fn(): int => 0, $weights );
		}
		$out        = array();
		$remainders = array();
		$given      = 0;
		foreach ( $weights as $key => $weight ) {
			$exact              = $total * $weight;
			$out[ $key ]        = intdiv( $exact, $sum );
			$remainders[ $key ] = $exact % $sum;
			$given             += $out[ $key ];
		}
		arsort( $remainders );
		$left = $total - $given;
		foreach ( array_keys( $remainders ) as $key ) {
			if ( $left <= 0 ) {
				break;
			}
			++$out[ $key ];
			--$left;
		}
		return $out;
	}
}
