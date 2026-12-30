<?php
/**
 * The weighed-total email.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Emails;

use LogicWeft\SellByWeight\Display\Prices;
use LogicWeft\SellByWeight\Domain\OrderMeta;
use LogicWeft\SellByWeight\Settlement\BalanceOrder;
use LogicWeft\SellByWeight\Settlement\Outcome;
use WC_Order;

/**
 * Sent to the customer when the order is weighed: each line's weight, unit price and final price (in the order table,
 * Order\Display) and what happens to the difference. Sent on `lwwp_weighed`.
 */
final class WeighedEmail extends OrderEmail {

	/**
	 * Sets up the email.
	 */
	public function __construct() {
		$this->id          = 'lwwp_weighed';
		$this->title       = __( 'Order weighed', 'logicweft-sell-by-weight' );
		$this->description = __( 'Sent to the customer when their order is weighed, with the final price and any refund or balance.', 'logicweft-sell-by-weight' );
		parent::__construct();
	}

	/**
	 * Default subject.
	 */
	public function get_default_subject(): string {
		return __( 'Your order #{order_number} has been weighed', 'logicweft-sell-by-weight' );
	}

	/**
	 * Default heading.
	 */
	public function get_default_heading(): string {
		return __( 'Your order has been weighed', 'logicweft-sell-by-weight' );
	}

	/**
	 * Paragraphs.
	 *
	 * @param WC_Order $order Order.
	 * @return string[]
	 */
	protected function paragraphs( WC_Order $order ): array {
		$result = (string) $order->get_meta( OrderMeta::RESULT, true );
		$diff   = (string) $order->get_meta( OrderMeta::DIFFERENCE, true );
		$amount = Prices::text( ltrim( $diff, '-' ), $order->get_currency() );
		$out    = array( __( 'We have weighed your order. The weights and final prices are below.', 'logicweft-sell-by-weight' ) );
		switch ( $result ) {
			case Outcome::RECALCULATED:
				/* translators: %s: the order total */
				$out[] = sprintf( __( 'Your order total is now %s. You pay only this amount.', 'logicweft-sell-by-weight' ), Prices::text( (string) $order->get_total(), $order->get_currency() ) );
				break;
			case Outcome::REFUNDED:
				/* translators: %s: the refund */
				$out[] = sprintf( __( 'Your order weighs less than you paid for, so we have refunded %s to your original payment method. Your bank may take a few days to show it.', 'logicweft-sell-by-weight' ), $amount );
				break;
			case Outcome::REFUND_BY_HAND:
				/* translators: %s: the refund */
				$out[] = sprintf( __( 'Your order weighs less than you paid for. We will refund you %s.', 'logicweft-sell-by-weight' ), $amount );
				break;
			case Outcome::BALANCE:
				$balance = BalanceOrder::of( $order );
				/* translators: %s: the balance */
				$out[] = sprintf( __( 'Your order weighs a little more than you paid for. The balance is %s; we have sent you a separate email with a link to pay it.', 'logicweft-sell-by-weight' ), null === $balance ? $amount : Prices::text( (string) $balance->get_total(), $order->get_currency() ) );
				break;
			case Outcome::WAIVED:
				$out[] = __( 'Your order weighs a little more than you paid for. There is nothing more to pay.', 'logicweft-sell-by-weight' );
				break;
			default:
				$out[] = __( 'Your order weighs what you paid for. There is nothing more to pay.', 'logicweft-sell-by-weight' );
		}
		return $out;
	}
}
