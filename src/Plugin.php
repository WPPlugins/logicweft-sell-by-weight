<?php
/**
 * Boots the plugin.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight;

/**
 * Registers each area once WooCommerce and the requirements are met.
 */
final class Plugin {

	/**
	 * Whether boot() ran.
	 *
	 * @var bool
	 */
	private static bool $booted = false;

	/**
	 * Registers every area.
	 */
	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;
		Catalog\ProductFields::register();
		Catalog\ProductPage::register();
		Cart\CartPricing::register();
		Cart\ItemData::register();
		Checkout\StoreApi::register();
		Status\AwaitingWeighing::register();
		Order\Display::register();
		Emails\Emails::register();
		Settlement\Ways::register();
		Weighing\Panels::register();
		Weighing\Queue::register();
		Operator\App::register();
		Printing\PrintPage::register();
		Privacy\Privacy::register();
		if ( is_admin() ) {
			Admin\SettingsSection::register();
			Admin\OrderPanel::register();
			Admin\Menu::register();
		}
		Rest\NoCache::register();
		add_action( 'rest_api_init', array( Rest\WeighController::class, 'routes' ) );
		add_action( 'admin_init', array( Install\Roles::class, 'maybe_update' ) );
	}
}
