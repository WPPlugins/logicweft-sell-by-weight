<?php
/**
 * Order line meta keys.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Domain;

/**
 * Hidden order item meta (prefix `_lwwp_`) on each weighed line. Weights are decimal strings in the line's unit;
 * the unit price is what the customer is charged for one unit (with tax when the order's prices include tax). Set at checkout: MODE, UNIT, UNIT_PRICE, MIN, TYPICAL, MAX, CHARGED (per piece or step) and ORDERED (the
 * line's charged weight). Set when weighed: ACTUAL, FINAL_PRICE
 * (with tax, before coupons), WEIGHED_BY, WEIGHED_AT and SETTLED.
 */
final class LineMeta {

	public const MODE        = '_lwwp_mode';
	public const UNIT        = '_lwwp_unit';
	public const UNIT_PRICE  = '_lwwp_unit_price';
	public const MIN         = '_lwwp_min';
	public const TYPICAL     = '_lwwp_typical';
	public const MAX         = '_lwwp_max';
	public const CHARGED     = '_lwwp_charged';
	public const ORDERED     = '_lwwp_ordered';
	public const ACTUAL      = '_lwwp_actual';
	public const FINAL_PRICE = '_lwwp_final_price';
	public const WEIGHED_BY  = '_lwwp_weighed_by';
	public const WEIGHED_AT  = '_lwwp_weighed_at';
	public const SETTLED     = '_lwwp_settled';

	/**
	 * Every key, for privacy export and erasure.
	 *
	 * @return string[]
	 */
	public static function keys(): array {
		return array( self::MODE, self::UNIT, self::UNIT_PRICE, self::MIN, self::TYPICAL, self::MAX, self::CHARGED, self::ORDERED, self::ACTUAL, self::FINAL_PRICE, self::WEIGHED_BY, self::WEIGHED_AT, self::SETTLED );
	}
}
