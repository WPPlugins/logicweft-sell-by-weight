<?php
/**
 * The weigh list app's screens.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Operator;

use LogicWeft\SellByWeight\Install\Roles;
use LogicWeft\SellByWeight\Vendor\WcOpsCore\Operator\Screens\Screen;
use LogicWeft\SellByWeight\Vendor\WcOpsCore\Operator\Screens\ScreenRegistry;

/**
 * ADR-005: the weigh list and the weighed list as tabs, plus More. The weigh screen opens from either list and is no
 * tab of its own.
 */
final class Screens {

	/**
	 * Registers the screens.
	 *
	 * @param ScreenRegistry $registry The app's registry.
	 */
	public static function register( ScreenRegistry $registry ): void {
		$registry->register(
			'weigh-list',
			array(
				'path'       => '/weigh-list',
				'label'      => __( 'Weigh list', 'logicweft-sell-by-weight' ),
				'capability' => Roles::CAP_WEIGH,
				'placement'  => Screen::BAR,
				'priority'   => 10,
			)
		);
		$registry->register(
			'weighed',
			array(
				'path'       => '/weighed',
				'label'      => __( 'Weighed', 'logicweft-sell-by-weight' ),
				'capability' => Roles::CAP_WEIGH,
				'placement'  => Screen::BAR,
				'priority'   => 20,
			)
		);
		$registry->register(
			'more',
			array(
				'path'       => '/more',
				'label'      => __( 'More', 'logicweft-sell-by-weight' ),
				'capability' => Roles::CAP_WEIGH,
				'placement'  => Screen::MORE,
				'priority'   => 900,
			)
		);
	}
}
