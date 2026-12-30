<?php
/**
 * The estimate wording.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Display;

use Closure;
use LogicWeft\SellByWeight\Domain\ProductRule;
use LogicWeft\SellByWeight\Domain\Weight;
use LogicWeft\SellByWeight\Settings\Settings;

/**
 * The words that go with a weighed line wherever it shows (product page, cart, checkout, order confirmation, emails;
 * spec "Clear estimate wording"): the unit price with tax, the weight range and price range, the most it can cost,
 * that the amount is an estimate, and how the final price is worked out. Prices are formatted by an injected closure
 * (WooCommerce's wc_price in the plugin, a stub in tests).
 */
final class Labels {

	/**
	 * Labelled rows for one line.
	 *
	 * @param ProductRule $rule             Rule.
	 * @param int         $quantity         Pieces or steps.
	 * @param int         $unit_price_minor Unit price to show with tax.
	 * @param string      $charge           What the customer pays: ProductRule::CHARGE_MAX or CHARGE_TYPICAL.
	 * @param Closure     $price            Formats minor units as a price.
	 * @phpstan-param Closure(int): string $price
	 * @param string      $point            Decimal separator.
	 * @param string      $tax_note         "(incl. VAT)" or '' (Prices::tax_note()).
	 * @return array<int, array{key: string, value: string}>
	 */
	public static function rows( ProductRule $rule, int $quantity, int $unit_price_minor, string $charge, Closure $price, string $point = '.', string $tax_note = '' ): array {
		$quantity        = max( 1, $quantity );
		list( $lo, $hi ) = $rule->range( $quantity );
		$range           = self::range( $lo, $hi, $rule->unit, $point );
		if ( ProductRule::PIECE === $rule->mode ) {
			$weight = 1 === $quantity
				/* translators: 1: typical weight, 2: weight range, e.g. "1.4–1.8 kg" */
				? sprintf( __( 'About %1$s (%2$s)', 'logicweft-sell-by-weight' ), Weight::format( $rule->typical, $rule->unit, $point ), self::range( $rule->min, $rule->max, $rule->unit, $point ) )
				/* translators: 1: number of pieces, 2: typical weight of one piece, 3: weight range of all pieces */
				: sprintf( __( '%1$d pieces of about %2$s (%3$s in all)', 'logicweft-sell-by-weight' ), $quantity, Weight::format( $rule->typical, $rule->unit, $point ), $range );
		} else {
			$weight = sprintf(
				/* translators: 1: total weight ordered, 2: weight range */
				__( '%1$s (we pack %2$s)', 'logicweft-sell-by-weight' ),
				Weight::format( $rule->typical * $quantity, $rule->unit, $point ),
				$range
			);
		}
		$low_price  = $price( Weight::price( $unit_price_minor, $lo ) );
		$high_price = $price( Weight::price( $unit_price_minor, $hi ) );
		$estimate   = ProductRule::CHARGE_TYPICAL === $charge
			/* translators: 1: estimated price, 2: lowest price, 3: highest price */
			? sprintf( __( 'About %1$s (%2$s–%3$s)', 'logicweft-sell-by-weight' ), $price( Weight::price( $unit_price_minor, $rule->typical * $quantity ) ), $low_price, $high_price )
			/* translators: 1: highest price, 2: lowest price */
			: sprintf( __( 'Up to %1$s (%2$s–%1$s)', 'logicweft-sell-by-weight' ), $high_price, $low_price );
		return array(
			array(
				'key'   => __( 'Price', 'logicweft-sell-by-weight' ),
				'value' => self::noted( self::unit_price( $unit_price_minor, $rule->unit, $price, $point ), $tax_note ),
			),
			array(
				'key'   => __( 'Weight', 'logicweft-sell-by-weight' ),
				'value' => $weight,
			),
			array(
				'key'   => __( 'Estimated price', 'logicweft-sell-by-weight' ),
				'value' => self::noted( $estimate, $tax_note ),
			),
			array(
				'key'   => __( 'Final price', 'logicweft-sell-by-weight' ),
				'value' => self::how( $charge ),
			),
		);
	}

	/**
	 * A price with its tax note, if any.
	 *
	 * @param string $text     Price text.
	 * @param string $tax_note Note or ''.
	 */
	public static function noted( string $text, string $tax_note ): string {
		return '' === $tax_note ? $text : $text . ' ' . $tax_note;
	}

	/**
	 * How the final price is worked out.
	 *
	 * @param string $charge What the customer pays.
	 */
	public static function how( string $charge ): string {
		return ProductRule::CHARGE_TYPICAL === $charge
			? __( 'The price per unit times the weight we pack. We refund or ask you for any difference.', 'logicweft-sell-by-weight' )
			: __( 'The price per unit times the weight we pack. We refund any difference.', 'logicweft-sell-by-weight' );
	}

	/**
	 * A unit price, e.g. "£9.50/kg", with the second unit the shop chose beside it ("£0.95/100 g").
	 *
	 * @param int         $unit_price_minor Unit price.
	 * @param string      $unit             Unit.
	 * @param Closure     $price            Formats a price.
	 * @phpstan-param Closure(int): string $price
	 * @param string      $point            Decimal separator.
	 * @param string|null $second           Second unit ('', '100g', 'lb'); null reads the setting.
	 */
	public static function unit_price( int $unit_price_minor, string $unit, Closure $price, string $point = '.', ?string $second = null ): string {
		unset( $point );
		$second = $second ?? Settings::get( Settings::SECOND_UNIT );
		$main   = $price( $unit_price_minor ) . '/' . $unit;
		if ( Weight::KG === $unit && '100g' === $second ) {
			return $main . ' (' . $price( intdiv( $unit_price_minor + 5, 10 ) ) . '/100 g)';
		}
		if ( Weight::KG === $unit && 'lb' === $second ) {
			// 1 lb = 0.45359237 kg.
			return $main . ' (' . $price( (int) round( $unit_price_minor * 0.45359237 ) ) . '/lb)';
		}
		return $main;
	}

	/**
	 * A weight range, e.g. "1.4–1.8 kg" or "690–825 g".
	 *
	 * @param int    $lo    Lowest.
	 * @param int    $hi    Highest.
	 * @param string $unit  Unit.
	 * @param string $point Decimal separator.
	 */
	public static function range( int $lo, int $hi, string $unit, string $point = '.' ): string {
		$low  = Weight::format( $lo, $unit, $point );
		$high = Weight::format( $hi, $unit, $point );
		$tail = strrchr( $high, ' ' );
		if ( false !== $tail && str_ends_with( $low, $tail ) ) {
			$low = substr( $low, 0, -strlen( $tail ) );
		}
		return $low . '–' . $high;
	}
}
