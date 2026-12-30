<?php
/**
 * The estimate wording on cart and checkout lines.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Cart;

use LogicWeft\SellByWeight\Catalog\ProductMeta;
use LogicWeft\SellByWeight\Display\Labels;
use LogicWeft\SellByWeight\Display\Prices;
use LogicWeft\SellByWeight\Settings\Settings;
use WC_Product;

/**
 * Adds the Labels rows to each weighed cart line through `woocommerce_get_item_data`, which the classic cart and
 * checkout, the Cart and Checkout blocks (as the Store API's item_data) and the mini-cart all show.
 */
final class ItemData {

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_filter( 'woocommerce_get_item_data', array( self::class, 'rows' ), 10, 2 );
	}

	/**
	 * Adds the rows.
	 *
	 * @param array<int, array<string, mixed>>|mixed $data Item data.
	 * @param array<string, mixed>|mixed             $item Cart item.
	 * @return array<int, array<string, mixed>>
	 */
	public static function rows( $data, $item ): array {
		$data    = is_array( $data ) ? $data : array();
		$product = is_array( $item ) ? ( $item['data'] ?? null ) : null;
		if ( ! $product instanceof WC_Product ) {
			return $data;
		}
		$rule = ProductMeta::rule( $product );
		if ( null === $rule ) {
			return $data;
		}
		$price = CartPricing::unit_price( $product );
		$unit  = Prices::with_tax( $product, $price );
		$note  = Prices::tax_note( Prices::taxed( $product, $price ) );
		foreach ( Labels::rows( $rule, (int) ( $item['quantity'] ?? 1 ), $unit, Settings::get( Settings::CHARGE ), Prices::formatter(), wc_get_price_decimal_separator(), $note ) as $row ) {
			$data[] = $row;
		}
		return $data;
	}
}
