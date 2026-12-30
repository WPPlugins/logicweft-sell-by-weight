<?php
/**
 * The ways to settle a difference.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Settlement;

/**
 * The registry of settlement ways, in the order they are tried. The plugin registers its own four ways (an exact
 * weight, a refund, a waived small balance, and a balance order with a pay link) through the same
 * `lwwp_settlement_ways` filter any other code uses (docs/hooks.md).
 */
final class Ways {

	/**
	 * Hooks the plugin's own ways.
	 */
	public static function register(): void {
		add_filter( 'lwwp_settlement_ways', array( self::class, 'own' ), 10 );
	}

	/**
	 * The plugin's ways.
	 *
	 * @param Way[]|mixed $ways Ways so far.
	 * @return Way[]
	 */
	public static function own( $ways ): array {
		$ways = is_array( $ways ) ? $ways : array();
		return array_merge( $ways, array( new Exact(), new Refund(), new Waive(), new Balance() ) );
	}

	/**
	 * Every registered way, in order.
	 *
	 * @return Way[]
	 */
	public static function all(): array {
		/**
		 * The ways to settle a weighed, paid order's difference, tried in order; the first whose applies() is true
		 * settles. The plugin adds its own at priority 10.
		 *
		 * @since 1.0.0
		 * @param Way[] $ways Ways.
		 */
		$ways = apply_filters( 'lwwp_settlement_ways', array() ); // Hooks::SETTLEMENT_WAYS.
		return array_values( array_filter( is_array( $ways ) ? $ways : array(), static fn( $way ): bool => $way instanceof Way ) );
	}
}
