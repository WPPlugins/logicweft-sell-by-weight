<?php
/**
 * Uninstall: removes the plugin's settings, its staff capability and its options. Weights recorded on orders stay
 * with the orders, as they are part of each order's record of what was charged and refunded.
 *
 * @package LogicWeft\SellByWeight
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/logicweft-sell-by-weight-autoload.php';

\LogicWeft\SellByWeight\Install\Installer::uninstall();
