<?php
/**
 * The weighing role and capabilities.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Install;

/**
 * ADR-005. `lwwp_weigh_orders` opens the weigh list app and records weights; `lwwp_waive_balances` waives a balance
 * instead of sending a pay link. Administrators and shop managers get both. The "Weighing staff" role gets only the
 * first, plus `read` to sign in.
 */
final class Roles {

	public const VERSION        = 1;
	public const VERSION_OPTION = 'lwwp_roles_version';

	public const WEIGHER = 'lwwp_weigher';

	public const CAP_WEIGH = 'lwwp_weigh_orders';
	public const CAP_WAIVE = 'lwwp_waive_balances';

	public const FULL_ACCESS_ROLES = array( 'administrator', 'shop_manager' );

	/**
	 * Every capability the plugin adds.
	 *
	 * @return string[]
	 */
	public static function capabilities(): array {
		return array( self::CAP_WEIGH, self::CAP_WAIVE );
	}

	/**
	 * Adds the role and the capabilities (again, so a later version can change them).
	 */
	public static function install(): void {
		remove_role( self::WEIGHER );
		add_role(
			self::WEIGHER,
			__( 'Weighing staff', 'logicweft-sell-by-weight' ),
			array(
				'read'          => true,
				self::CAP_WEIGH => true,
			)
		);
		foreach ( self::FULL_ACCESS_ROLES as $name ) {
			$role = get_role( $name );
			if ( null !== $role ) {
				foreach ( self::capabilities() as $cap ) {
					$role->add_cap( $cap );
				}
			}
		}
		update_option( self::VERSION_OPTION, self::VERSION, true );
	}

	/**
	 * Installs when the stored version is older (an update does not run the activation hook).
	 */
	public static function maybe_update(): void {
		if ( (int) get_option( self::VERSION_OPTION, 0 ) < self::VERSION ) {
			self::install();
		}
	}

	/**
	 * Removes the role and the capabilities.
	 */
	public static function uninstall(): void {
		remove_role( self::WEIGHER );
		foreach ( self::FULL_ACCESS_ROLES as $name ) {
			$role = get_role( $name );
			if ( null !== $role ) {
				foreach ( self::capabilities() as $cap ) {
					$role->remove_cap( $cap );
				}
			}
		}
		delete_option( self::VERSION_OPTION );
	}
}
