<?php
/**
 * How a product is sold by weight.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Domain;

/**
 * A product sold by weight. The product's WooCommerce price is the price of one unit (1 kg or 1 lb). The customer
 * picks a whole number of pieces (`piece`: a whole chicken, about 1.6 kg) or of weight steps (`step`: minced beef in
 * 250 g steps); each piece or step weighs between `min` and `max`, typically `typical`. Weights are thousandths of
 * the unit. Pure.
 */
final class ProductRule {

	public const PIECE = 'piece';
	public const STEP  = 'step';

	/**
	 * What the customer pays at checkout: the highest weight (the default) or the typical weight.
	 */
	public const CHARGE_MAX     = 'max';
	public const CHARGE_TYPICAL = 'typical';

	/**
	 * A valid rule.
	 *
	 * @param string $mode    PIECE or STEP.
	 * @param string $unit    Weight::KG or Weight::LB.
	 * @param int    $min     Lowest weight of one piece or step.
	 * @param int    $typical Typical weight of one piece; the step itself for STEP.
	 * @param int    $max     Highest weight of one piece or step.
	 */
	private function __construct(
		public readonly string $mode,
		public readonly string $unit,
		public readonly int $min,
		public readonly int $typical,
		public readonly int $max,
	) {}

	/**
	 * Builds a rule, or null when the values do not make one (0 < min ≤ typical ≤ max, a known mode and unit).
	 *
	 * @param string $mode    Mode.
	 * @param string $unit    Unit.
	 * @param int    $min     Lowest.
	 * @param int    $typical Typical.
	 * @param int    $max     Highest.
	 */
	public static function make( string $mode, string $unit, int $min, int $typical, int $max ): ?self {
		if ( ! in_array( $mode, array( self::PIECE, self::STEP ), true ) || ! in_array( $unit, Weight::units(), true ) ) {
			return null;
		}
		if ( $min <= 0 || $min > $typical || $typical > $max ) {
			return null;
		}
		return new self( $mode, $unit, $min, $typical, $max );
	}

	/**
	 * The weight charged for one piece or step at checkout.
	 *
	 * @param string $charge CHARGE_MAX or CHARGE_TYPICAL.
	 */
	public function charged( string $charge ): int {
		return self::CHARGE_TYPICAL === $charge ? $this->typical : $this->max;
	}

	/**
	 * The range a line of $quantity pieces or steps should weigh, as [lowest, highest].
	 *
	 * @param int $quantity Pieces or steps.
	 * @return array{0: int, 1: int}
	 */
	public function range( int $quantity ): array {
		return array( $this->min * $quantity, $this->max * $quantity );
	}
}
