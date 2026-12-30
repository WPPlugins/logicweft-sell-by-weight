<?php
/**
 * The estimate on the shop and product pages.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Catalog;

use LogicWeft\SellByWeight\Display\Labels;
use LogicWeft\SellByWeight\Display\Prices;
use LogicWeft\SellByWeight\Settings\Settings;
use WC_Product;

/**
 * A weighed product's price shows per unit ("£9.50/kg", always with tax) in the shop, blocks
 * and product page, and the product page lists the estimate for one piece or step above the add-to-cart button.
 */
final class ProductPage {

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_filter( 'woocommerce_get_price_html', array( self::class, 'price_html' ), 20, 2 );
		add_action( 'woocommerce_before_add_to_cart_button', array( self::class, 'estimate' ) );
	}

	/**
	 * "£9.50/kg" (and a sale price struck through as WooCommerce shows it).
	 *
	 * @param string|mixed $html    Price HTML.
	 * @param mixed        $product Product.
	 */
	public static function price_html( $html, $product ): string {
		$html = (string) $html;
		if ( ! $product instanceof WC_Product || '' === $html ) {
			return $html;
		}
		$rule = ProductMeta::rule( $product );
		if ( null === $rule ) {
			return $html;
		}
		$price = (string) $product->get_price();
		$note  = Prices::tax_note( Prices::taxed( $product, $price ), 'woocommerce_tax_display_shop' );
		if ( '' !== $note ) {
			// WooCommerce's own HTML leaves the tax out here: show the same prices with it.
			$args = static fn( string $amount ): array => array(
				'price' => $amount,
				'qty'   => 1,
			);
			$now  = wc_get_price_including_tax( $product, $args( $price ) );
			$html = $product->is_on_sale()
				? wc_format_sale_price( (string) wc_get_price_including_tax( $product, $args( (string) $product->get_regular_price() ) ), (string) $now )
				: wc_price( (float) $now );
		}
		/* translators: 1: price HTML, 2: unit, e.g. kg */
		$html = sprintf( __( '%1$s/%2$s', 'logicweft-sell-by-weight' ), $html, esc_html( $rule->unit ) );
		return '' === $note ? $html : $html . ' <small class="woocommerce-price-suffix">' . esc_html( $note ) . '</small>';
	}

	/**
	 * The estimate for one piece or step.
	 */
	public static function estimate(): void {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		$rule = ProductMeta::rule( $product );
		if ( null === $rule ) {
			return;
		}
		$price = (string) $product->get_price( 'edit' );
		$unit  = Prices::with_tax( $product, $price );
		$note  = Prices::tax_note( Prices::taxed( $product, $price ), 'woocommerce_tax_display_shop' );
		echo '<dl class="lwwp-estimate">';
		foreach ( Labels::rows( $rule, 1, $unit, Settings::get( Settings::CHARGE ), Prices::formatter(), wc_get_price_decimal_separator(), $note ) as $row ) {
			echo '<dt>' . esc_html( $row['key'] ) . '</dt><dd>' . esc_html( $row['value'] ) . '</dd>';
		}
		echo '</dl>';
	}
}
