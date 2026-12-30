<?php
/**
 * Prices weighed lines in the cart and copies the rule to the order line.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Cart;

use LogicWeft\SellByWeight\Catalog\ProductMeta;
use LogicWeft\SellByWeight\Domain\LineMeta;
use LogicWeft\SellByWeight\Domain\OrderMeta;
use LogicWeft\SellByWeight\Domain\Money;
use LogicWeft\SellByWeight\Domain\ProductRule;
use LogicWeft\SellByWeight\Domain\Weight;
use LogicWeft\SellByWeight\Settings\Settings;
use WC_Cart;
use WC_Order;
use WC_Order_Item_Product;
use WC_Product;
use WeakMap;

/**
 * Quantities stay whole numbers (spec "Why whole-number quantities"): a cart line of 3 steps of 250 g is quantity 3.
 * The line's price per piece or step is the unit price times the charged weight (the highest by default), set on the
 * cart item's product before WooCommerce totals the cart. The same hook runs for the classic cart, the Cart and
 * Checkout blocks and the Store API.
 */
final class CartPricing {

	/**
	 * Each cart product's own unit prices (active, regular, sale), before this class set the line prices (totals can
	 * run several times on one product object).
	 *
	 * @var WeakMap<WC_Product, array{price: string, regular: string, sale: string}>|null
	 */
	private static ?WeakMap $unit_prices = null;

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'woocommerce_before_calculate_totals', array( self::class, 'price_cart' ), 20 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( self::class, 'to_order_line' ), 10, 4 );
	}

	/**
	 * Sets each weighed line's price.
	 *
	 * @param WC_Cart|mixed $cart Cart.
	 */
	public static function price_cart( $cart ): void {
		if ( ! $cart instanceof WC_Cart ) {
			return;
		}
		$charge = Settings::get( Settings::CHARGE );
		foreach ( $cart->get_cart() as $item ) {
			$product = $item['data'] ?? null;
			if ( ! $product instanceof WC_Product ) {
				continue;
			}
			$rule = ProductMeta::rule( $product );
			if ( null === $rule ) {
				continue;
			}
			$unit = self::units( $product );
			if ( '' === $unit['price'] ) {
				continue;
			}
			// All three, so the blocks show a sale only when the product is on sale.
			$weight = $rule->charged( $charge );
			$product->set_price( self::piece_price( $unit['price'], $weight ) );
			$product->set_regular_price( '' === $unit['regular'] ? '' : self::piece_price( $unit['regular'], $weight ) );
			$product->set_sale_price( '' === $unit['sale'] ? '' : self::piece_price( $unit['sale'], $weight ) );
		}
	}

	/**
	 * A cart product's unit price (its own price, before this class changed it).
	 *
	 * @param WC_Product $product Cart item product.
	 */
	public static function unit_price( WC_Product $product ): string {
		return self::units( $product )['price'];
	}

	/**
	 * The unit price this customer is charged, with tax when the shop enters prices with tax. WooCommerce takes the
	 * shop's tax off such a price, or swaps in the customer's rate, for a VAT-exempt customer or one whose country has
	 * other rates; the order line keeps that price, so weighing corrects at the price the customer paid.
	 *
	 * @param WC_Product $product Cart item product.
	 */
	public static function customer_unit_price( WC_Product $product ): string {
		$price = self::unit_price( $product );
		if ( ! wc_prices_include_tax() ) {
			return $price;
		}
		return (string) wc_get_price_including_tax(
			$product,
			array(
				'price' => $price,
				'qty'   => 1,
			)
		);
	}

	/**
	 * A cart product's own unit prices.
	 *
	 * @param WC_Product $product Cart item product.
	 * @return array{price: string, regular: string, sale: string}
	 */
	private static function units( WC_Product $product ): array {
		self::$unit_prices ??= new WeakMap();
		if ( ! isset( self::$unit_prices[ $product ] ) ) {
			self::$unit_prices[ $product ] = array(
				'price'   => (string) $product->get_price( 'edit' ),
				'regular' => (string) $product->get_regular_price( 'edit' ),
				'sale'    => (string) $product->get_sale_price( 'edit' ),
			);
		}
		return self::$unit_prices[ $product ];
	}

	/**
	 * The price of one piece or step: unit price × weight, at the store's decimals.
	 *
	 * @param string $unit_price Price of one unit.
	 * @param int    $weight     Weight of one piece or step, thousandths.
	 */
	public static function piece_price( string $unit_price, int $weight ): string {
		$decimals = wc_get_price_decimals();
		return Money::decimal( Weight::price( Money::minor( $unit_price, $decimals ), $weight ), $decimals );
	}

	/**
	 * Copies the rule onto the order line at checkout (classic, blocks and Store API all call this hook).
	 *
	 * @param WC_Order_Item_Product|mixed $item     Order line.
	 * @param string|mixed                $cart_key Cart item key.
	 * @param array<string, mixed>|mixed  $values   Cart item.
	 * @param WC_Order|mixed              $order    Order.
	 */
	public static function to_order_line( $item, $cart_key, $values, $order ): void {
		unset( $cart_key );
		if ( ! $item instanceof WC_Order_Item_Product || ! is_array( $values ) || ! ( $values['data'] ?? null ) instanceof WC_Product ) {
			return;
		}
		$product = $values['data'];
		$rule    = ProductMeta::rule( $product );
		if ( null === $rule ) {
			return;
		}
		$charged = $rule->charged( Settings::get( Settings::CHARGE ) );
		self::write_line( $item, $rule, self::customer_unit_price( $product ), $charged, (int) $item->get_quantity() );
		if ( $order instanceof WC_Order ) {
			// The weigh list finds orders by this flag; Corrector removes it once the order is weighed.
			$order->update_meta_data( OrderMeta::TO_WEIGH, '1' );
		}
	}

	/**
	 * Writes the line meta.
	 *
	 * @param WC_Order_Item_Product $item       Line.
	 * @param ProductRule           $rule       Rule.
	 * @param string                $unit_price Unit price the customer is charged, in the shop's entry mode.
	 * @param int                   $charged    Weight charged per piece or step.
	 * @param int                   $quantity   Quantity.
	 */
	public static function write_line( WC_Order_Item_Product $item, ProductRule $rule, string $unit_price, int $charged, int $quantity ): void {
		$item->add_meta_data( LineMeta::MODE, $rule->mode, true );
		$item->add_meta_data( LineMeta::UNIT, $rule->unit, true );
		$item->add_meta_data( LineMeta::UNIT_PRICE, wc_format_decimal( $unit_price ), true );
		$item->add_meta_data( LineMeta::MIN, Weight::to_decimal( $rule->min ), true );
		$item->add_meta_data( LineMeta::TYPICAL, Weight::to_decimal( $rule->typical ), true );
		$item->add_meta_data( LineMeta::MAX, Weight::to_decimal( $rule->max ), true );
		$item->add_meta_data( LineMeta::CHARGED, Weight::to_decimal( $charged ), true );
		$item->add_meta_data( LineMeta::ORDERED, Weight::to_decimal( $charged * max( 1, $quantity ) ), true );
	}
}
