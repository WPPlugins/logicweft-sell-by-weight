<?php
/**
 * The order screen's "Sell by weight" box and the orders list's "Weigh" column.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Admin;

use Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController;
use LogicWeft\SellByWeight\Correction\PaymentState;
use LogicWeft\SellByWeight\Domain\OrderMeta;
use LogicWeft\SellByWeight\Operator\App;
use LogicWeft\SellByWeight\Order\Lines;
use LogicWeft\SellByWeight\Printing\PrintPage;
use LogicWeft\SellByWeight\Settlement\BalanceOrder;
use LogicWeft\SellByWeight\Settlement\Outcome;
use LogicWeft\SellByWeight\Weighing\Cards;
use WC_Order;
use WP_Post;

/**
 * ADR-006: on the orders screen only (guideline 11). The box shows each weighed line's ordered and weighed weight, how
 * the difference was settled, "Refund by hand" with the amount when the payment method could not refund it, the balance
 * order, and the slip links. The column says what is left to do. Works with HPOS and legacy storage.
 */
final class OrderPanel {

	/**
	 * Hooks the box and the column.
	 */
	public static function register(): void {
		add_action( 'add_meta_boxes', array( self::class, 'add_box' ), 10, 2 );
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( self::class, 'columns' ) );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( self::class, 'column' ), 10, 2 );
		add_filter( 'manage_edit-shop_order_columns', array( self::class, 'columns' ) );
		add_action( 'manage_shop_order_posts_custom_column', array( self::class, 'column' ), 10, 2 );
	}

	/**
	 * Adds the box to an order with lines sold by weight.
	 *
	 * @param string|mixed $screen_id Screen or post type.
	 * @param mixed        $subject    Order or post.
	 */
	public static function add_box( $screen_id, $subject = null ): void {
		$order = self::order_of( $subject );
		if ( null === $order || array() === Lines::weighed( $order ) ) {
			return;
		}
		add_meta_box( 'lwwp-weighing', __( 'Sell by weight', 'logicweft-sell-by-weight' ), array( self::class, 'box' ), self::screen(), 'side', 'high' );
	}

	/**
	 * The box.
	 *
	 * @param mixed $subject Order or post.
	 */
	public static function box( $subject ): void {
		$order = self::order_of( $subject );
		if ( null === $order ) {
			return;
		}
		$main = BalanceOrder::main_of( $order );
		if ( null !== $main ) {
			echo '<p>' . esc_html(
				sprintf(
					/* translators: %s: the weighed order's number */
					__( 'The weight balance of order #%s.', 'logicweft-sell-by-weight' ),
					$main->get_order_number()
				)
			) . ' <a href="' . esc_url( $main->get_edit_order_url() ) . '">' . esc_html__( 'Open it', 'logicweft-sell-by-weight' ) . '</a></p>';
		}
		$by_hand = (string) $order->get_meta( OrderMeta::REFUND_BY_HAND, true );
		if ( '' !== $by_hand ) {
			echo '<div class="notice notice-warning inline"><p><strong>' . esc_html(
				sprintf(
					/* translators: %s: amount. */
					__( 'Refund by hand: %s', 'logicweft-sell-by-weight' ),
					wp_strip_all_tags( wc_price( (float) $by_hand, array( 'currency' => $order->get_currency() ) ) )
				)
			) . '</strong><br>' . esc_html__( 'The payment method could not refund the weight difference. Pay it back to the customer yourself.', 'logicweft-sell-by-weight' ) . '</p></div>';
		}
		if ( PaymentState::still_owed( $order ) ) {
			echo '<div class="notice notice-warning inline"><p><strong>' . esc_html__( 'Payment not taken', 'logicweft-sell-by-weight' ) . '</strong><br>' . esc_html__( 'The order is weighed, but the held payment was not taken. Take it before you hand the order over.', 'logicweft-sell-by-weight' ) . '</p></div>';
		}
		echo '<ul>';
		foreach ( Lines::weighed( $order ) as $id => $item ) {
			$line = Cards::line( (int) $id, $item, $order->get_currency() );
			echo '<li><strong>' . esc_html( (string) $line['title'] ) . '</strong><br>';
			echo esc_html(
				null === $line['actual']
					/* translators: 1: charged weight, 2: weight range. */
					? sprintf( __( 'Charged for %1$s (range %2$s). Not weighed yet.', 'logicweft-sell-by-weight' ), $line['orderedText'], $line['rangeText'] )
					/* translators: 1: charged weight, 2: weighed weight, 3: price at the weighed weight. */
					: sprintf( __( 'Charged for %1$s, weighed %2$s: %3$s', 'logicweft-sell-by-weight' ), $line['orderedText'], $line['actualText'], $line['weighedPrice'] )
			);
			echo '</li>';
		}
		echo '</ul>';
		$outcome = Cards::outcome( $order );
		if ( null !== $outcome ) {
			echo '<p>' . esc_html( self::result_text( $outcome ) ) . '</p>';
			echo '<p><a class="button" target="_blank" rel="noopener" href="' . esc_url( PrintPage::url( $order->get_id() ) ) . '">' . esc_html__( 'Print weigh slip', 'logicweft-sell-by-weight' ) . '</a> ';
			echo '<a class="button" target="_blank" rel="noopener" href="' . esc_url( PrintPage::url( $order->get_id(), true ) ) . '">' . esc_html__( 'Print a slip per line', 'logicweft-sell-by-weight' ) . '</a></p>';
		} elseif ( Lines::needs_weighing( $order ) ) {
			echo '<p><a class="button button-primary" href="' . esc_url( App::url() . 'order/' . $order->get_id() ) . '">' . esc_html__( 'Weigh in the weigh list', 'logicweft-sell-by-weight' ) . '</a></p>';
		}
	}

	/**
	 * How the difference was settled, in words.
	 *
	 * @param array<string, mixed> $outcome Cards::outcome().
	 */
	public static function result_text( array $outcome ): string {
		$amount = (string) $outcome['difference'];
		switch ( $outcome['result'] ) {
			case Outcome::RECALCULATED:
				/* translators: %s: order total. */
				return sprintf( __( 'Weighed before payment: the order total is now %s.', 'logicweft-sell-by-weight' ), (string) $outcome['total'] );
			case Outcome::REFUNDED:
				/* translators: %s: amount. */
				return sprintf( __( 'Weighed: %s refunded through the payment method.', 'logicweft-sell-by-weight' ), $amount );
			case Outcome::REFUND_BY_HAND:
				/* translators: %s: amount. */
				return sprintf( __( 'Weighed: %s to refund by hand.', 'logicweft-sell-by-weight' ), $amount );
			case Outcome::BALANCE:
				/* translators: 1: amount, 2: balance order number, 3: its status. */
				return sprintf( __( 'Weighed: a balance of %1$s on order #%2$s (%3$s).', 'logicweft-sell-by-weight' ), $amount, (string) $outcome['balanceNumber'], (string) $outcome['balanceStatus'] );
			case Outcome::WAIVED:
				/* translators: %s: amount. */
				return sprintf( __( 'Weighed: a balance of %s was waived.', 'logicweft-sell-by-weight' ), $amount );
			default:
				return __( 'Weighed: it weighed what was charged.', 'logicweft-sell-by-weight' );
		}
	}

	/**
	 * Adds the column after the status.
	 *
	 * @param array<string, string>|mixed $columns Columns.
	 * @return array<string, string>|mixed
	 */
	public static function columns( $columns ) {
		if ( ! is_array( $columns ) ) {
			return $columns;
		}
		$out = array();
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'order_status' === $key ) {
				$out['lwwp_weigh'] = __( 'Weigh', 'logicweft-sell-by-weight' );
			}
		}
		if ( ! isset( $out['lwwp_weigh'] ) ) {
			$out['lwwp_weigh'] = __( 'Weigh', 'logicweft-sell-by-weight' );
		}
		return $out;
	}

	/**
	 * The column's cell.
	 *
	 * @param string|mixed $column Column.
	 * @param mixed        $subject Order (HPOS) or post id (legacy).
	 */
	public static function column( $column, $subject ): void {
		if ( 'lwwp_weigh' !== $column ) {
			return;
		}
		$order = $subject instanceof WC_Order ? $subject : wc_get_order( is_numeric( $subject ) ? (int) $subject : 0 );
		if ( ! $order instanceof WC_Order || array() === Lines::weighed( $order ) ) {
			echo '&ndash;';
			return;
		}
		$by_hand = (string) $order->get_meta( OrderMeta::REFUND_BY_HAND, true );
		if ( '' !== $by_hand ) {
			echo '<mark class="order-status status-on-hold"><span>' . esc_html(
				sprintf(
					/* translators: %s: amount. */
					__( 'Refund by hand: %s', 'logicweft-sell-by-weight' ),
					wp_strip_all_tags( wc_price( (float) $by_hand, array( 'currency' => $order->get_currency() ) ) )
				)
			) . '</span></mark>';
			return;
		}
		echo Lines::needs_weighing( $order )
			? '<mark class="order-status status-processing"><span>' . esc_html__( 'To weigh', 'logicweft-sell-by-weight' ) . '</span></mark>'
			: esc_html__( 'Weighed', 'logicweft-sell-by-weight' );
	}

	/**
	 * The order of a meta box or column argument.
	 *
	 * @param mixed $subject Order, post or id.
	 */
	private static function order_of( $subject ): ?WC_Order {
		if ( $subject instanceof WC_Order ) {
			return $subject;
		}
		if ( $subject instanceof WP_Post ) {
			$subject = $subject->ID;
		}
		$order = is_numeric( $subject ) ? wc_get_order( (int) $subject ) : false;
		return $order instanceof WC_Order && 'shop_order' === $order->get_type() ? $order : null;
	}

	/**
	 * The order edit screen, on either storage.
	 */
	private static function screen(): string {
		if ( function_exists( 'wc_get_container' ) && class_exists( CustomOrdersTableController::class ) && wc_get_container()->get( CustomOrdersTableController::class )->custom_orders_table_usage_is_enabled() ) {
			return wc_get_page_screen_id( 'shop-order' );
		}
		return 'shop_order';
	}
}
