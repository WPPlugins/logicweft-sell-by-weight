<?php
/**
 * Order meta keys.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Domain;

/**
 * Hidden order meta. On a weighed order: WEIGHED_AT (timestamp), RESULT (what settled the difference), DIFFERENCE
 * (the difference in the store currency, negative for a refund) and BALANCE_ORDER (the balance order's id). On a
 * balance order: BALANCE_FOR (the weighed order's id).
 */
final class OrderMeta {

	public const TO_WEIGH       = '_lwwp_to_weigh';
	public const WEIGHED_AT     = '_lwwp_weighed_at';
	public const RESULT         = '_lwwp_result';
	public const DIFFERENCE     = '_lwwp_difference';
	public const BALANCE_ORDER  = '_lwwp_balance_order';
	public const BALANCE_FOR    = '_lwwp_balance_for';
	public const REFUND_BY_HAND = '_lwwp_refund_by_hand';
}
