<?php
/**
 * The trade-scale notice.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Admin;

/**
 * Spec "Scales: legal for trade": the notice the plugin, its readme and its settings screen show, in the spec's words
 * with the plugin's approved name. It stays a draft until the legal review (decision 8). bin/check-zip.sh checks that
 * the zip carries it.
 */
final class TradeScale {

	/**
	 * The notice.
	 */
	public static function text(): string {
		return __( 'LogicWeft Sell by Weight records the weight shown by your shop’s own scale. It is not a weighing instrument and does not make a scale legal for trade. Use a scale approved for trade in your country, and ask your local weights and measures office whether software connected to it must be certified.', 'logicweft-sell-by-weight' );
	}
}
