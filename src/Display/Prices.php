<?php
/**
 * Formats prices for the labels.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Display;

use Closure;
use LogicWeft\SellByWeight\Domain\Money;
use WC_Product;

/**
 * WooCommerce price formatting for Labels, and a product's unit price with tax. WooCommerce leaves tax out of displayed
 * prices by default; prices per unit always include it, marked "(incl. VAT)" beside prices that do not.
 */
final class Prices {

	/**
	 * A closure formatting minor units as plain text in a currency.
	 *
	 * @param string $currency Currency code ('' for the store's).
	 * @return Closure(int): string
	 */
	public static function formatter( string $currency = '' ): Closure {
		$decimals = wc_get_price_decimals();
		return static fn( int $minor ): string => self::text( Money::decimal( $minor, $decimals ), $currency );
	}

	/**
	 * A decimal amount as plain text in a currency, e.g. "£1.71".
	 *
	 * @param string $amount   Decimal amount.
	 * @param string $currency Currency code ('' for the store's).
	 */
	public static function text( string $amount, string $currency = '' ): string {
		return html_entity_decode( wp_strip_all_tags( wc_price( (float) $amount, '' === $currency ? array() : array( 'currency' => $currency ) ) ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * A product's unit price with tax, minor units (spec "Price per kg shown with tax"), at the customer's rates.
	 *
	 * @param WC_Product $product    Product.
	 * @param string     $unit_price Its unit price as entered.
	 */
	public static function with_tax( WC_Product $product, string $unit_price ): int {
		$args = array(
			'price' => $unit_price,
			'qty'   => 1,
		);
		return Money::minor( (float) wc_get_price_including_tax( $product, $args ), wc_get_price_decimals() );
	}

	/**
	 * "(incl. VAT)" for a taxed price shown where the shop's other prices leave tax out, else ''.
	 *
	 * @param bool   $taxed  Whether the price has tax in it.
	 * @param string $option WooCommerce's tax display option for the place: ..._shop or ..._cart.
	 */
	public static function tax_note( bool $taxed, string $option = 'woocommerce_tax_display_cart' ): string {
		return $taxed && 'incl' !== get_option( $option ) ? WC()->countries->inc_tax_or_vat() : '';
	}

	/**
	 * Whether a product's price has tax in it for this customer.
	 *
	 * @param WC_Product $product    Product.
	 * @param string     $unit_price Its unit price as entered.
	 */
	public static function taxed( WC_Product $product, string $unit_price ): bool {
		$args = array(
			'price' => $unit_price,
			'qty'   => 1,
		);
		return (float) wc_get_price_including_tax( $product, $args ) > (float) wc_get_price_excluding_tax( $product, $args );
	}
}
