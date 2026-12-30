<?php
/**
 * Whether an order's payment was already taken.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Correction;

use LogicWeft\SellByWeight\Order\Lines;
use WC_Order;

/**
 * Decides which correction applies (spec "The correction"). Not taken yet: cash on delivery, an order On hold (a card
 * only held, or a bank transfer or cheque still to come) and an order Pending payment; these are recalculated before
 * payment. Taken: every other paid order; these keep their totals and the difference is refunded or collected.
 * Square captures all it holds, never a lower total, so its held payments are captured first (HeldCapture) and count as
 * taken.
 */
final class PaymentState {

	/**
	 * Payment methods paid only after weighing.
	 */
	public const PAY_LATER = array( 'cod' );

	/**
	 * Methods whose held payments are captured in full before the correction, and so count as taken.
	 */
	public const HELD_AS_TAKEN = array( 'square_credit_card', 'square_cash_app_pay' );

	/**
	 * Whether the money was taken.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function taken( WC_Order $order ): bool {
		$method = (string) $order->get_payment_method();
		if ( in_array( $method, self::PAY_LATER, true ) ) {
			return false;
		}
		if ( $order->has_status( array( 'pending', 'checkout-draft' ) ) ) {
			return false;
		}
		if ( $order->has_status( 'on-hold' ) ) {
			return in_array( $method, self::HELD_AS_TAKEN, true );
		}
		return $order->is_paid();
	}

	/**
	 * Whether a weighed order's card payment is still to be taken: the capture failed or has to be done by hand.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function still_owed( WC_Order $order ): bool {
		return Lines::is_weighed( $order ) && ( $order->has_status( 'failed' ) || self::card_held( $order ) );
	}

	/**
	 * Whether an On hold order holds a card payment (rather than waiting for a transfer or cheque).
	 *
	 * @param WC_Order $order Order.
	 */
	public static function card_held( WC_Order $order ): bool {
		return $order->has_status( 'on-hold' ) && ! in_array( (string) $order->get_payment_method(), array( 'bacs', 'cheque', 'cod', '' ), true ) && ! self::taken( $order );
	}
}
