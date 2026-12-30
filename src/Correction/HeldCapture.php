<?php
/**
 * Takes a held card payment after weighing.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Correction;

use WC_Order;

/**
 * After a held card order is corrected, its payment is taken at the corrected total (spec decision 5). WooPayments
 * captures with its gateway's capture_charge() (its "Capture charge" order action); Stripe and PayPal Payments capture
 * when the order moves to Processing. All three capture the order's total. Moving the order to Processing is the
 * shop's normal next step, so it is done for every held card order, but never when the payment was not taken.
 *
 * Square always captures all it holds, and refuses a partial refund before that. Its held payments are captured first,
 * as charged, and the order is then corrected like a paid one.
 */
final class HeldCapture {

	/**
	 * PayPal Payments' record of an authorized payment: 'false' until it is captured.
	 */
	private const PAYPAL_CAPTURED = '_ppcp_paypal_captured';

	/**
	 * Captures and moves the order on.
	 *
	 * @param WC_Order $order Corrected order, On hold.
	 */
	public static function capture( WC_Order $order ): void {
		if ( str_starts_with( (string) $order->get_payment_method(), 'woocommerce_payments' ) && 'requires_capture' === (string) $order->get_meta( '_intention_status', true ) ) {
			$gateway = self::gateway( $order );
			$result  = is_object( $gateway ) && method_exists( $gateway, 'capture_charge' ) ? $gateway->capture_charge( $order ) : array();
			if ( ! is_array( $result ) || 'succeeded' !== ( $result['status'] ?? '' ) ) {
				self::not_taken( $order->get_id() );
				return;
			}
		}
		$order = wc_get_order( $order->get_id() );
		if ( $order instanceof WC_Order && $order->has_status( 'on-hold' ) ) {
			$order->update_status( 'processing', self::comes_first( $order ) ? __( 'Weighed.', 'logicweft-sell-by-weight' ) : __( 'Weighed: taking the held payment at the corrected total.', 'logicweft-sell-by-weight' ) );
		}
		// PayPal Payments can be set to capture only by hand.
		$order = wc_get_order( $order instanceof WC_Order ? $order->get_id() : 0 );
		if ( $order instanceof WC_Order && $order->has_status( 'processing' ) && 'false' === (string) $order->get_meta( self::PAYPAL_CAPTURED, true ) ) {
			self::not_taken( $order->get_id() );
		}
	}

	/**
	 * Whether the order's held payment has to be taken before the order is corrected.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function comes_first( WC_Order $order ): bool {
		return $order->has_status( 'on-hold' ) && in_array( (string) $order->get_payment_method(), PaymentState::HELD_AS_TAKEN, true );
	}

	/**
	 * Takes a held payment in full before the correction. The order stays On hold until it is weighed.
	 *
	 * @param WC_Order $order Order.
	 * @return bool Whether the payment is taken.
	 */
	public static function take_first( WC_Order $order ): bool {
		$gateway = self::gateway( $order );
		$handler = is_object( $gateway ) && method_exists( $gateway, 'get_capture_handler' ) ? $gateway->get_capture_handler() : null;
		if ( ! is_object( $handler ) || ! method_exists( $handler, 'is_order_captured' ) || ! method_exists( $handler, 'maybe_perform_capture' ) ) {
			return false;
		}
		if ( $handler->is_order_captured( $order ) ) {
			return true;
		}
		$stay = static fn(): string => 'on-hold';
		add_filter( 'woocommerce_payment_complete_order_status', $stay, 99 );
		try {
			return true === $handler->maybe_perform_capture( $order );
		} finally {
			remove_filter( 'woocommerce_payment_complete_order_status', $stay, 99 );
		}
	}

	/**
	 * Keeps the order On hold and says why.
	 *
	 * @param int $order_id Order id.
	 */
	private static function not_taken( int $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		$note = __( 'Weighed, but the held payment was not taken. Take the payment from the order actions before you hand the order over.', 'logicweft-sell-by-weight' );
		if ( $order->has_status( 'processing' ) ) {
			$order->update_status( 'on-hold', $note );
			return;
		}
		$order->add_order_note( $note );
	}

	/**
	 * The order's payment gateway, if it is still installed.
	 *
	 * @param WC_Order $order Order.
	 */
	private static function gateway( WC_Order $order ): ?object {
		return WC()->payment_gateways()->payment_gateways()[ $order->get_payment_method() ] ?? null;
	}
}
