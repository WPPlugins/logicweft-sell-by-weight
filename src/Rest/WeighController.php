<?php
/**
 * The weigh list routes: `lwwp/v1/ops/*`.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Rest;

use LogicWeft\SellByWeight\Correction\Corrector;
use LogicWeft\SellByWeight\Install\Roles;
use LogicWeft\SellByWeight\Order\Lines;
use LogicWeft\SellByWeight\Weighing\Cards;
use LogicWeft\SellByWeight\Weighing\Queue;
use LogicWeft\SellByWeight\Weighing\WeighError;
use WC_Order;
use LogicWeft\SellByWeight\Vendor\WcOpsCore\Input\Input;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * The weigh list routes (docs/rest.md). Every route needs `lwwp_weigh_orders`; waiving a balance also needs
 * `lwwp_waive_balances`.
 *
 * - `GET ops/weigh-list`: orders still to weigh, oldest first.
 * - `GET ops/weighed?date=Y-m-d`: orders weighed on a local date (today by default).
 * - `GET ops/orders/{id}`: one order for the weigh screen.
 * - `POST ops/orders/{id}/weigh`: `{weights: [{item_id, weight}], confirm, waive}` records the weights and settles.
 */
final class WeighController {

	/**
	 * Registers the routes.
	 */
	public static function routes(): void {
		$can_weigh = Permissions::capability( Roles::CAP_WEIGH );
		register_rest_route(
			NoCache::REST_NAMESPACE,
			'/ops/weigh-list',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'weigh_list' ),
				'permission_callback' => $can_weigh,
			)
		);
		register_rest_route(
			NoCache::REST_NAMESPACE,
			'/ops/weighed',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'weighed' ),
				'permission_callback' => $can_weigh,
				'args'                => Input::rest_args(
					array(
						'date' => array(
							'type' => 'text',
							'max'  => 10,
						),
					)
				),
			)
		);
		register_rest_route(
			NoCache::REST_NAMESPACE,
			'/ops/orders/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'show' ),
				'permission_callback' => $can_weigh,
				'args'                => Input::rest_args( self::id_arg() ),
			)
		);
		register_rest_route(
			NoCache::REST_NAMESPACE,
			'/ops/orders/(?P<id>\d+)/weigh',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'weigh' ),
				'permission_callback' => $can_weigh,
				'args'                => Input::rest_args(
					self::id_arg() + array(
						'weights' => array(
							'type'     => 'list',
							'required' => true,
							'max'      => 100,
							'items'    => array(
								'type'       => 'object',
								'properties' => array(
									'item_id' => array(
										'type'     => 'int',
										'min'      => 1,
										'required' => true,
									),
									'weight'  => array(
										'type'     => 'text',
										'max'      => 12,
										'required' => true,
									),
								),
							),
						),
						'confirm' => 'bool',
						'waive'   => 'bool',
					)
				),
			)
		);
	}

	/**
	 * `GET ops/weigh-list`.
	 */
	public static function weigh_list(): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'today'  => Queue::today(),
				'orders' => array_map( array( Cards::class, 'summary' ), Queue::to_weigh() ),
			)
		);
	}

	/**
	 * `GET ops/weighed?date`.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function weighed( WP_REST_Request $request ) {
		$date = (string) $request->get_param( 'date' );
		if ( '' === $date ) {
			$date = Queue::today();
		}
		$parsed = date_create_immutable_from_format( '!Y-m-d', $date );
		if ( false === $parsed || $parsed->format( 'Y-m-d' ) !== $date ) {
			return new WP_Error( 'lwwp_bad_date', __( 'Pick a valid date.', 'logicweft-sell-by-weight' ), array( 'status' => 400 ) );
		}
		return new WP_REST_Response(
			array(
				'date'   => $date,
				'orders' => array_map( array( Cards::class, 'summary' ), Queue::weighed_on( $date ) ),
			)
		);
	}

	/**
	 * `GET ops/orders/{id}`.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function show( WP_REST_Request $request ) {
		$order = self::order( (int) $request->get_param( 'id' ) );
		return $order instanceof WC_Order ? new WP_REST_Response( Cards::detail( $order ) ) : $order;
	}

	/**
	 * `POST ops/orders/{id}/weigh`.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function weigh( WP_REST_Request $request ) {
		$id    = (int) $request->get_param( 'id' );
		$order = self::order( $id );
		if ( ! $order instanceof WC_Order ) {
			return $order;
		}
		$waive = true === $request->get_param( 'waive' );
		if ( $waive && ! current_user_can( Roles::CAP_WAIVE ) ) {
			return new WP_Error( 'lwwp_forbidden', __( 'Your role cannot waive a balance.', 'logicweft-sell-by-weight' ), array( 'status' => 403 ) );
		}
		$weights = array();
		$list    = $request->get_param( 'weights' );
		foreach ( is_array( $list ) ? $list : array() as $row ) {
			if ( is_array( $row ) && is_int( $row['item_id'] ?? null ) && is_string( $row['weight'] ?? null ) ) {
				$weights[ $row['item_id'] ] = $row['weight'];
			}
		}
		try {
			$outcome = Corrector::weigh( $id, $weights, true === $request->get_param( 'confirm' ), $waive, get_current_user_id() );
		} catch ( WeighError $e ) {
			return self::error( $e, $id );
		}
		$order = wc_get_order( $id );
		return new WP_REST_Response(
			array(
				'outcome' => $outcome->to_array(),
				'order'   => $order instanceof WC_Order ? Cards::detail( $order ) : null,
			)
		);
	}

	/**
	 * The order, if it exists and has lines sold by weight.
	 *
	 * @param int $id Order id.
	 * @return WC_Order|WP_Error
	 */
	private static function order( int $id ) {
		$order = wc_get_order( $id );
		if ( ! $order instanceof WC_Order || 'shop_order' !== $order->get_type() || array() === Lines::weighed( $order ) ) {
			return new WP_Error( 'lwwp_not_found', __( 'That order was not found, or it has nothing to weigh.', 'logicweft-sell-by-weight' ), array( 'status' => 404 ) );
		}
		return $order;
	}

	/**
	 * The REST error for a refused weighing.
	 *
	 * @param WeighError $e  Refusal.
	 * @param int        $id Order id.
	 */
	public static function error( WeighError $e, int $id ): WP_Error {
		$data = static fn( int $status ): array => array( 'status' => $status ) + $e->data;
		switch ( $e->error_code ) {
			case WeighError::BUSY:
				return new WP_Error( $e->error_code, __( 'Someone else is weighing this order right now. Try again in a moment.', 'logicweft-sell-by-weight' ), $data( 409 ) );
			case WeighError::ALREADY:
				$order   = wc_get_order( $id );
				$current = $order instanceof WC_Order ? Cards::detail( $order ) : null;
				return new WP_Error( $e->error_code, __( 'This order has already been weighed.', 'logicweft-sell-by-weight' ), $data( 409 ) + array( 'current' => $current ) );
			case WeighError::MISSING:
				return new WP_Error( $e->error_code, __( 'Type a weight for every line.', 'logicweft-sell-by-weight' ), $data( 422 ) );
			case WeighError::INVALID:
				return new WP_Error( $e->error_code, __( 'Type the weight as a number, for example 1.62.', 'logicweft-sell-by-weight' ), $data( 422 ) );
			case WeighError::OUT_OF_RANGE:
				return new WP_Error( $e->error_code, __( 'A weight is outside the range the customer was told. Check the scale and confirm.', 'logicweft-sell-by-weight' ), $data( 422 ) );
			case WeighError::NOT_WEIGHABLE:
				return new WP_Error( $e->error_code, __( 'This order cannot be weighed in its current status.', 'logicweft-sell-by-weight' ), $data( 422 ) );
			case WeighError::NOT_TAKEN:
				return new WP_Error( $e->error_code, __( 'The held payment could not be taken, so nothing was changed. See the order notes, then try again.', 'logicweft-sell-by-weight' ), $data( 409 ) );
			case WeighError::NOT_FOUND:
				return new WP_Error( $e->error_code, __( 'That order was not found, or it has nothing to weigh.', 'logicweft-sell-by-weight' ), $data( 404 ) );
			default:
				return new WP_Error( 'lwwp_error', __( 'The weights were not saved.', 'logicweft-sell-by-weight' ), array( 'status' => 500 ) );
		}
	}

	/**
	 * The `id` path arg.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function id_arg(): array {
		return array(
			'id' => array(
				'type'     => 'int',
				'min'      => 1,
				'required' => true,
			),
		);
	}
}
