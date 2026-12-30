<?php
/**
 * The weigh slip print view.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Printing;

use LogicWeft\SellByWeight\Install\Roles;
use LogicWeft\SellByWeight\Rest\NoCache;
use WC_Order;

/**
 * `admin-post.php?action=lwwp_print&order={id}[&lines=1]` with the `lwwp_print` nonce (Bakery's PrintPage pattern): a
 * plain document the browser prints. Opens the print dialog on load. Needs the weigh capability or WooCommerce's
 * edit_shop_orders, so the order screen in wp-admin can print it too.
 */
final class PrintPage {

	public const ACTION = 'lwwp_print';

	public const HANDLE = 'lwwp-print';

	/**
	 * Hooks the admin-post action.
	 */
	public static function register(): void {
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'serve' ) );
	}

	/**
	 * The print URL for an order, unescaped.
	 *
	 * @param int  $order_id Order id.
	 * @param bool $per_line One slip per line.
	 */
	public static function url( int $order_id, bool $per_line = false ): string {
		$args = array(
			'action'   => self::ACTION,
			'order'    => $order_id,
			'_wpnonce' => wp_create_nonce( self::ACTION ),
		);
		if ( $per_line ) {
			$args['lines'] = 1;
		}
		// Not wp_nonce_url(), which returns the URL HTML-escaped: this one goes into JSON and into esc_url() later.
		return add_query_arg( $args, admin_url( 'admin-post.php' ) );
	}

	/**
	 * Serves the view.
	 */
	public static function serve(): void {
		check_admin_referer( self::ACTION );
		if ( ! current_user_can( Roles::CAP_WEIGH ) && ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( esc_html__( 'You do not have permission to print this.', 'logicweft-sell-by-weight' ), '', array( 'response' => 403 ) );
		}
		$id       = isset( $_GET['order'] ) ? absint( wp_unslash( $_GET['order'] ) ) : 0;
		$per_line = isset( $_GET['lines'] ) && '1' === sanitize_key( wp_unslash( $_GET['lines'] ) );
		$order    = wc_get_order( $id );
		if ( ! $order instanceof WC_Order || 'shop_order' !== $order->get_type() ) {
			wp_die( esc_html__( 'That order was not found.', 'logicweft-sell-by-weight' ), '', array( 'response' => 404 ) );
		}
		NoCache::send();
		self::assets();
		load_template(
			LWWP_PATH . 'templates/print/slips.php',
			false,
			array(
				'title' => sprintf(
					/* translators: %s: order number. */
					__( 'Weigh slip, order #%s', 'logicweft-sell-by-weight' ),
					$order->get_order_number()
				),
				'slips' => Slips::of( $order, $per_line ),
			)
		);
		exit;
	}

	/**
	 * The view's inline style and print script, registered with WordPress.
	 */
	private static function assets(): void {
		wp_register_style( self::HANDLE, false, array(), LWWP_VERSION );
		wp_add_inline_style( self::HANDLE, self::css() );
		wp_register_script( self::HANDLE, false, array(), LWWP_VERSION, true );
		wp_add_inline_script( self::HANDLE, 'document.querySelectorAll("[data-lwwp-print]").forEach(function(b){b.addEventListener("click",function(){window.print();});});window.addEventListener("load",function(){setTimeout(function(){window.print();},150);});' );
	}

	/**
	 * Print styles: one slip per page, large weight and price.
	 */
	private static function css(): string {
		return 'body{font:14px/1.4 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#111;margin:24px}'
			. '.lwwp-slip{max-width:420px;border:1px solid #111;padding:12px 16px;margin-bottom:24px;page-break-after:always;break-after:page}'
			. '.lwwp-slip:last-child{page-break-after:auto;break-after:auto}'
			. '.lwwp-slip h1{font-size:16px;margin:0}.lwwp-slip-meta{margin:2px 0 8px;color:#444}'
			. '.lwwp-slip table{border-collapse:collapse;width:100%}.lwwp-slip th,.lwwp-slip td{text-align:start;padding:4px 0;border-bottom:1px solid #ccc;vertical-align:top}'
			. '.lwwp-slip .lwwp-num{text-align:end;font-variant-numeric:tabular-nums;white-space:nowrap;padding-inline-start:8px}'
			. '.lwwp-slip-one dt{font-weight:600}.lwwp-slip-one dd{margin:0 0 6px;font-size:22px;font-weight:700}'
			. '.lwwp-print-bar{margin-bottom:16px}.lwwp-print-bar button{font:inherit;padding:10px 16px;min-height:44px}'
			. '@media print{.lwwp-print-bar{display:none}body{margin:0}.lwwp-slip{margin:0 0 8px}}';
	}
}
