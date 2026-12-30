<?php
/**
 * A way to settle a paid order's difference.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Settlement;

use LogicWeft\SellByWeight\Correction\Difference;
use WC_Order;

/**
 * One way to settle the difference of an order whose payment was already taken. Ways are tried in the order of the
 * registry (Ways); the first that applies settles.
 */
interface Way {

	/**
	 * A stable id, e.g. "refund".
	 */
	public function id(): string;

	/**
	 * Whether this way settles the difference.
	 *
	 * @param WC_Order   $order      The weighed order.
	 * @param Difference $difference Its difference.
	 * @param bool       $waive      Whether staff asked to waive a balance.
	 */
	public function applies( WC_Order $order, Difference $difference, bool $waive ): bool;

	/**
	 * Settles it.
	 *
	 * @param WC_Order   $order      The weighed order.
	 * @param Difference $difference Its difference.
	 */
	public function settle( WC_Order $order, Difference $difference ): Outcome;
}
