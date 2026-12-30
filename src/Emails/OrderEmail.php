<?php
/**
 * Shared body of the plugin's customer emails.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Emails;

use WC_Email;
use WC_Order;

/**
 * A WooCommerce customer email about one order, editable and switchable under WooCommerce → Settings → Emails like
 * the others. The body is a few paragraphs (paragraphs()) and WooCommerce's own order table, which shows each
 * weighed line's weights and prices (Order\Display).
 */
abstract class OrderEmail extends WC_Email {

	/**
	 * Sets the shared fields.
	 */
	public function __construct() {
		$this->customer_email = true;
		$this->placeholders   = array(
			'{order_number}' => '',
			'{order_date}'   => '',
		);
		parent::__construct();
	}

	/**
	 * The paragraphs above the order table, plain text.
	 *
	 * @param WC_Order $order Order.
	 * @return string[]
	 */
	abstract protected function paragraphs( WC_Order $order ): array;

	/**
	 * A link to show below the paragraphs, as [url, words], or null.
	 *
	 * @param WC_Order $order Order.
	 * @return array{0: string, 1: string}|null
	 */
	protected function link( WC_Order $order ): ?array {
		unset( $order );
		return null;
	}

	/**
	 * Sends the email for an order; true when it went.
	 *
	 * @param WC_Order $order Order.
	 */
	public function send_for( WC_Order $order ): bool {
		$this->setup_locale();
		$this->object                         = $order;
		$this->recipient                      = $order->get_billing_email();
		$this->placeholders['{order_number}'] = (string) $order->get_order_number();
		$created                              = $order->get_date_created();
		$this->placeholders['{order_date}']   = null === $created ? '' : wc_format_datetime( $created );
		$sent                                 = false;
		if ( $this->is_enabled() && '' !== (string) $this->get_recipient() ) {
			$sent = (bool) $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		}
		$this->restore_locale();
		return $sent;
	}

	/**
	 * HTML content.
	 */
	public function get_content_html(): string {
		$order = $this->object instanceof WC_Order ? $this->object : null;
		ob_start();
		wc_get_template(
			'emails/email-header.php',
			array(
				'email_heading' => $this->get_heading(),
				'email'         => $this,
			)
		);
		if ( null !== $order ) {
			foreach ( $this->paragraphs( $order ) as $paragraph ) {
				echo '<p>' . esc_html( $paragraph ) . '</p>';
			}
			$link = $this->link( $order );
			if ( null !== $link ) {
				echo '<p><a class="link" href="' . esc_url( $link[0] ) . '">' . esc_html( $link[1] ) . '</a></p>';
			}
			$mailer = WC()->mailer();
			$mailer->order_details( $order, false, false, $this );
			$mailer->order_meta( $order, false, false );
			$mailer->customer_details( $order, false, false );
		}
		$additional = (string) $this->get_additional_content();
		if ( '' !== $additional ) {
			echo wp_kses_post( wpautop( wptexturize( $additional ) ) );
		}
		wc_get_template( 'emails/email-footer.php', array( 'email' => $this ) );
		return (string) ob_get_clean();
	}

	/**
	 * Plain text content.
	 */
	public function get_content_plain(): string {
		$order = $this->object instanceof WC_Order ? $this->object : null;
		ob_start();
		echo esc_html( wp_strip_all_tags( $this->get_heading() ) ) . "\n\n";
		if ( null !== $order ) {
			echo esc_html( implode( "\n\n", $this->paragraphs( $order ) ) ) . "\n\n";
			$link = $this->link( $order );
			if ( null !== $link ) {
				echo esc_html( $link[1] ) . ': ' . esc_url_raw( $link[0] ) . "\n\n";
			}
			$mailer = WC()->mailer();
			$mailer->order_details( $order, false, true, $this );
			$mailer->order_meta( $order, false, true );
			$mailer->customer_details( $order, false, true );
		}
		$additional = (string) $this->get_additional_content();
		if ( '' !== $additional ) {
			echo esc_html( wp_strip_all_tags( wptexturize( $additional ) ) ) . "\n";
		}
		return (string) ob_get_clean();
	}
}
