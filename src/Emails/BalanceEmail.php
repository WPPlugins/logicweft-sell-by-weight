<?php
/**
 * The balance pay-link email.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Emails;

use LogicWeft\SellByWeight\Display\Prices;
use LogicWeft\SellByWeight\Settlement\BalanceOrder;
use WC_Order;

/**
 * Sent to the customer with a balance order: the amount and the link to pay it on WooCommerce's own pay page.
 */
final class BalanceEmail extends OrderEmail {

	/**
	 * Sets up the email.
	 */
	public function __construct() {
		$this->id          = 'lwwp_balance';
		$this->title       = __( 'Weight balance to pay', 'logicweft-sell-by-weight' );
		$this->description = __( 'Sent to the customer when a weighed order weighs more than was paid, with a link to pay the balance.', 'logicweft-sell-by-weight' );
		parent::__construct();
	}

	/**
	 * Default subject.
	 */
	public function get_default_subject(): string {
		return __( 'A balance to pay for your order', 'logicweft-sell-by-weight' );
	}

	/**
	 * Default heading.
	 */
	public function get_default_heading(): string {
		return __( 'A balance to pay', 'logicweft-sell-by-weight' );
	}

	/**
	 * Paragraphs.
	 *
	 * @param WC_Order $order The balance order.
	 * @return string[]
	 */
	protected function paragraphs( WC_Order $order ): array {
		$main = BalanceOrder::main_of( $order );
		return array(
			sprintf(
				/* translators: 1: the main order's number, 2: the balance */
				__( 'Your order #%1$s weighs a little more than you paid for at checkout. The balance is %2$s.', 'logicweft-sell-by-weight' ),
				null === $main ? '' : $main->get_order_number(),
				Prices::text( (string) $order->get_total(), $order->get_currency() )
			),
		);
	}

	/**
	 * The pay link.
	 *
	 * @param WC_Order $order The balance order.
	 * @return array{0: string, 1: string}
	 */
	protected function link( WC_Order $order ): array {
		return array( $order->get_checkout_payment_url(), __( 'Pay the balance', 'logicweft-sell-by-weight' ) );
	}
}
