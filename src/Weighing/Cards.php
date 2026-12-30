<?php
/**
 * Orders as the weigh list app shows them.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Weighing;

use LogicWeft\SellByWeight\Correction\HeldCapture;
use LogicWeft\SellByWeight\Correction\PaymentState;
use LogicWeft\SellByWeight\Display\Labels;
use LogicWeft\SellByWeight\Display\Prices;
use LogicWeft\SellByWeight\Domain\LineMeta;
use LogicWeft\SellByWeight\Domain\Money;
use LogicWeft\SellByWeight\Domain\OrderMeta;
use LogicWeft\SellByWeight\Domain\ProductRule;
use LogicWeft\SellByWeight\Domain\Weight;
use LogicWeft\SellByWeight\Install\Roles;
use LogicWeft\SellByWeight\Order\Lines;
use LogicWeft\SellByWeight\Settlement\BalanceOrder;
use WC_Order;
use WC_Order_Item_Product;

/**
 * The REST shapes of docs/rest.md: a summary per order for the lists, and the full order for the weigh screen, with
 * each weighed line's range, unit price and, once weighed, its actual weight.
 */
final class Cards {

	/**
	 * A list entry.
	 *
	 * @param WC_Order $order Order.
	 * @return array<string, mixed>
	 */
	public static function summary( WC_Order $order ): array {
		$created = $order->get_date_created();
		$lines   = Lines::weighed( $order );
		return array(
			'id'          => $order->get_id(),
			'number'      => $order->get_order_number(),
			'date'        => null === $created ? '' : $created->date_i18n( 'Y-m-d' ),
			'time'        => null === $created ? '' : $created->date_i18n( 'H:i' ),
			'status'      => $order->get_status(),
			'statusLabel' => wc_get_order_status_name( $order->get_status() ),
			'customer'    => self::customer( $order ),
			'payment'     => self::payment( $order ),
			'lines'       => count( $lines ),
			'items'       => array_values( array_map( static fn( WC_Order_Item_Product $item ): string => self::line_title( $item ), $lines ) ),
			'weighed'     => Lines::is_weighed( $order ),
			'weighedAt'   => self::weighed_at( $order ),
			'result'      => (string) $order->get_meta( OrderMeta::RESULT, true ),
		);
	}

	/**
	 * The full order for the weigh screen.
	 *
	 * @param WC_Order $order Order.
	 * @return array<string, mixed>
	 */
	public static function detail( WC_Order $order ): array {
		$currency = $order->get_currency();
		$lines    = array();
		foreach ( Lines::weighed( $order ) as $id => $item ) {
			$lines[] = self::line( $id, $item, $currency );
		}
		$others = array();
		foreach ( $order->get_items( 'line_item' ) as $id => $item ) {
			if ( $item instanceof WC_Order_Item_Product && '' === (string) $item->get_meta( LineMeta::MODE, true ) ) {
				$others[] = array(
					'id'       => (int) $id,
					'name'     => $item->get_name(),
					'quantity' => (int) $item->get_quantity(),
				);
			}
		}
		/**
		 * The weigh screen's panels for an order: id => ['title' => string, 'data' => mixed]. The app draws each panel
		 * with the component registered under the same id (window.LwwpOps.registerWeighPanel). The plugin adds its
		 * range and slip panels at priority 10.
		 *
		 * @since 1.0.0
		 * @param array<string, array{title: string, data: mixed}> $panels Panels.
		 * @param WC_Order                                       $order  The order.
		 */
		$panels = apply_filters( 'lwwp_weigh_panels', array(), $order ); // Hooks::WEIGH_PANELS.
		return self::summary( $order ) + array(
			'currency'   => $currency,
			'decimals'   => wc_get_price_decimals(),
			'total'      => Prices::text( (string) $order->get_total(), $currency ),
			'taken'      => PaymentState::taken( $order ),
			'held'       => PaymentState::card_held( $order ),
			'takeFirst'  => HeldCapture::comes_first( $order ),
			'stillOwed'  => PaymentState::still_owed( $order ),
			'weighLines' => $lines,
			'otherLines' => $others,
			'note'       => $order->get_customer_note(),
			'outcome'    => self::outcome( $order ),
			'canWaive'   => current_user_can( Roles::CAP_WAIVE ),
			'panels'     => self::panels( is_array( $panels ) ? $panels : array() ),
		);
	}

