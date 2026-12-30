<?php
/**
 * What a weigh slip shows.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Printing;

use LogicWeft\SellByWeight\Display\Labels;
use LogicWeft\SellByWeight\Display\Prices;
use LogicWeft\SellByWeight\Domain\OrderMeta;
use LogicWeft\SellByWeight\Domain\Weight;
use LogicWeft\SellByWeight\Order\Display;
use LogicWeft\SellByWeight\Order\Lines;
use LogicWeft\SellByWeight\Weighing\Cards;
use WC_Order;

/**
 * Spec "Printable weigh slip per order or per line": each weighed line's weight, unit price and price. A per-line slip
 * goes in or on the pack, as US rules expect for pieces sold by weight (NIST Handbook 130). Only weighed lines print.
 */
final class Slips {

	/**
	 * The slips of an order: one with every weighed line, or one per line.
	 *
	 * @param WC_Order $order    Order.
	 * @param bool     $per_line One slip per line.
	 * @return list<array{store: string, number: string, customer: string, weighed: string, lines: list<array{name: string, weight: string, unit_price: string, price: string}>}>
	 */
	public static function of( WC_Order $order, bool $per_line ): array {
		$lines = self::lines( $order );
		if ( array() === $lines ) {
			return array();
		}
		$head = array(
			'store'    => wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ),
			'number'   => (string) $order->get_order_number(),
			'customer' => trim( $order->get_formatted_billing_full_name() ),
			'weighed'  => self::weighed( $order ),
		);
		if ( ! $per_line ) {
			return array( $head + array( 'lines' => $lines ) );
		}
		return array_map( static fn( array $line ): array => $head + array( 'lines' => array( $line ) ), $lines );
	}

	/**
	 * The weighed lines.
	 *
	 * @param WC_Order $order Order.
	 * @return list<array{name: string, weight: string, unit_price: string, price: string}>
	 */
	public static function lines( WC_Order $order ): array {
		$point = wc_get_price_decimal_separator();
		$price = Prices::formatter( $order->get_currency() );
		$out   = array();
		foreach ( Lines::weighed( $order ) as $item ) {
			$actual = Lines::actual( $item );
			if ( null === $actual ) {
				continue;
			}
			$unit  = Lines::unit( $item );
			$note  = Display::tax_note( $item );
			$out[] = array(
				'name'       => Cards::line_title( $item ),
				'weight'     => Weight::format( $actual, $unit, $point ),
				'unit_price' => Labels::noted( $price( Lines::unit_price( $item ) ) . '/' . $unit, $note ),
				'price'      => Labels::noted( $price( Lines::final_price( $item ) ?? 0 ), $note ),
			);
		}
		return $out;
	}

	/**
	 * When the order was weighed, in the site's date and time format.
	 *
	 * @param WC_Order $order Order.
	 */
	private static function weighed( WC_Order $order ): string {
		$at = (int) $order->get_meta( OrderMeta::WEIGHED_AT, true );
		if ( $at <= 0 ) {
			return '';
		}
		return (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $at );
	}
}
