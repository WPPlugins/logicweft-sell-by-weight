<?php
/**
 * A line's amounts in minor units.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Correction;

/**
 * A line's subtotal (before discounts) and total (after discounts), each as a net amount and its taxes by tax rate
 * id, all in minor units. Pure.
 */
final class Amounts {

	/**
	 * Amounts.
	 *
	 * @param int             $subtotal       Net subtotal.
	 * @param array<int, int> $subtotal_taxes Subtotal taxes by rate id.
	 * @param int             $total          Net total.
	 * @param array<int, int> $total_taxes    Total taxes by rate id.
	 */
	public function __construct(
		public readonly int $subtotal,
		public readonly array $subtotal_taxes,
		public readonly int $total,
		public readonly array $total_taxes,
	) {}

	/**
	 * The total with tax.
	 */
	public function gross_total(): int {
		return $this->total + array_sum( $this->total_taxes );
	}

	/**
	 * The subtotal with tax.
	 */
	public function gross_subtotal(): int {
		return $this->subtotal + array_sum( $this->subtotal_taxes );
	}
}
