<?php
/**
 * Registers the emails.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Emails;

use LogicWeft\SellByWeight\Settlement\Outcome;
use WC_Order;

/**
 * Adds the plugin's emails to WooCommerce's list and sends the weighed-total email when an order is weighed.
 */
final class Emails {

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_filter( 'woocommerce_email_classes', array( self::class, 'classes' ) );
		add_action( 'lwwp_weighed', array( self::class, 'weighed' ), 20, 2 );
	}

	/**
	 * The email classes.
	 *
	 * @param array<string, object>|mixed $emails WooCommerce's emails.
	 * @return array<string, object>
	 */
	public static function classes( $emails ): array {
		$emails                  = is_array( $emails ) ? $emails : array();
		$emails['lwwp_received'] = new ReceivedEmail();
		$emails['lwwp_weighed']  = new WeighedEmail();
		$emails['lwwp_balance']  = new BalanceEmail();
		return $emails;
	}

	/**
	 * Sends the weighed-total email.
	 *
	 * @param WC_Order|mixed $order   Order.
	 * @param Outcome|mixed  $outcome Outcome.
	 */
	public static function weighed( $order, $outcome ): void {
		unset( $outcome );
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		$emails = WC()->mailer()->get_emails();
		$email  = $emails['lwwp_weighed'] ?? null;
		if ( $email instanceof WeighedEmail ) {
			$email->send_for( $order );
		}
	}
}
