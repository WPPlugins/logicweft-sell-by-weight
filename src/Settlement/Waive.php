<?php
/**
 * Waives a small balance.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Settlement;

use LogicWeft\SellByWeight\Display\Prices;
use LogicWeft\SellByWeight\Correction\Difference;
use LogicWeft\SellByWeight\Domain\Money;
use LogicWeft\SellByWeight\Settings\Settings;
use WC_Order;

/**
 * A heavier order's balance is waived when staff choose to, or when it is no more than the shop's "waive balances up
 * to" amount. The shop keeps the order as charged and the order note records the amount.
 */
final class Waive implements Way {

	/**
	 * Id.
	 */
	public function id(): string {
		return 'waive';
	}

	/**
	 * Applies when the order weighed more and the balance is waived.
	 *
	 * @param WC_Order   $order      Order.
	 * @param Difference $difference Difference.
	 * @param bool       $waive      Waive.
	 */
	public function applies( WC_Order $order, Difference $difference, bool $waive ): bool {
		$total = $difference->total();
		return $total > 0 && ( $waive || $total <= Money::minor( Settings::get( Settings::WAIVE_BELOW ), wc_get_price_decimals() ) );
	}

	/**
	 * Waives.
	 *
	 * @param WC_Order   $order      Order.
	 * @param Difference $difference Difference.
	 */
	public function settle( WC_Order $order, Difference $difference ): Outcome {
		$amount = Money::decimal( $difference->total(), wc_get_price_decimals() );
		/* translators: %s: the amount, e.g. £0.40 */
		$order->add_order_note( sprintf( __( 'The order weighs %s more than was charged. The balance was waived.', 'logicweft-sell-by-weight' ), Prices::text( $amount, $order->get_currency() ) ) );
		return new Outcome( Outcome::WAIVED, $amount );
	}
}
