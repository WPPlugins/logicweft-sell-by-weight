<?php
/**
 * The plugin's own panels on the weigh screen.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Weighing;

use LogicWeft\SellByWeight\Order\Display;
use LogicWeft\SellByWeight\Order\Lines;
use LogicWeft\SellByWeight\Printing\PrintPage;
use WC_Order;

/**
 * Fills `lwwp_weigh_panels` (ADR-004) with the plugin's two panels, drawn by the components its panels bundle
 * registers under the same ids:
 * - `slip`: print links for the weigh slip, per order and per line, once the order is weighed;
 * - `estimate`: "What the customer was told", each weighed line's price per unit, weight range, estimated price and
 *   how the final price is worked out, as the customer saw them at checkout.
 */
final class Panels {

	public const ESTIMATE = 'estimate';

	public const SLIP = 'slip';

	/**
	 * Hooks the filter.
	 */
	public static function register(): void {
		add_filter( 'lwwp_weigh_panels', array( self::class, 'slip' ), 10, 2 );
		add_filter( 'lwwp_weigh_panels', array( self::class, 'estimate' ), 10, 2 );
	}

	/**
	 * Adds the slip panel.
	 *
	 * @param array<string, mixed>|mixed $panels Panels so far.
	 * @param WC_Order|mixed             $order  Order.
	 * @return array<string, mixed>
	 */
	public static function slip( $panels, $order ): array {
		$panels = is_array( $panels ) ? $panels : array();
		if ( ! $order instanceof WC_Order ) {
			return $panels;
		}
		$weighed              = Lines::is_weighed( $order );
		$panels[ self::SLIP ] = array(
			'title' => __( 'Weigh slip', 'logicweft-sell-by-weight' ),
			'data'  => array(
				'weighed'  => $weighed,
				'orderUrl' => $weighed ? PrintPage::url( $order->get_id() ) : '',
				'linesUrl' => $weighed ? PrintPage::url( $order->get_id(), true ) : '',
			),
		);
		return $panels;
	}

	/**
	 * Adds the estimate panel.
	 *
	 * @param array<string, mixed>|mixed $panels Panels so far.
	 * @param WC_Order|mixed             $order  Order.
	 * @return array<string, mixed>
	 */
	public static function estimate( $panels, $order ): array {
		$panels = is_array( $panels ) ? $panels : array();
		if ( ! $order instanceof WC_Order ) {
			return $panels;
		}
		$lines = array();
		foreach ( Lines::weighed( $order ) as $item ) {
			$rule = Lines::rule( $item );
			if ( null === $rule ) {
				continue;
			}
			$lines[] = array(
				'title' => Cards::line_title( $item ),
				'rows'  => Display::estimate_rows( $item, $rule, $order ),
			);
		}
		$panels[ self::ESTIMATE ] = array(
			'title' => __( 'What the customer was told', 'logicweft-sell-by-weight' ),
			'data'  => array( 'lines' => $lines ),
		);
		return $panels;
	}
}
