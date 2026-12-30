<?php
/**
 * How a weighed order's difference was settled.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Settlement;

/**
 * The result of weighing an order. `result` is one of the constants; `difference` is the order's difference with tax
 * in the store currency (negative when it weighed less); `refund_id` and `balance_order_id` are set when one was made.
 */
final class Outcome {

	/** Not paid yet: the order's lines and totals were recalculated before payment. */
	public const RECALCULATED = 'recalculated';
	/** Paid, and it weighed exactly what was charged. */
	public const EXACT = 'exact';
	/** Paid and lighter: refunded through the payment method. */
	public const REFUNDED = 'refunded';
	/** Paid and lighter: the payment method could not refund it, so the shop refunds it by hand. */
	public const REFUND_BY_HAND = 'refund_by_hand';
	/** Paid and heavier: a balance order with a pay link. */
	public const BALANCE = 'balance';
	/** Paid and heavier: the shop waived the balance. */
	public const WAIVED = 'waived';

	/**
	 * An outcome.
	 *
	 * @param string $result           A constant.
	 * @param string $difference       Decimal string, negative when lighter.
	 * @param int    $refund_id        WooCommerce refund id, or 0.
	 * @param int    $balance_order_id Balance order id, or 0.
	 */
	public function __construct(
		public readonly string $result,
		public readonly string $difference,
		public readonly int $refund_id = 0,
		public readonly int $balance_order_id = 0,
	) {}

	/**
	 * As an array for the REST response and the order meta.
	 *
	 * @return array{result: string, difference: string, refund_id: int, balance_order_id: int}
	 */
	public function to_array(): array {
		return array(
			'result'           => $this->result,
			'difference'       => $this->difference,
			'refund_id'        => $this->refund_id,
			'balance_order_id' => $this->balance_order_id,
		);
	}
}
