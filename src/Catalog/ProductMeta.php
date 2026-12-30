<?php
/**
 * A product's sell-by-weight settings.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Catalog;

use LogicWeft\SellByWeight\Domain\ProductRule;
use LogicWeft\SellByWeight\Domain\Weight;
use WC_Product;

/**
 * Product meta `_lwwp_mode` (piece, step or empty for a normal product), `_lwwp_unit` and the weights `_lwwp_min`,
 * `_lwwp_typical`, `_lwwp_max` as decimal strings in the unit. Simple products only.
 */
final class ProductMeta {

	public const MODE    = '_lwwp_mode';
	public const UNIT    = '_lwwp_unit';
	public const MIN     = '_lwwp_min';
	public const TYPICAL = '_lwwp_typical';
	public const MAX     = '_lwwp_max';

	/**
	 * The product's rule, or null when it is not sold by weight (or its settings are incomplete).
	 *
	 * @param WC_Product|null $product Product.
	 */
	public static function rule( ?WC_Product $product ): ?ProductRule {
		if ( null === $product || ! $product->is_type( 'simple' ) ) {
			return null;
		}
		$mode = (string) $product->get_meta( self::MODE, true );
		if ( '' === $mode ) {
			return null;
		}
		return ProductRule::make(
			$mode,
			(string) $product->get_meta( self::UNIT, true ),
			Weight::parse( (string) $product->get_meta( self::MIN, true ) ) ?? 0,
			Weight::parse( (string) $product->get_meta( self::TYPICAL, true ) ) ?? 0,
			Weight::parse( (string) $product->get_meta( self::MAX, true ) ) ?? 0
		);
	}

	/**
	 * Stores a rule on a product (null makes it a normal product again). The caller saves the product.
	 *
	 * @param WC_Product       $product Product.
	 * @param ProductRule|null $rule    Rule.
	 */
	public static function store( WC_Product $product, ?ProductRule $rule ): void {
		if ( null === $rule ) {
			foreach ( array( self::MODE, self::UNIT, self::MIN, self::TYPICAL, self::MAX ) as $key ) {
				$product->delete_meta_data( $key );
			}
			return;
		}
		$product->update_meta_data( self::MODE, $rule->mode );
		$product->update_meta_data( self::UNIT, $rule->unit );
		$product->update_meta_data( self::MIN, Weight::to_decimal( $rule->min ) );
		$product->update_meta_data( self::TYPICAL, Weight::to_decimal( $rule->typical ) );
		$product->update_meta_data( self::MAX, Weight::to_decimal( $rule->max ) );
	}
}