	/**
	 * One weighed line.
	 *
	 * @param int                   $id       Item id.
	 * @param WC_Order_Item_Product $item     Line.
	 * @param string                $currency Currency.
	 * @return array<string, mixed>
	 */
	public static function line( int $id, WC_Order_Item_Product $item, string $currency ): array {
		$point    = wc_get_price_decimal_separator();
		$unit     = Lines::unit( $item );
		$rule     = Lines::rule( $item );
		$quantity = (int) $item->get_quantity();
		$range    = null === $rule ? array( 0, 0 ) : $rule->range( $quantity );
		$actual   = Lines::actual( $item );
		$decimals = wc_get_price_decimals();
		$price    = Money::decimal( Lines::unit_price( $item ), $decimals );
		$final    = Lines::final_price( $item );
		return array(
			'id'            => $id,
			'name'          => $item->get_name(),
			'title'         => self::line_title( $item ),
			'quantity'      => $quantity,
			'mode'          => null === $rule ? ProductRule::PIECE : $rule->mode,
			'unit'          => $unit,
			'unitPrice'     => $price,
			'unitPriceText' => Prices::text( $price, $currency ) . '/' . $unit,
			'low'           => Weight::to_decimal( $range[0] ),
			'high'          => Weight::to_decimal( $range[1] ),
			'rangeText'     => Labels::range( $range[0], $range[1], $unit, $point ),
			'ordered'       => Weight::to_decimal( Lines::ordered( $item ) ),
			'orderedText'   => Weight::format( Lines::ordered( $item ), $unit, $point ),
			'charged'       => Prices::text( self::line_total( $item ), $currency ),
			'actual'        => null === $actual ? null : Weight::to_decimal( $actual ),
			'actualText'    => null === $actual ? '' : Weight::format( $actual, $unit, $point ),
			'weighedPrice'  => null === $final ? '' : Prices::text( Money::decimal( $final, $decimals ), $currency ),
		);
	}

	/**
	 * The line's total after discounts, with tax.
	 *
	 * @param WC_Order_Item_Product $item Line.
	 */
	public static function line_total( WC_Order_Item_Product $item ): string {
		return wc_format_decimal( (float) $item->get_total() + (float) $item->get_total_tax(), wc_get_price_decimals() );
	}

	/**
	 * "2 × Whole chicken" or "Minced beef · 750 g".
	 *
	 * @param WC_Order_Item_Product $item Line.
	 */
	public static function line_title( WC_Order_Item_Product $item ): string {
		$rule = Lines::rule( $item );
		if ( null !== $rule && ProductRule::STEP === $rule->mode ) {
			$weight = Weight::format( $rule->typical * max( 1, (int) $item->get_quantity() ), $rule->unit, wc_get_price_decimal_separator() );
			return $item->get_name() . ' · ' . $weight;
		}
		return (int) $item->get_quantity() . ' × ' . $item->get_name();
	}

	/**
	 * How the order was settled, once weighed.
	 *
	 * @param WC_Order $order Order.
	 * @return array<string, mixed>|null
	 */
	public static function outcome( WC_Order $order ): ?array {
		$result = (string) $order->get_meta( OrderMeta::RESULT, true );
		if ( '' === $result ) {
			return null;
		}
		$currency   = $order->get_currency();
		$difference = (string) $order->get_meta( OrderMeta::DIFFERENCE, true );
		$by_hand    = (string) $order->get_meta( OrderMeta::REFUND_BY_HAND, true );
		$balance    = BalanceOrder::of( $order );
		return array(
			'result'        => $result,
			'difference'    => Prices::text( ltrim( '' === $difference ? '0' : $difference, '-' ), $currency ),
			'lighter'       => str_starts_with( $difference, '-' ),
			'refundByHand'  => '' === $by_hand ? '' : Prices::text( $by_hand, $currency ),
			'balanceNumber' => null === $balance ? '' : $balance->get_order_number(),
			'balanceStatus' => null === $balance ? '' : wc_get_order_status_name( $balance->get_status() ),
			'total'         => Prices::text( (string) $order->get_total(), $currency ),
		);
	}

	/**
	 * The panels, as a list in the filter's order, keeping only well-formed ones.
	 *
	 * @param array<mixed> $panels Panels from the filter.
	 * @return list<array{id: string, title: string, data: mixed}>
	 */
	public static function panels( array $panels ): array {
		$out = array();
		foreach ( $panels as $id => $panel ) {
			if ( is_string( $id ) && 1 === preg_match( '/^[a-z][a-z0-9_-]{0,63}$/', $id ) && is_array( $panel ) && is_string( $panel['title'] ?? null ) ) {
				$out[] = array(
					'id'    => $id,
					'title' => $panel['title'],
					'data'  => $panel['data'] ?? null,
				);
			}
		}
		return $out;
	}

	/**
	 * The customer's name, or the email when there is no name.
	 *
	 * @param WC_Order $order Order.
	 */
	private static function customer( WC_Order $order ): string {
		$name = trim( $order->get_formatted_billing_full_name() );
		return '' === $name ? (string) $order->get_billing_email() : $name;
	}

	/**
	 * How the order is paid, in words for staff.
	 *
	 * @param WC_Order $order Order.
	 */
	private static function payment( WC_Order $order ): string {
		if ( PaymentState::card_held( $order ) || HeldCapture::comes_first( $order ) ) {
			return __( 'Card held', 'logicweft-sell-by-weight' );
		}
		if ( 'cod' === $order->get_payment_method() ) {
			return __( 'Cash on delivery', 'logicweft-sell-by-weight' );
		}
		if ( PaymentState::taken( $order ) ) {
			return __( 'Paid', 'logicweft-sell-by-weight' );
		}
		return __( 'Not paid yet', 'logicweft-sell-by-weight' );
	}

	/**
	 * When the order was weighed, local "H:i", or ''.
	 *
	 * @param WC_Order $order Order.
	 */
	private static function weighed_at( WC_Order $order ): string {
		$at = (int) $order->get_meta( OrderMeta::WEIGHED_AT, true );
		return $at > 0 ? (string) wp_date( 'H:i', $at ) : '';
	}
}
