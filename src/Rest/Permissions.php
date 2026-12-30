<?php
/**
 * REST permission callbacks.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Rest;

use WP_Error;

/**
 * Every `lwwp/v1` route checks a plugin capability. Staff use cookie authentication with the wp_rest nonce, which
 * WordPress verifies before the callback runs.
 */
final class Permissions {

	/**
	 * A callback allowing users with a capability.
	 *
	 * @param string $capability Capability.
	 * @return callable(): (bool|WP_Error)
	 */
	public static function capability( string $capability ): callable {
		return static function () use ( $capability ) {
			if ( current_user_can( $capability ) ) {
				return true;
			}
			return new WP_Error( 'lwwp_forbidden', __( 'You do not have permission to do that.', 'logicweft-sell-by-weight' ), array( 'status' => rest_authorization_required_code() ) );
		};
	}
}
