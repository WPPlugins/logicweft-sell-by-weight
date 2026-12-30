<?php
/**
 * Asks for a heavier order's balance.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Settlement;

use LogicWeft\SellByWeight\Display\Prices;
use LogicWeft\SellByWeight\Correction\Difference;
use LogicWeft\SellByWeight\Domain\Money;
use LogicWeft\SellByWeight\Domain\OrderMeta;
use LogicWeft\SellByWeight\Emails\BalanceEmail;
use WC_Order;

/**
 * A separate balance order with its own pay link, emailed to the customer (spec "Paid and heavier"). WooCommerce's
 * pay page will not take a second payment on a paid order, so the balance is its own order.
 */
final class Balance implements Way {

	/**
	 * Id.
	 */
	public function id(): string {
		return 'balance';
	}

	/**
	 * Applies when the order weighed more.
	 *
	 * @param WC_Order   $order      Order.
	 * @param Difference $difference Difference.
	 * @param bool       $waive      Waive.
	 */
	public function applies( WC_Order $order, Difference $difference, bool $waive ): bool {
		return $difference->total() > 0;
	}

	/**
	 * Creates the balance order and emails its pay link.
	 *
	 * @param WC_Order   $order      Order.
	 * @param Difference $difference Difference.
	 */
	public function settle( WC_Order $order, Difference $difference ): Outcome {
		$balance = BalanceOrder::create( $order, $difference->balance_parts() );
		$order->update_meta_data( OrderMeta::BALANCE_ORDER, (string) $balance->get_id() );
		$amount = Money::decimal( $difference->total(), wc_get_price_decimals() );
		$order->add_order_note(
			sprintf(
				/* translators: 1: the amount, 2: the balance order's number */
				__( 'The order weighs %1$s more than was charged. Balance order #%2$s was sent to the customer to pay.', 'logicweft-sell-by-weight' ),
				Prices::text( $amount, $order->get_currency() ),
				$balance->get_order_number()
			)
		);
		$emails = WC()->mailer()->get_emails();
		$email  = $emails['lwwp_balance'] ?? null;
		if ( $email instanceof BalanceEmail ) {
			$email->send_for( $balance );
		}
		return new Outcome( Outcome::BALANCE, $amount, 0, $balance->get_id() );
	}
}
