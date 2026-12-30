<?php
/**
 * Taxes at a line's own rates.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Correction;

use LogicWeft\SellByWeight\Domain\Money;
use WC_Order_Item;
use WC_Tax;

/**
 * Works out tax on an amount at the tax rates a line was charged at checkout (the rate ids on its taxes), with
 * WooCommerce's own tax maths, so a correction never changes which rates apply.
 */
final class TaxRates {

	/**
	 * A tax closure for LineMath: (amount in minor units, inclusive?) → taxes by rate id in minor units.
	 *
	 * @param WC_Order_Item $item     Line.
	 * @param int           $decimals Store decimals.
	 * @return \Closure(int, bool): array<int, int>
	 */
	public static function for_item( WC_Order_Item $item, int $decimals ): \Closure {
		$rates = self::rates( $item );
		return static function ( int $amount, bool $inclusive ) use ( $rates, $decimals ): array {
			if ( array() === $rates || 0 === $amount ) {
				return array();
			}
			$out = array();
			foreach ( WC_Tax::calc_tax( (float) Money::decimal( $amount, $decimals ), $rates, $inclusive ) as $rate => $tax ) {
				$out[ (int) $rate ] = Money::minor( (float) $tax, $decimals );
			}
			return $out;
		};
	}

	/**
	 * The line's rates in WC_Tax::calc_tax()'s shape.
	 *
	 * @param WC_Order_Item $item Line.
	 * @return array<int, array{rate: float, label: string, shipping: string, compound: string}>
	 */
	public static function rates( WC_Order_Item $item ): array {
		$taxes = is_callable( array( $item, 'get_taxes' ) ) ? $item->get_taxes() : array();
		$ids   = array_unique( array_merge( array_keys( (array) ( $taxes['total'] ?? array() ) ), array_keys( (array) ( $taxes['subtotal'] ?? array() ) ) ) );
		$rates = array();
		foreach ( $ids as $id ) {
			$row = WC_Tax::_get_tax_rate( (int) $id, ARRAY_A );
			if ( ! is_array( $row ) || array() === $row ) {
				continue;
			}
			$rates[ (int) $id ] = array(
				'rate'     => (float) $row['tax_rate'],
				'label'    => (string) $row['tax_rate_name'],
				'shipping' => ! empty( $row['tax_rate_shipping'] ) ? 'yes' : 'no',
				'compound' => ! empty( $row['tax_rate_compound'] ) ? 'yes' : 'no',
			);
		}
		return $rates;
	}

	/**
	 * A line's amounts as stored, in minor units.
	 *
	 * @param \WC_Order_Item_Product $item     Line.
	 * @param int                    $decimals Store decimals.
	 */
	public static function amounts( \WC_Order_Item_Product $item, int $decimals ): Amounts {
		$taxes = $item->get_taxes();
		$minor = static fn( array $values ): array => array_map( static fn( $v ): int => Money::minor( (float) $v, $decimals ), array_filter( $values, static fn( $v ): bool => '' !== $v && null !== $v ) );
		return new Amounts(
			Money::minor( (float) $item->get_subtotal(), $decimals ),
			$minor( (array) ( $taxes['subtotal'] ?? array() ) ),
			Money::minor( (float) $item->get_total(), $decimals ),
			$minor( (array) ( $taxes['total'] ?? array() ) )
		);
	}
}
