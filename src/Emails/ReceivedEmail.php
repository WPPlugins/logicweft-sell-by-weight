<?php
/**
 * "We have your order and will weigh it".
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Emails;

use LogicWeft\SellByWeight\Status\AwaitingWeighing;
use WC_Order;

/**
 * Sent to the customer when an order moves into Awaiting weighing, in place of WooCommerce's processing email
 * (which WooCommerce sends only on moves into Processing).
 */
final class ReceivedEmail extends OrderEmail {

	/**
	 * Sets up the email.
	 */
	public function __construct() {
		$this->id          = 'lwwp_received';
		$this->title       = __( 'Order awaiting weighing', 'logicweft-sell-by-weight' );
		$this->description = __( 'Sent to the customer when an order with lines sold by weight is paid or placed, before it is weighed.', 'logicweft-sell-by-weight' );
		foreach ( AwaitingWeighing::ARRIVALS as $from ) {
			add_action( 'woocommerce_order_status_' . $from . '_to_' . AwaitingWeighing::STATUS . '_notification', array( $this, 'trigger' ), 10, 2 );
		}
		parent::__construct();
	}

	/**
	 * Default subject.
	 */
	public function get_default_subject(): string {
		return __( 'We have your order #{order_number} and will weigh it', 'logicweft-sell-by-weight' );
	}

	/**
	 * Default heading.
	 */
	public function get_default_heading(): string {
		return __( 'Thank you for your order', 'logicweft-sell-by-weight' );
	}

	/**
	 * Triggered on the move into Awaiting weighing.
	 *
	 * @param int|mixed           $order_id Order id.
	 * @param WC_Order|false|null $order    Order.
	 */
	public function trigger( $order_id, $order = null ): void {
		$order = $order instanceof WC_Order ? $order : wc_get_order( (int) $order_id );
		if ( $order instanceof WC_Order ) {
			$this->send_for( $order );
		}
	}

	/**
	 * Paragraphs.
	 *
	 * @param WC_Order $order Order.
	 * @return string[]
	 */
	protected function paragraphs( WC_Order $order ): array {
		return array(
			/* translators: %s: order number */
			sprintf( __( 'We have received your order #%s.', 'logicweft-sell-by-weight' ), $order->get_order_number() ),
			__( 'Some items are sold by weight, so their prices below are estimates. We will weigh them when we pack your order, and you pay only for the weight we pack. We will email you the final total, with any refund or anything left to pay.', 'logicweft-sell-by-weight' ),
		);
	}
}
