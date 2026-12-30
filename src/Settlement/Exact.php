<?php
/**
 * Nothing to settle.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Settlement;

use LogicWeft\SellByWeight\Correction\Difference;
use WC_Order;

/**
 * The order weighed exactly what was charged.
 */
final class Exact implements Way {

	/**
	 * Id.
	 */
	public function id(): string {
		return 'exact';
	}

	/**
	 * Applies when there is no difference.
	 *
	 * @param WC_Order   $order      Order.
	 * @param Difference $difference Difference.
	 * @param bool       $waive      Waive.
	 */
	public function applies( WC_Order $order, Difference $difference, bool $waive ): bool {
		return 0 === $difference->total();
	}

	/**
	 * Settles.
	 *
	 * @param WC_Order   $order      Order.
	 * @param Difference $difference Difference.
	 */
	public function settle( WC_Order $order, Difference $difference ): Outcome {
		return new Outcome( Outcome::EXACT, '0' );
	}
}
