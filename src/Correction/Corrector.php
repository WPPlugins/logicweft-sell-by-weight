<?php
/**
 * Records the weights of an order and corrects it.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Correction;

use LogicWeft\SellByWeight\Display\Prices;
use Automattic\WooCommerce\Caches\OrderCache;
use LogicWeft\SellByWeight\Domain\LineMeta;
use LogicWeft\SellByWeight\Domain\Money;
use LogicWeft\SellByWeight\Domain\OrderMeta;
use LogicWeft\SellByWeight\Domain\Weight;
use LogicWeft\SellByWeight\Order\Lines;
use LogicWeft\SellByWeight\Settlement\Outcome;
use LogicWeft\SellByWeight\Settlement\Ways;
use LogicWeft\SellByWeight\Status\AwaitingWeighing;
use LogicWeft\SellByWeight\Weighing\OrderLock;
use LogicWeft\SellByWeight\Weighing\WeighError;
use WC_Order;
use WC_Order_Item_Product;

/**
 * Spec "The correction". Under the order's lock, with the order read fresh: every weighed line gets its actual
 * weight, and the difference is booked exactly once, so the order's refundable amount always equals what was taken.
 *
 * - Not paid yet (PaymentState): each weighed line's subtotal, total and taxes are set from its actual weight and the
 *   order's totals are recalculated, so the gateway's own capture or the customer's later payment takes the corrected
 *   total. No refund is booked.
 * - Paid: the order keeps its totals as charged, and the difference is settled by the first settlement way that
 *   applies (Settlement\Ways): a refund, a waived balance or a balance order.
 *
 * Either way an order note records before and after, and the line meta records the actual weight, who weighed it and
 * when. An order Awaiting weighing then moves on to Processing; `lwwp_weighed` fires.
 */
final class Corrector {

	/**
	 * Weighs an order.
	 *
	 * @param int                $order_id Order id.
	 * @param array<int, string> $weights  Typed weight per weighed line (item id => "1.62"), in the line's unit.
	 * @param bool               $confirm  Whether staff confirmed readings outside a line's range.
	 * @param bool               $waive    Whether to waive a balance.
	 * @param int                $user_id  Who weighed.
	 * @throws WeighError When the weights cannot be recorded.
	 */
	public static function weigh( int $order_id, array $weights, bool $confirm, bool $waive, int $user_id ): Outcome {
		$outcome = OrderLock::with(
			$order_id,
			static function () use ( $order_id, $weights, $confirm, $waive, $user_id ): Outcome {
				$order   = self::fresh( $order_id );
				$actuals = self::actuals( $order, $weights, $confirm );
				if ( HeldCapture::comes_first( $order ) ) {
					if ( ! HeldCapture::take_first( $order ) ) {
						$error = new WeighError( WeighError::NOT_TAKEN );
						throw $error;
					}
					$order = self::fresh( $order_id );
				}
				return self::apply( $order, $actuals, $waive, $user_id );
			}
		);
		return $outcome instanceof Outcome ? $outcome : new Outcome( Outcome::EXACT, '0' );
	}

