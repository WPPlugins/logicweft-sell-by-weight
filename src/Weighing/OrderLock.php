<?php
/**
 * A per-order lock for weighing.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Weighing;

/**
 * A MySQL named lock per order (the pattern of LogicWeft Bakery's OrderLock), so two staff weighing one order at the
 * same moment are serialised: the second waits, then finds the order weighed and is refused. It works the same with
 * HPOS and the older order storage, because it locks a name and not a row.
 */
final class OrderLock {

	/**
	 * Seconds to wait for the lock.
	 */
	public const WAIT = 5;

	/**
	 * Runs $work while holding the order's lock.
	 *
	 * @param int      $order_id Order id.
	 * @param callable $work     Work.
	 * @return mixed What the work returns.
	 * @throws WeighError When the lock cannot be taken in time.
	 */
	public static function with( int $order_id, callable $work ): mixed {
		global $wpdb;
		$name = 'lwwp_order_' . $order_id;
		$got  = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, %d)', $name, self::WAIT ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A lock, not data.
		if ( 1 !== $got ) {
			$error = new WeighError( WeighError::BUSY );
			throw $error;
		}
		try {
			return $work();
		} finally {
			$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A lock, not data.
		}
	}
}
