<?php
/**
 * Weights as whole thousandths of a unit.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Domain;

/**
 * A weight is held as an integer number of thousandths of its unit (grams for kg, thousandths of a pound for lb), so
 * sums and comparisons are exact. Pure: no WordPress calls.
 */
final class Weight {

	public const KG = 'kg';
	public const LB = 'lb';

	/**
	 * The units a product can be priced in.
	 *
	 * @return string[]
	 */
	public static function units(): array {
		return array( self::KG, self::LB );
	}

	/**
	 * Parses a typed weight ("1.62", "1,62", " 0.75 ") into thousandths; null when it is not a positive number with at
	 * most three decimals.
	 *
	 * @param string $text Typed weight in the unit.
	 */
	public static function parse( string $text ): ?int {
		$text = str_replace( ',', '.', trim( $text ) );
		if ( 1 !== preg_match( '/^(\d{1,6})(?:\.(\d{1,3}))?$/', $text, $m ) ) {
			return null;
		}
		$whole    = (int) $m[1];
		$fraction = isset( $m[2] ) ? (int) str_pad( $m[2], 3, '0' ) : 0;
		$value    = $whole * 1000 + $fraction;
		return $value > 0 ? $value : null;
	}

	/**
	 * Thousandths as a decimal string with three decimals, e.g. 1620 → "1.620" (for storage).
	 *
	 * @param int $thousandths Weight.
	 */
	public static function to_decimal( int $thousandths ): string {
		return sprintf( '%d.%03d', intdiv( $thousandths, 1000 ), $thousandths % 1000 );
	}

	/**
	 * Formats a weight for people: under 1 kg in grams ("750 g"), else kilograms without trailing zeros ("1.62 kg");
	 * pounds always in pounds ("2.5 lb").
	 *
	 * @param int    $thousandths   Weight.
	 * @param string $unit          Weight::KG or Weight::LB.
	 * @param string $decimal_point The store's decimal separator.
	 */
	public static function format( int $thousandths, string $unit, string $decimal_point = '.' ): string {
		if ( self::KG === $unit && $thousandths < 1000 ) {
			return $thousandths . ' g';
		}
		$text = rtrim( rtrim( self::to_decimal( $thousandths ), '0' ), '.' );
		return str_replace( '.', $decimal_point, $text ) . ' ' . $unit;
	}

	/**
	 * The price of a weight at a unit price, in minor units, rounded half up.
	 *
	 * @param int $unit_price_minor Price of one unit (1 kg or 1 lb), in minor units.
	 * @param int $thousandths      Weight.
	 */
	public static function price( int $unit_price_minor, int $thousandths ): int {
		return intdiv( $unit_price_minor * $thousandths + 500, 1000 );
	}
}
