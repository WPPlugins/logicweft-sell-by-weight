<?php
/**
 * The "Awaiting weighing" order status.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Status;

use LogicWeft\SellByWeight\Order\Lines;
use WC_Order;

/**
 * A paid order with lines still to weigh moves to `wc-awaiting-weighing` instead of Processing (spec "Status"), and
 * so does a cash on delivery order. The status counts as paid (`woocommerce_order_is_paid_statuses`), so the order
 * still shows as paid, can be refunded, and keeps its stock reduced. On-hold orders (a held card, a bank transfer)
 * stay On hold until weighed. WooCommerce sends its new-order email only on moves into Processing, Completed or On
 * hold, so this class sends it on the move into Awaiting weighing too, with the customer's own email
 * (Emails\ReceivedEmail). After weighing the order moves on to Processing (Correction\Corrector).
 */
final class AwaitingWeighing {

	public const STATUS = 'awaiting-weighing';
	public const KEY    = 'wc-awaiting-weighing';

	/**
	 * Moves into the status that send the new-order emails.
	 */
	public const ARRIVALS = array( 'pending', 'failed', 'cancelled', 'on-hold' );

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_filter( 'woocommerce_register_shop_order_post_statuses', array( self::class, 'post_status' ) );
		add_filter( 'wc_order_statuses', array( self::class, 'label' ) );
		add_filter( 'woocommerce_order_is_paid_statuses', array( self::class, 'paid' ) );
		add_filter( 'woocommerce_reports_order_statuses', array( self::class, 'reports' ) );
		add_filter( 'woocommerce_payment_complete_order_status', array( self::class, 'after_payment' ), 20, 3 );
		add_filter( 'woocommerce_cod_process_payment_order_status', array( self::class, 'after_cod' ), 20, 2 );
		add_filter( 'woocommerce_email_actions', array( self::class, 'email_actions' ) );
		// An order placed straight into the status (cash on delivery) reduces stock as Processing would.
		add_action( 'woocommerce_order_status_' . self::STATUS, 'wc_maybe_reduce_stock_levels' );
		foreach ( self::ARRIVALS as $from ) {
			add_action( 'woocommerce_order_status_' . $from . '_to_' . self::STATUS . '_notification', array( self::class, 'send_new_order' ), 10, 2 );
		}
		add_action( 'woocommerce_order_status_' . self::STATUS . '_to_cancelled_notification', array( self::class, 'send_cancelled' ), 10, 2 );
	}

	/**
	 * The status's translated name.
	 */
	public static function name(): string {
		return _x( 'Awaiting weighing', 'Order status', 'logicweft-sell-by-weight' );
	}

	/**
	 * Registers the post status (needed under both order storages).
	 *
	 * @param array<string, array<string, mixed>>|mixed $statuses Statuses.
	 * @return array<string, array<string, mixed>>
	 */
	public static function post_status( $statuses ): array {
		$statuses              = is_array( $statuses ) ? $statuses : array();
		$statuses[ self::KEY ] = array(
			'label'                     => self::name(),
			'public'                    => false,
			'exclude_from_search'       => false,
			'show_in_admin_all_list'    => true,
			'show_in_admin_status_list' => true,
			/* translators: %s: number of orders */
			'label_count'               => _n_noop( 'Awaiting weighing <span class="count">(%s)</span>', 'Awaiting weighing <span class="count">(%s)</span>', 'logicweft-sell-by-weight' ),
		);
		return $statuses;
	}

	/**
	 * Adds the status after Processing in WooCommerce's list.
	 *
	 * @param array<string, string>|mixed $statuses Statuses.
	 * @return array<string, string>
	 */
	public static function label( $statuses ): array {
		$statuses = is_array( $statuses ) ? $statuses : array();
		$out      = array();
		foreach ( $statuses as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'wc-processing' === $key ) {
				$out[ self::KEY ] = self::name();
			}
		}
		if ( ! isset( $out[ self::KEY ] ) ) {
			$out[ self::KEY ] = self::name();
		}
		return $out;
	}

	/**
	 * The status counts as paid.
	 *
	 * @param string[]|mixed $statuses Paid statuses (without wc-).
	 * @return string[]
	 */
	public static function paid( $statuses ): array {
		$statuses   = is_array( $statuses ) ? $statuses : array();
		$statuses[] = self::STATUS;
		return array_values( array_unique( $statuses ) );
	}

	/**
	 * Older WooCommerce reports count the status with the paid ones.
	 *
	 * @param string[]|mixed $statuses Statuses.
	 * @return string[]|mixed
	 */
	public static function reports( $statuses ) {
		if ( is_array( $statuses ) && in_array( 'processing', $statuses, true ) ) {
			$statuses[] = self::STATUS;
		}
		return $statuses;
	}

	/**
	 * A paid order with lines to weigh waits for weighing instead of Processing.
	 *
	 * @param string|mixed  $status   Next status.
	 * @param int|mixed     $order_id Order id.
	 * @param WC_Order|bool $order    Order.
	 */
	public static function after_payment( $status, $order_id = 0, $order = false ): string {
		$status = (string) $status;
		if ( 'processing' !== $status ) {
			return $status;
		}
		$order = $order instanceof WC_Order ? $order : wc_get_order( (int) $order_id );
		return $order instanceof WC_Order && Lines::needs_weighing( $order ) ? self::STATUS : $status;
	}

	/**
	 * A cash on delivery order with lines to weigh waits for weighing instead of Processing.
	 *
	 * @param string|mixed   $status Status.
	 * @param WC_Order|mixed $order  Order.
	 */
	public static function after_cod( $status, $order = null ): string {
		$status = (string) $status;
		return 'processing' === $status && $order instanceof WC_Order && Lines::needs_weighing( $order ) ? self::STATUS : $status;
	}

	/**
	 * Lets WooCommerce's mailer hear the moves into and out of the status.
	 *
	 * @param string[]|mixed $actions Email actions.
	 * @return string[]
	 */
	public static function email_actions( $actions ): array {
		$actions = is_array( $actions ) ? $actions : array();
		foreach ( self::ARRIVALS as $from ) {
			$actions[] = 'woocommerce_order_status_' . $from . '_to_' . self::STATUS;
		}
		$actions[] = 'woocommerce_order_status_' . self::STATUS . '_to_cancelled';
		return array_values( array_unique( $actions ) );
	}

	/**
	 * The shop's new-order email (and the customer's, through its own trigger on the same hook).
	 *
	 * @param int|mixed           $order_id Order id.
	 * @param WC_Order|false|null $order    Order.
	 */
	public static function send_new_order( $order_id, $order = null ): void {
		$emails = WC()->mailer()->get_emails();
		$email  = $emails['WC_Email_New_Order'] ?? null;
		if ( is_object( $email ) && method_exists( $email, 'trigger' ) ) {
			$email->trigger( (int) $order_id, $order instanceof WC_Order ? $order : false );
		}
	}

	/**
	 * The shop's cancelled-order email.
	 *
	 * @param int|mixed           $order_id Order id.
	 * @param WC_Order|false|null $order    Order.
	 */
	public static function send_cancelled( $order_id, $order = null ): void {
		$emails = WC()->mailer()->get_emails();
		$email  = $emails['WC_Email_Cancelled_Order'] ?? null;
		if ( is_object( $email ) && method_exists( $email, 'trigger' ) ) {
			$email->trigger( (int) $order_id, $order instanceof WC_Order ? $order : false );
		}
	}
}
