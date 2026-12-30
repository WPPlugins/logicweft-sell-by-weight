<?php
/**
 * Weighed lines in the Store API and the Cart and Checkout blocks.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Checkout;

use Automattic\WooCommerce\StoreApi\Schemas\V1\CartItemSchema;
use LogicWeft\SellByWeight\Catalog\ProductMeta;
use LogicWeft\SellByWeight\Domain\ProductRule;
use LogicWeft\SellByWeight\Domain\Weight;
use LogicWeft\SellByWeight\Settings\Settings;
use WC_Product;

/**
 * Each cart item in the Store API carries `extensions.lwwp` (sold by weight, the unit, the weight the line is
 * charged for and its label), which assets/js/checkout-filters.js uses to show the weight beside the item's name in
 * the Cart and Checkout blocks (the quantity stays a whole number of pieces or steps). The estimate rows themselves
 * arrive as the item's item_data (Cart\ItemData).
 */
final class StoreApi {

	public const NAMESPACE = 'lwwp';
	public const HANDLE    = 'lwwp-checkout-filters';

	/**
	 * Hooks.
	 */
	public static function register(): void {
		if ( did_action( 'woocommerce_blocks_loaded' ) ) {
			self::register_data();
		} else {
			add_action( 'woocommerce_blocks_loaded', array( self::class, 'register_data' ) );
		}
		add_action( 'wp_enqueue_scripts', array( self::class, 'script' ) );
	}

	/**
	 * Registers the cart item data.
	 */
	public static function register_data(): void {
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}
		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => CartItemSchema::IDENTIFIER,
				'namespace'       => self::NAMESPACE,
				'data_callback'   => array( self::class, 'item_data' ),
				'schema_callback' => array( self::class, 'item_schema' ),
				'schema_type'     => ARRAY_A,
			)
		);
	}

	/**
	 * A cart item's data.
	 *
	 * @param array<string, mixed>|mixed $item Cart item.
	 * @return array{weighed: bool, unit: string, weight: string, label: string}
	 */
	public static function item_data( $item ): array {
		$product = is_array( $item ) ? ( $item['data'] ?? null ) : null;
		$rule    = $product instanceof WC_Product ? ProductMeta::rule( $product ) : null;
		if ( null === $rule || ! $product instanceof WC_Product ) {
			return array(
				'weighed' => false,
				'unit'    => '',
				'weight'  => '',
				'label'   => '',
			);
		}
		$quantity = max( 1, (int) ( $item['quantity'] ?? 1 ) );
		$weight   = ProductRule::STEP === $rule->mode ? $rule->typical * $quantity : $rule->charged( Settings::get( Settings::CHARGE ) ) * $quantity;
		$text     = Weight::format( $weight, $rule->unit, wc_get_price_decimal_separator() );
		return array(
			'weighed' => true,
			'unit'    => $rule->unit,
			'weight'  => Weight::to_decimal( $weight ),
			/* translators: %s: a weight, e.g. 750 g */
			'label'   => ProductRule::STEP === $rule->mode ? $text : sprintf( __( 'up to %s', 'logicweft-sell-by-weight' ), $text ),
		);
	}

	/**
	 * Schema of the cart item data.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function item_schema(): array {
		$field = static fn( string $type, string $description ): array => array(
			'description' => $description,
			'type'        => $type,
			'context'     => array( 'view', 'edit' ),
			'readonly'    => true,
		);
		return array(
			'weighed' => $field( 'boolean', __( 'Whether the item is sold by weight.', 'logicweft-sell-by-weight' ) ),
			'unit'    => $field( 'string', __( 'The weight unit, kg or lb.', 'logicweft-sell-by-weight' ) ),
			'weight'  => $field( 'string', __( 'The weight the line is charged for, in the unit.', 'logicweft-sell-by-weight' ) ),
			'label'   => $field( 'string', __( 'The weight as shown beside the item name.', 'logicweft-sell-by-weight' ) ),
		);
	}

	/**
	 * The blocks' item name filter, on pages with the Cart or Checkout block.
	 */
	public static function script(): void {
		if ( ! ( function_exists( 'is_cart' ) && is_cart() ) && ! ( function_exists( 'is_checkout' ) && is_checkout() ) && ! has_block( 'woocommerce/mini-cart' ) ) {
			return;
		}
		wp_enqueue_script( self::HANDLE, plugins_url( 'assets/js/checkout-filters.js', LWWP_FILE ), array( 'wc-blocks-checkout' ), LWWP_VERSION, true );
	}
}
