<?php
/**
 * WooCommerce → Settings → Products → Sell by weight.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Admin;

use LogicWeft\SellByWeight\Domain\ProductRule;
use LogicWeft\SellByWeight\Operator\App;
use LogicWeft\SellByWeight\Settings\Settings;

/**
 * ADR-006. A section on WooCommerce's own settings API: its form, its nonce and its capability check (manage_woocommerce).
 * Fields are keys of the one `lwwp_settings` option (`lwwp_settings[charge]`), and the whole option passes
 * Settings::clean() before it is saved. The trade-scale notice heads the section.
 */
final class SettingsSection {

	public const SECTION = 'lwwp';

	/**
	 * Hooks the section.
	 */
	public static function register(): void {
		add_filter( 'woocommerce_get_sections_products', array( self::class, 'sections' ) );
		add_filter( 'woocommerce_get_settings_products', array( self::class, 'settings' ), 10, 2 );
		add_filter( 'pre_update_option_' . Settings::OPTION, array( self::class, 'clean' ), 10, 2 );
	}

	/**
	 * The section tab.
	 *
	 * @param array<string, string>|mixed $sections Sections.
	 * @return array<string, string>|mixed
	 */
	public static function sections( $sections ) {
		if ( is_array( $sections ) ) {
			$sections[ self::SECTION ] = __( 'Sell by weight', 'logicweft-sell-by-weight' );
		}
		return $sections;
	}

	/**
	 * The section's fields.
	 *
	 * @param array<int, array<string, mixed>>|mixed $settings Settings of the current section.
	 * @param string|mixed                           $section  Current section.
	 * @return array<int, array<string, mixed>>|mixed
	 */
	public static function settings( $settings, $section = '' ) {
		if ( self::SECTION !== $section ) {
			return $settings;
		}
		$values = Settings::all();
		$key    = static fn( string $name ): string => Settings::OPTION . '[' . $name . ']';
		return array(
			array(
				'id'    => 'lwwp_section',
				'type'  => 'title',
				'title' => __( 'Sell by weight', 'logicweft-sell-by-weight' ),
				'desc'  => '<strong>' . esc_html( TradeScale::text() ) . '</strong><br><br>'
					. sprintf(
						/* translators: %s: link to the weigh list app. */
						esc_html__( 'Staff weigh orders in the weigh list app: %s. Give them the Weighing staff role, or use a shop manager account.', 'logicweft-sell-by-weight' ),
						'<a href="' . esc_url( App::url() ) . '">' . esc_html( App::url() ) . '</a>'
					),
			),
			array(
				'id'       => $key( Settings::CHARGE ),
				'type'     => 'select',
				'title'    => __( 'What customers pay at checkout', 'logicweft-sell-by-weight' ),
				'desc_tip' => __( 'Charging the highest weight means a correction is almost always a refund. Charging the typical weight means some orders need a balance payment.', 'logicweft-sell-by-weight' ),
				'default'  => ProductRule::CHARGE_MAX,
				'value'    => $values[ Settings::CHARGE ],
				'options'  => array(
					ProductRule::CHARGE_MAX     => __( 'The highest weight (recommended)', 'logicweft-sell-by-weight' ),
					ProductRule::CHARGE_TYPICAL => __( 'The typical weight', 'logicweft-sell-by-weight' ),
				),
			),
			array(
				'id'      => $key( Settings::WAIVE_BELOW ),
				'type'    => 'text',
				/* translators: %s: currency symbol. */
				'title'   => sprintf( __( 'Always waive balances up to (%s)', 'logicweft-sell-by-weight' ), get_woocommerce_currency_symbol() ),
				'desc'    => __( 'When a paid order weighs more than was charged by up to this amount, no balance is asked for. 0 waives none.', 'logicweft-sell-by-weight' ),
				'default' => '0',
				'value'   => $values[ Settings::WAIVE_BELOW ],
				'css'     => 'width: 8em;',
			),
			array(
				'id'      => $key( Settings::SECOND_UNIT ),
				'type'    => 'select',
				'title'   => __( 'Also show the price', 'logicweft-sell-by-weight' ),
				'default' => '',
				'value'   => $values[ Settings::SECOND_UNIT ],
				'options' => array(
					''     => __( 'Only per kg', 'logicweft-sell-by-weight' ),
					'100g' => __( 'Per 100 g as well', 'logicweft-sell-by-weight' ),
					'lb'   => __( 'Per lb as well', 'logicweft-sell-by-weight' ),
				),
			),
			array(
				'id'      => $key( Settings::APP_SLUG ),
				'type'    => 'text',
				'title'   => __( 'Weigh list address', 'logicweft-sell-by-weight' ),
				/* translators: %s: example address. */
				'desc'    => sprintf( __( 'The app opens at %s. Lowercase letters, numbers and hyphens.', 'logicweft-sell-by-weight' ), '<code>' . esc_html( home_url( '/' . $values[ Settings::APP_SLUG ] . '/' ) ) . '</code>' ),
				'default' => 'weigh-list',
				'value'   => $values[ Settings::APP_SLUG ],
				'css'     => 'width: 16em;',
			),
			array(
				'id'   => 'lwwp_section',
				'type' => 'sectionend',
			),
		);
	}

	/**
	 * Keeps only valid values when WooCommerce saves the option.
	 *
	 * @param mixed $value     New value.
	 * @param mixed $old_value Old value.
	 * @return array{charge: string, waive_below: string, second_unit: string, app_slug: string}
	 */
	public static function clean( $value, $old_value ): array {
		$old = is_array( $old_value ) ? $old_value : array();
		return Settings::clean( array_merge( $old, is_array( $value ) ? $value : array() ) );
	}
}