	/**
	 * The order, read from the database rather than the object cache.
	 *
	 * @param int $order_id Order id.
	 * @throws WeighError When it is not an order.
	 */
	private static function fresh( int $order_id ): WC_Order {
		// Another request may have weighed the order while this one waited for the lock: drop every copy of the order,
		// its lines and their meta this request holds in memory (a persistent object cache was updated by that save).
		if ( function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_runtime' ) ) {
			wp_cache_flush_runtime();
		} else {
			wp_cache_flush();
		}
		if ( class_exists( OrderCache::class ) ) {
			wc_get_container()->get( OrderCache::class )->remove( $order_id );
		}
		clean_post_cache( $order_id );
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order || 'shop_order' !== $order->get_type() ) {
			$error = new WeighError( WeighError::NOT_FOUND );
			throw $error;
		}
		return $order;
	}

	/**
	 * Parses and checks the weights.
	 *
	 * @param WC_Order           $order   Order.
	 * @param array<int, string> $weights Typed weights.
	 * @param bool               $confirm Readings outside the range confirmed.
	 * @return array<int, int> Item id => actual weight, thousandths.
	 * @throws WeighError When a weight is missing or invalid, a reading is out of range, or the order is weighed.
	 */
	public static function actuals( WC_Order $order, array $weights, bool $confirm ): array {
		$lines = Lines::weighed( $order );
		if ( array() === $lines ) {
			$error = new WeighError( WeighError::NOT_WEIGHABLE );
			throw $error;
		}
		if ( ! Lines::needs_weighing( $order ) ) {
			$error = new WeighError( WeighError::ALREADY );
			throw $error;
		}
		if ( $order->has_status( array( 'cancelled', 'refunded', 'failed', 'trash', 'checkout-draft' ) ) ) {
			$error = new WeighError( WeighError::NOT_WEIGHABLE );
			throw $error;
		}
		$out     = array();
		$outside = array();
		foreach ( $lines as $id => $item ) {
			if ( ! isset( $weights[ $id ] ) ) {
				$error = new WeighError( WeighError::MISSING, array( 'item_id' => $id ) );
				throw $error;
			}
			$actual = Weight::parse( (string) $weights[ $id ] );
			if ( null === $actual ) {
				$error = new WeighError( WeighError::INVALID, array( 'item_id' => $id ) );
				throw $error;
			}
			$rule = Lines::rule( $item );
			if ( null !== $rule ) {
				list( $low, $high ) = $rule->range( (int) $item->get_quantity() );
				if ( $actual < $low || $actual > $high ) {
					$outside[] = $id;
				}
			}
			$out[ $id ] = $actual;
		}
		if ( array() !== $outside && ! $confirm ) {
			$error = new WeighError( WeighError::OUT_OF_RANGE, array( 'item_ids' => $outside ) );
			throw $error;
		}
		return $out;
	}

	/**
	 * Corrects the order.
	 *
	 * @param WC_Order        $order   Order.
	 * @param array<int, int> $actuals Item id => actual weight.
	 * @param bool            $waive   Waive a balance.
	 * @param int             $user_id Who weighed.
	 */
	private static function apply( WC_Order $order, array $actuals, bool $waive, int $user_id ): Outcome {
		$decimals  = wc_get_price_decimals();
		$inclusive = (bool) $order->get_prices_include_tax();
		$coupons   = Coupons::info( $order );
		$held      = PaymentState::card_held( $order );
		$taken     = PaymentState::taken( $order );
		$before    = (string) $order->get_total();
		$lines     = array();
		foreach ( Lines::weighed( $order ) as $id => $item ) {
			$old          = TaxRates::amounts( $item, $decimals );
			$unit         = Money::minor( (string) $item->get_meta( LineMeta::UNIT_PRICE, true ), $decimals );
			$new          = LineMath::at_actual( $old, $unit, Lines::ordered( $item ), $actuals[ $id ], $inclusive, $coupons['percent_bp'], $coupons['has_fixed'], TaxRates::for_item( $item, $decimals ) );
			$lines[ $id ] = array(
				'old'       => $old,
				'new'       => $new,
				'tax_class' => (string) $item->get_tax_class(),
			);
		}
		$difference = new Difference( $lines );

		// A gateway never captures more than it holds (ADR-002). A held card that weighs more in all
		// is captured as charged, and the balance is settled like a paid order's: a balance order or a waiver.
		if ( $taken || ( $held && $difference->total() > 0 ) ) {
			$outcome = self::settle( $order, $difference, $waive );
		} else {
			self::recalculate( $order, $lines );
			$outcome = new Outcome( Outcome::RECALCULATED, Money::decimal( Money::minor( (string) $order->get_total(), $decimals ) - Money::minor( $before, $decimals ), $decimals ) );
		}

		$now = time();
		foreach ( Lines::weighed( $order ) as $id => $item ) {
			$item->update_meta_data( LineMeta::ACTUAL, Weight::to_decimal( $actuals[ $id ] ) );
			$item->update_meta_data( LineMeta::FINAL_PRICE, Money::decimal( $lines[ $id ]['new']->gross_subtotal(), $decimals ) );
			$item->update_meta_data( LineMeta::WEIGHED_BY, (string) $user_id );
			$item->update_meta_data( LineMeta::WEIGHED_AT, (string) $now );
			$item->update_meta_data( LineMeta::SETTLED, $outcome->result );
			$item->save_meta_data();
		}
		$order->delete_meta_data( OrderMeta::TO_WEIGH );
		$order->update_meta_data( OrderMeta::WEIGHED_AT, (string) $now );
		$order->update_meta_data( OrderMeta::RESULT, $outcome->result );
		$order->update_meta_data( OrderMeta::DIFFERENCE, $outcome->difference );
		$order->add_order_note( self::note( $order, $actuals, $before, $outcome ), 0, true );
		$order->save();

		if ( $order->has_status( AwaitingWeighing::STATUS ) ) {
			$order->update_status( 'processing', __( 'Weighed.', 'logicweft-sell-by-weight' ) );
		} elseif ( $held || ( $taken && $order->has_status( 'on-hold' ) ) ) {
			HeldCapture::capture( $order );
		}

		/**
		 * An order was weighed and its difference settled. The plugin sends the weighed-total email on it.
		 *
		 * @since 1.0.0
		 * @param WC_Order $order   The order.
		 * @param Outcome  $outcome How the difference was settled.
		 */
		do_action( 'lwwp_weighed', $order, $outcome ); // Hooks::WEIGHED.
		return $outcome;
	}

	/**
	 * Settles a paid order's difference with the first way that applies.
	 *
	 * @param WC_Order   $order      Order.
	 * @param Difference $difference Difference.
	 * @param bool       $waive      Waive a balance.
	 */
	private static function settle( WC_Order $order, Difference $difference, bool $waive ): Outcome {
		foreach ( Ways::all() as $way ) {
			if ( $way->applies( $order, $difference, $waive ) ) {
				return $way->settle( $order, $difference );
			}
		}
		return new Outcome( Outcome::EXACT, Money::decimal( $difference->total(), wc_get_price_decimals() ) );
	}

	/**
	 * Sets the weighed lines' amounts and recalculates the order before payment.
	 *
	 * @param WC_Order                                                         $order Order.
	 * @param array<int, array{old: Amounts, new: Amounts, tax_class: string}> $lines Lines.
	 */
	private static function recalculate( WC_Order $order, array $lines ): void {
		$decimals = wc_get_price_decimals();
		$as_text  = static fn( array $taxes ): array => array_map( static fn( int $tax ): string => Money::decimal( $tax, $decimals ), $taxes );
		foreach ( $lines as $id => $line ) {
			$item = $order->get_item( $id, false );
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}
			$item->set_subtotal( Money::decimal( $line['new']->subtotal, $decimals ) );
			$item->set_total( Money::decimal( $line['new']->total, $decimals ) );
			$item->set_taxes(
				array(
					'subtotal' => $as_text( $line['new']->subtotal_taxes ),
					'total'    => $as_text( $line['new']->total_taxes ),
				)
			);
			$item->save();
		}
		$order->update_taxes();
		$order->calculate_totals( false );
		$discount     = Money::minor( (string) $order->get_discount_total(), $decimals );
		$discount_tax = Money::minor( (string) $order->get_discount_tax(), $decimals );
		Coupons::rescale( $order, $discount, $discount_tax );
	}

	/**
	 * The order note: each line's ordered and actual weight, and the totals before and after.
	 *
	 * @param WC_Order        $order   Order.
	 * @param array<int, int> $actuals Actual weights.
	 * @param string          $before  Total before.
	 * @param Outcome         $outcome Outcome.
	 */
	private static function note( WC_Order $order, array $actuals, string $before, Outcome $outcome ): string {
		$point = wc_get_price_decimal_separator();
		$rows  = array();
		foreach ( Lines::weighed( $order ) as $id => $item ) {
			$unit   = Lines::unit( $item );
			$rows[] = sprintf(
				/* translators: 1: product name, 2: weight charged at checkout, 3: weighed weight */
				__( '%1$s: charged for %2$s, weighed %3$s', 'logicweft-sell-by-weight' ),
				$item->get_name(),
				Weight::format( Lines::ordered( $item ), $unit, $point ),
				Weight::format( $actuals[ $id ], $unit, $point )
			);
		}
		$price = static fn( string $amount ): string => Prices::text( $amount, $order->get_currency() );
		if ( Outcome::RECALCULATED === $outcome->result ) {
			/* translators: 1: order total before, 2: order total after */
			$rows[] = sprintf( __( 'Order total corrected before payment: %1$s → %2$s.', 'logicweft-sell-by-weight' ), $price( $before ), $price( (string) $order->get_total() ) );
		} else {
			/* translators: 1: amount charged, 2: the difference */
			$rows[] = sprintf( __( 'Charged %1$s; weight difference %2$s.', 'logicweft-sell-by-weight' ), $price( $before ), $price( $outcome->difference ) );
		}
		return implode( "\n", $rows );
	}
}
