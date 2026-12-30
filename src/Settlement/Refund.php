<?php
/**
 * Refunds a lighter order.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Settlement;

use LogicWeft\SellByWeight\Display\Prices;
use LogicWeft\SellByWeight\Correction\Difference;
use LogicWeft\SellByWeight\Domain\Money;
use LogicWeft\SellByWeight\Domain\OrderMeta;
use WC_Order;
use WC_Order_Refund;
use WC_Payment_Gateway;
use WP_Error;

/**
 * A per-line WooCommerce refund (quantity 0, an amount and its taxes per line), paid back through the order's payment
 * method when it supports refunds. When it cannot, or refuses, the
 * refund is recorded without a gateway call and the order shows "Refund by hand" with the amount.
 */
final class Refund implements Way {

	/**
	 * Id.
	 */
	public function id(): string {
		return 'refund';
	}

	/**
	 * Applies when the order weighed less.
	 *
	 * @param WC_Order   $order      Order.
	 * @param Difference $difference Difference.
	 * @param bool       $waive      Waive.
	 */
	public function applies( WC_Order $order, Difference $difference, bool $waive ): bool {
		return $difference->total() < 0;
	}

	/**
	 * Refunds.
	 *
	 * @param WC_Order   $order      Order.
	 * @param Difference $difference Difference.
	 */
	public function settle( WC_Order $order, Difference $difference ): Outcome {
		$decimals = wc_get_price_decimals();
		$amount   = Money::decimal( -$difference->total(), $decimals );
		$lines    = array();
		foreach ( $difference->refund_parts() as $item_id => $part ) {
			$lines[ $item_id ] = array(
				'qty'          => 0,
				'refund_total' => Money::decimal( $part['net'], $decimals ),
				'refund_tax'   => array_map( static fn( int $tax ): string => Money::decimal( $tax, $decimals ), $part['taxes'] ),
			);
		}
		$reason  = __( 'Weighed: the order weighs less than was charged.', 'logicweft-sell-by-weight' );
		$gateway = self::gateway( $order );
		$auto    = null !== $gateway && $gateway->supports( 'refunds' ) && $gateway->can_refund_order( $order );
		$refund  = $auto ? self::create( $order, $amount, $lines, $reason, true ) : null;
		if ( $refund instanceof WP_Error ) {
			/* translators: %s: the payment method's message */
			$order->add_order_note( sprintf( __( 'The payment method could not refund the weight difference (%s).', 'logicweft-sell-by-weight' ), $refund->get_error_message() ) );
		}
		if ( $refund instanceof WC_Order_Refund ) {
			return new Outcome( Outcome::REFUNDED, '-' . $amount, $refund->get_id() );
		}
		$manual = self::create( $order, $amount, $lines, $reason, false );
		$order->update_meta_data( OrderMeta::REFUND_BY_HAND, $amount );
		/* translators: %s: the amount, e.g. £1.71 */
		$order->add_order_note( sprintf( __( 'Refund by hand: %s. The payment method cannot refund it, so pay it back to the customer yourself.', 'logicweft-sell-by-weight' ), Prices::text( $amount, $order->get_currency() ) ) );
		return new Outcome( Outcome::REFUND_BY_HAND, '-' . $amount, $manual instanceof WC_Order_Refund ? $manual->get_id() : 0 );
	}

	/**
	 * The order's payment gateway, if it is still installed.
	 *
	 * @param WC_Order $order Order.
	 */
	private static function gateway( WC_Order $order ): ?WC_Payment_Gateway {
		$gateways = WC()->payment_gateways()->payment_gateways();
		$gateway  = $gateways[ $order->get_payment_method() ] ?? null;
		return $gateway instanceof WC_Payment_Gateway ? $gateway : null;
	}

	/**
	 * Records the refund.
	 *
	 * @param WC_Order                         $order   Order.
	 * @param string                           $amount  Decimal amount.
	 * @param array<int, array<string, mixed>> $lines   Line items.
	 * @param string                           $reason  Reason.
	 * @param bool                             $payment Whether the gateway pays it back.
	 * @return WC_Order_Refund|WP_Error
	 */
	private static function create( WC_Order $order, string $amount, array $lines, string $reason, bool $payment ) {
		return wc_create_refund(
			array(
				'order_id'       => $order->get_id(),
				'amount'         => $amount,
				'reason'         => $reason,
				'line_items'     => $lines,
				'refund_payment' => $payment,
				'restock_items'  => false,
			)
		);
	}
}
