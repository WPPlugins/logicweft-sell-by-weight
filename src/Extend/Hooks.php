<?php
/**
 * The plugin's public hook names.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Extend;

/**
 * Every action and filter the plugin fires for other code (docs/hooks.md, ADR-004). The plugin hooks into each one
 * itself; a unit test keeps this list and docs/hooks.md equal.
 */
final class Hooks {

	/**
	 * Action: an order was weighed and its difference settled (`WC_Order $order`, `Outcome $outcome`). The plugin
	 * sends the Order weighed email on it.
	 */
	public const WEIGHED = 'lwwp_weighed';

	/**
	 * Filter: the ways to settle a paid order's difference (`Way[] $ways`), tried in order. The plugin adds its own
	 * four at priority 10.
	 */
	public const SETTLEMENT_WAYS = 'lwwp_settlement_ways';

	/**
	 * Filter: the panels of the weigh screen (`array $panels`, `WC_Order $order`). The plugin adds its range and slip
	 * panels at priority 10.
	 */
	public const WEIGH_PANELS = 'lwwp_weigh_panels';

	/**
	 * Action: the weigh list app's shell is printing its assets. The plugin enqueues its panels bundle on it.
	 */
	public const OPERATOR_ENQUEUE = 'lwwp_operator_enqueue';

	/**
	 * Filter: the weigh list app's URL slug (`string $slug`, from the settings). The plugin sanitizes the value on it.
	 */
	public const APP_SLUG = 'lwwp_app_slug';

	/**
	 * Every hook name.
	 *
	 * @return string[]
	 */
	public static function all(): array {
		return array( self::WEIGHED, self::SETTLEMENT_WAYS, self::WEIGH_PANELS, self::OPERATOR_ENQUEUE, self::APP_SLUG );
	}
}
