<?php
/**
 * Weighed lines on the order screens and emails.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Order;

use LogicWeft\SellByWeight\Display\Labels;
use LogicWeft\SellByWeight\Display\Prices;
use LogicWeft\SellByWeight\Domain\LineMeta;
use LogicWeft\SellByWeight\Domain\ProductRule;
use LogicWeft\SellByWeight\Domain\Weight;
use stdClass;
use WC_Order;
use WC_Order_Item;
use WC_Order_Item_Product;

/**
 * The line meta starting with `_` is hidden from customers, so this adds labelled rows to WooCommerce's formatted
 * meta of each weighed line: before weighing the estimate (Labels), after weighing the weight and final price. The
 * formatted meta shows on the order confirmation, My Account, emails and the admin order screen. Order emails with
 * lines still to weigh say once how the final price is worked out.
 */
final class Display {

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_filter( 'woocommerce_order_item_get_formatted_meta_data', array( self::class, 'rows' ), 10, 2 );
		add_filter( 'woocommerce_hidden_order_itemmeta', array( self::class, 'hidden' ) );
		add_action( 'woocommerce_email_after_order_table', array( self::class, 'email_note' ), 10, 3 );
	}

	/**
	 * Keeps the stored keys off the admin order screen, which lists even meta starting with `_`.
	 *
	 * @param string[]|mixed $keys Hidden keys.
	 * @return string[]
	 */
	public static function hidden( $keys ): array {
		return array_values( array_unique( array_merge( is_array( $keys ) ? $keys : array(), LineMeta::keys() ) ) );
	}

	/**
	 * Adds the rows.
	 *
	 * @param array<int|string, object>|mixed $meta Formatted meta.
	 * @param WC_Order_Item|mixed             $item Line.
	 * @return array<int|string, object>
	 */
	public static function rows( $meta, $item ): array {
		$meta = is_array( $meta ) ? $meta : array();
		if ( ! $item instanceof WC_Order_Item_Product || '' === (string) $item->get_meta( LineMeta::MODE, true ) ) {
			return $meta;
		}
		$rule  = Lines::rule( $item );
		$order = $item->get_order();
		if ( null === $rule || ! $order instanceof WC_Order ) {
			return $meta;
		}
		foreach ( self::row_values( $item, $rule, $order ) as $i => $row ) {
			$entry                = new stdClass();
			$entry->key           = 'lwwp_' . $i;
			$entry->value         = $row['value'];
			$entry->display_key   = esc_html( $row['key'] );
			$entry->display_value = wpautop( esc_html( $row['value'] ) );
			$meta[ 'lwwp_' . $i ] = $entry;
		}
		return $meta;
	}

	/**
	 * The rows' words.
	 *
	 * @param WC_Order_Item_Product $item  Line.
	 * @param ProductRule           $rule  Rule.
	 * @param WC_Order              $order Order.
	 * @return array<int, array{key: string, value: string}>
	 */
	public static function row_values( WC_Order_Item_Product $item, ProductRule $rule, WC_Order $order ): array {
		$actual = Lines::actual( $item );
		if ( null === $actual ) {
			return self::estimate_rows( $item, $rule, $order );
		}
		$price = Prices::formatter( $order->get_currency() );
		$point = wc_get_price_decimal_separator();
		$note  = self::tax_note( $item );
		return array(
			array(
				'key'   => __( 'Price', 'logicweft-sell-by-weight' ),
				'value' => Labels::noted( Labels::unit_price( Lines::unit_price( $item ), $rule->unit, $price, $point ), $note ),
			),
			array(
				'key'   => __( 'Weighed', 'logicweft-sell-by-weight' ),
				'value' => Weight::format( $actual, $rule->unit, $point ),
			),
			array(
				'key'   => __( 'Final price', 'logicweft-sell-by-weight' ),
				'value' => Labels::noted( $price( Lines::final_price( $item ) ?? 0 ), $note ),
			),
		);
	}

	/**
	 * "(incl. VAT)" for a taxed line when the shop's order totals show without tax.
	 *
	 * @param WC_Order_Item_Product $item Line.
	 */
	public static function tax_note( WC_Order_Item_Product $item ): string {
		return Prices::tax_note( (float) $item->get_subtotal_tax() > 0 );
	}

	/**
	 * The rows the customer saw at checkout: price per unit, weight range, estimated price and how the final price is
	 * worked out, whether or not the line is weighed yet.
	 *
	 * @param WC_Order_Item_Product $item  Line.
	 * @param ProductRule           $rule  Rule.
	 * @param WC_Order              $order Order.
	 * @return array<int, array{key: string, value: string}>
	 */
	public static function estimate_rows( WC_Order_Item_Product $item, ProductRule $rule, WC_Order $order ): array {
		$per    = Weight::parse( (string) $item->get_meta( LineMeta::CHARGED, true ) );
		$charge = $per === $rule->typical && $rule->typical !== $rule->max ? ProductRule::CHARGE_TYPICAL : ProductRule::CHARGE_MAX;
		return Labels::rows( $rule, (int) $item->get_quantity(), Lines::unit_price( $item ), $charge, Prices::formatter( $order->get_currency() ), wc_get_price_decimal_separator(), self::tax_note( $item ) );
	}

	/**
	 * Below the order table in emails, for an order with lines still to weigh.
	 *
	 * @param WC_Order|mixed $order         Order.
	 * @param bool|mixed     $sent_to_admin Sent to the shop.
	 * @param bool|mixed     $plain_text    Plain text.
	 */
	public static function email_note( $order, $sent_to_admin = false, $plain_text = false ): void {
		if ( ! $order instanceof WC_Order || $sent_to_admin || ! Lines::needs_weighing( $order ) ) {
			return;
		}
		$text = __( 'Prices of items sold by weight are estimates. We weigh them when we pack your order, and you pay only for the weight we pack.', 'logicweft-sell-by-weight' );
		if ( $plain_text ) {
			echo esc_html( $text ) . "\n\n";
			return;
		}
		echo '<p>' . esc_html( $text ) . '</p>';
	}
}
