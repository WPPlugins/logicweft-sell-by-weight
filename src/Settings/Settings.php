<?php
/**
 * The plugin's settings.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Settings;

use LogicWeft\SellByWeight\Domain\ProductRule;

/**
 * One option, `lwwp_settings`, with a default for every field. Read through get(); saved through save(), which keeps
 * only known fields with valid values.
 */
final class Settings {

	public const OPTION = 'lwwp_settings';

	/** What the customer pays at checkout: ProductRule::CHARGE_MAX (default) or CHARGE_TYPICAL. */
	public const CHARGE = 'charge';

	/** Balances up to this amount (a decimal string in the store currency) are waived; "0" waives none. */
	public const WAIVE_BELOW = 'waive_below';

	/** A second unit price shown beside the main one: '' (none), '100g' or 'lb'. */
	public const SECOND_UNIT = 'second_unit';

	/** The weigh list app's URL slug. */
	public const APP_SLUG = 'app_slug';

	/**
	 * Defaults.
	 *
	 * @return array{charge: string, waive_below: string, second_unit: string, app_slug: string}
	 */
	public static function defaults(): array {
		return array(
			self::CHARGE      => ProductRule::CHARGE_MAX,
			self::WAIVE_BELOW => '0',
			self::SECOND_UNIT => '',
			self::APP_SLUG    => 'weigh-list',
		);
	}

	/**
	 * All settings, defaults filled in.
	 *
	 * @return array{charge: string, waive_below: string, second_unit: string, app_slug: string}
	 */
	public static function all(): array {
		$saved = get_option( self::OPTION, array() );
		return self::clean( is_array( $saved ) ? $saved : array() );
	}

	/**
	 * One setting.
	 *
	 * @param string $key A constant of this class.
	 */
	public static function get( string $key ): string {
		return (string) ( self::all()[ $key ] ?? '' );
	}

	/**
	 * Saves settings (unknown keys and invalid values are dropped for their defaults).
	 *
	 * @param array<string, mixed> $values Values.
	 */
	public static function save( array $values ): void {
		update_option( self::OPTION, self::clean( array_merge( self::all(), $values ) ), true );
	}

	/**
	 * Valid values only, defaults for the rest. Pure.
	 *
	 * @param array<string, mixed> $values Values.
	 * @return array{charge: string, waive_below: string, second_unit: string, app_slug: string}
	 */
	public static function clean( array $values ): array {
		$out    = self::defaults();
		$charge = is_string( $values[ self::CHARGE ] ?? null ) ? $values[ self::CHARGE ] : '';
		if ( in_array( $charge, array( ProductRule::CHARGE_MAX, ProductRule::CHARGE_TYPICAL ), true ) ) {
			$out[ self::CHARGE ] = $charge;
		}
		$waive = is_scalar( $values[ self::WAIVE_BELOW ] ?? null ) ? str_replace( ',', '.', trim( (string) $values[ self::WAIVE_BELOW ] ) ) : '';
		if ( 1 === preg_match( '/^\d{1,6}(\.\d{1,4})?$/', $waive ) ) {
			$out[ self::WAIVE_BELOW ] = $waive;
		}
		$second = is_string( $values[ self::SECOND_UNIT ] ?? null ) ? $values[ self::SECOND_UNIT ] : '';
		if ( in_array( $second, array( '', '100g', 'lb' ), true ) ) {
			$out[ self::SECOND_UNIT ] = $second;
		}
		$slug = is_string( $values[ self::APP_SLUG ] ?? null ) ? strtolower( trim( $values[ self::APP_SLUG ] ) ) : '';
		if ( 1 === preg_match( '/^[a-z0-9][a-z0-9-]{1,40}$/', $slug ) ) {
			$out[ self::APP_SLUG ] = $slug;
		}
		return $out;
	}
}
