<?php
/**
 * The product editor fields.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Catalog;

use LogicWeft\SellByWeight\Domain\ProductRule;
use LogicWeft\SellByWeight\Domain\Weight;
use WC_Product;

/**
 * A "Sell by weight" section in the product editor's General tab (simple products): how it is sold, the unit, and the
 * lowest, typical and highest weight of a piece or step. The product's regular and sale price become the price per
 * unit. Saved with WooCommerce's own product save, after checking its nonce.
 */
final class ProductFields {

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'woocommerce_product_options_pricing', array( self::class, 'fields' ) );
		add_action( 'woocommerce_admin_process_product_object', array( self::class, 'save' ) );
	}

	/**
	 * Prints the fields.
	 */
	public static function fields(): void {
		global $product_object;
		$product = $product_object instanceof WC_Product ? $product_object : null;
		$value   = static fn( string $key ): string => null === $product ? '' : (string) $product->get_meta( $key, true );
		echo '<div class="options_group show_if_simple lwwp-product-fields">';
		woocommerce_wp_select(
			array(
				'id'          => 'lwwp_mode',
				'label'       => __( 'Sell by weight', 'logicweft-sell-by-weight' ),
				'value'       => $value( ProductMeta::MODE ),
				'options'     => array(
					''                 => __( 'No: a fixed price', 'logicweft-sell-by-weight' ),
					ProductRule::PIECE => __( 'By the piece, priced by weight', 'logicweft-sell-by-weight' ),
					ProductRule::STEP  => __( 'Loose, in weight steps', 'logicweft-sell-by-weight' ),
				),
				'desc_tip'    => true,
				'description' => __( 'When sold by weight, the regular and sale price are the price per kg (or per lb), and the customer pays an estimate that is corrected when you weigh the order.', 'logicweft-sell-by-weight' ),
			)
		);
		$units = array( Weight::KG => __( 'kg', 'logicweft-sell-by-weight' ) );
		if ( 'US' === WC()->countries->get_base_country() || Weight::LB === $value( ProductMeta::UNIT ) ) {
			$units[ Weight::LB ] = __( 'lb', 'logicweft-sell-by-weight' );
		}
		woocommerce_wp_select(
			array(
				'id'      => 'lwwp_unit',
				'label'   => __( 'Price per', 'logicweft-sell-by-weight' ),
				'value'   => $value( ProductMeta::UNIT ),
				'options' => $units,
			)
		);
		$fields = array(
			'lwwp_min'     => array( ProductMeta::MIN, __( 'Lowest weight', 'logicweft-sell-by-weight' ), __( 'The least one piece (or one step) can weigh, e.g. 1.4.', 'logicweft-sell-by-weight' ) ),
			'lwwp_typical' => array( ProductMeta::TYPICAL, __( 'Typical weight or step', 'logicweft-sell-by-weight' ), __( 'A piece\'s typical weight, e.g. 1.6; for loose goods, the step the customer picks, e.g. 0.25.', 'logicweft-sell-by-weight' ) ),
			'lwwp_max'     => array( ProductMeta::MAX, __( 'Highest weight', 'logicweft-sell-by-weight' ), __( 'The most one piece (or one step) can weigh, e.g. 1.8. By default the customer pays for this weight and you refund the difference.', 'logicweft-sell-by-weight' ) ),
		);
		foreach ( $fields as $id => $field ) {
			$stored = $value( $field[0] );
			woocommerce_wp_text_input(
				array(
					'id'          => $id,
					'label'       => $field[1],
					'value'       => '' === $stored ? '' : rtrim( rtrim( $stored, '0' ), '.' ),
					'data_type'   => 'decimal',
					'desc_tip'    => true,
					'description' => $field[2],
				)
			);
		}
		echo '<p class="form-field lwwp-trade-scale"><em>' . esc_html( \LogicWeft\SellByWeight\Admin\TradeScale::text() ) . '</em></p>';
		echo '</div>';
	}

	/**
	 * Saves the fields.
	 *
	 * @param WC_Product|mixed $product Product.
	 */
	public static function save( $product ): void {
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		$nonce = isset( $_POST['woocommerce_meta_nonce'] ) ? sanitize_key( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'woocommerce_save_data' ) ) {
			return;
		}
		$read = static fn( string $key ): string => isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
		$mode = $read( 'lwwp_mode' );
		$rule = '' === $mode ? null : ProductRule::make(
			$mode,
			$read( 'lwwp_unit' ),
			Weight::parse( $read( 'lwwp_min' ) ) ?? 0,
			Weight::parse( $read( 'lwwp_typical' ) ) ?? 0,
			Weight::parse( $read( 'lwwp_max' ) ) ?? 0
		);
		if ( '' !== $mode && null === $rule ) {
			\WC_Admin_Meta_Boxes::add_error( __( 'Sell by weight was not saved: the weights must be numbers, with the lowest no more than the typical and the typical no more than the highest.', 'logicweft-sell-by-weight' ) );
			return;
		}
		ProductMeta::store( $product, $rule );
	}
}
