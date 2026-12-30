<?php
/**
 * The difference between what a paid order charged and what it weighed.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Correction;

use LogicWeft\SellByWeight\Domain\Money;

/**
 * For an order whose payment was already taken: the lines as charged and as weighed. The whole order's difference is
 * booked once. When the order weighs less in all, the refund (the whole difference) is spread over the lines that
 * weighed less, each split into its net amount and taxes, so WooCommerce books a per-line refund. When it weighs
 * more, the balance is spread over the lines that weighed more and grouped by tax class, one fee line per class on the
 * balance order. Pure.
 */
final class Difference {

	/**
	 * Lines.
	 *
	 * @param array<int, array{old: Amounts, new: Amounts, tax_class: string}> $lines By item id.
	 */
	public function __construct( public readonly array $lines ) {}

	/**
	 * The order's difference with tax, in minor units: negative when it weighed less.
	 */
	public function total(): int {
		$sum = 0;
		foreach ( $this->lines as $line ) {
			$sum += $line['new']->gross_total() - $line['old']->gross_total();
		}
		return $sum;
	}

	/**
	 * The refund by line, when the order weighed less: item id => net amount and taxes by rate, all positive.
	 *
	 * @return array<int, array{net: int, taxes: array<int, int>}>
	 */
	public function refund_parts(): array {
		$total = $this->total();
		return $total >= 0 ? array() : $this->spread( -$total, -1 );
	}

	/**
	 * The balance by tax class, when the order weighed more: tax class => net amount and taxes by rate, all positive.
	 *
	 * @return array<string, array{net: int, taxes: array<int, int>}>
	 */
	public function balance_parts(): array {
		$total = $this->total();
		if ( $total <= 0 ) {
			return array();
		}
		$out = array();
		foreach ( $this->spread( $total, 1 ) as $id => $part ) {
			$class                 = $this->lines[ $id ]['tax_class'];
			$out[ $class ]       ??= array(
				'net'   => 0,
				'taxes' => array(),
			);
			$out[ $class ]['net'] += $part['net'];
			foreach ( $part['taxes'] as $rate => $amount ) {
				$out[ $class ]['taxes'][ $rate ] = ( $out[ $class ]['taxes'][ $rate ] ?? 0 ) + $amount;
			}
		}
		return $out;
	}

	/**
	 * Spreads $amount over the lines that moved in $sign's direction, in proportion to how far each moved, and splits
	 * each line's share over its net amount and taxes in proportion to how they moved.
	 *
	 * @param int $amount Amount to spread, positive.
	 * @param int $sign   1 for lines that weighed more, -1 for less.
	 * @return array<int, array{net: int, taxes: array<int, int>}>
	 */
	private function spread( int $amount, int $sign ): array {
		$shares = array();
		foreach ( $this->lines as $id => $line ) {
			$moved = $sign * ( $line['new']->gross_total() - $line['old']->gross_total() );
			if ( $moved > 0 ) {
				$shares[ $id ] = $moved;
			}
		}
		$out = array();
		foreach ( Money::allocate( $amount, $shares ) as $id => $share ) {
			$old     = $this->lines[ $id ]['old'];
			$new     = $this->lines[ $id ]['new'];
			$weights = array( 'net' => max( 0, $sign * ( $new->total - $old->total ) ) );
			$rates   = array_unique( array_merge( array_keys( $old->total_taxes ), array_keys( $new->total_taxes ) ) );
			foreach ( $rates as $rate ) {
				$weights[ 'r' . $rate ] = max( 0, $sign * ( ( $new->total_taxes[ $rate ] ?? 0 ) - ( $old->total_taxes[ $rate ] ?? 0 ) ) );
			}
			if ( 0 === array_sum( $weights ) ) {
				$weights['net'] = 1;
			}
			$split = Money::allocate( $share, $weights );
			$taxes = array();
			foreach ( $rates as $rate ) {
				if ( ( $split[ 'r' . $rate ] ?? 0 ) > 0 ) {
					$taxes[ (int) $rate ] = $split[ 'r' . $rate ];
				}
			}
			$out[ $id ] = array(
				'net'   => $split['net'],
				'taxes' => $taxes,
			);
		}
		return $out;
	}
}
