<?php
/**
 * The weigh list app's words.
 *
 * @package LogicWeft\SellByWeight
 */

declare(strict_types=1);

namespace LogicWeft\SellByWeight\Operator;

/**
 * Every word the app shows, translated on the server in the user's locale and passed in the app's config. The app
 * keeps the English defaults in apps/operator/src/words.ts; a test keeps the two lists equal.
 */
final class Words {

	/**
	 * Key => translated word. Placeholders are printf style (%s, %d, %1$s).
	 *
	 * @return array<string, string>
	 */
	public static function all(): array {
		return array(
			'screens'            => __( 'Screens', 'logicweft-sell-by-weight' ),
			'noPermission'       => __( 'You cannot open this screen', 'logicweft-sell-by-weight' ),
			'noPermissionText'   => __( 'Your role does not include it. Pick a screen below or ask the shop owner.', 'logicweft-sell-by-weight' ),
			'loading'            => __( 'Loading…', 'logicweft-sell-by-weight' ),
			'loadError'          => __( 'This could not be loaded', 'logicweft-sell-by-weight' ),
			'retry'              => __( 'Try again', 'logicweft-sell-by-weight' ),
			'offline'            => __( 'Offline', 'logicweft-sell-by-weight' ),
			'offlineBanner'      => __( 'You are offline. Weighing needs a connection, because it corrects or refunds payments.', 'logicweft-sell-by-weight' ),
			'back'               => __( 'Back', 'logicweft-sell-by-weight' ),
			'refresh'            => __( 'Refresh', 'logicweft-sell-by-weight' ),
			'weighListTitle'     => __( 'Weigh list', 'logicweft-sell-by-weight' ),
			/* translators: %d: number of orders. */
			'toWeighCount'       => __( 'Orders to weigh: %d', 'logicweft-sell-by-weight' ),
			'nothingToWeigh'     => __( 'Nothing to weigh', 'logicweft-sell-by-weight' ),
			'nothingToWeighText' => __( 'Orders with items sold by weight show here once they are placed.', 'logicweft-sell-by-weight' ),
			'today'              => __( 'Today', 'logicweft-sell-by-weight' ),
			/* translators: %d: number of lines. */
			'linesToWeigh'       => __( 'Lines to weigh: %d', 'logicweft-sell-by-weight' ),
			/* translators: %s: order number. */
			'orderTitle'         => __( 'Order #%s', 'logicweft-sell-by-weight' ),
			'weighThese'         => __( 'Weigh these lines', 'logicweft-sell-by-weight' ),
			/* translators: %s: unit, e.g. "kg". */
			'weightIn'           => __( 'Weight in %s', 'logicweft-sell-by-weight' ),
			/* translators: %s: weight range, e.g. "1.4–1.8 kg". */
			'rangeIs'            => __( 'Range %s', 'logicweft-sell-by-weight' ),
			/* translators: %s: price, e.g. "£17.10". */
			'chargedIs'          => __( 'Charged %s', 'logicweft-sell-by-weight' ),
			/* translators: %s: price, e.g. "£15.39". */
			'priceForWeight'     => __( 'Price for this weight: %s', 'logicweft-sell-by-weight' ),
			/* translators: %s: weight range, e.g. "1.4–1.8 kg". */
			'outsideRange'       => __( 'Outside %s. Check the scale.', 'logicweft-sell-by-weight' ),
			'outOfRangeTitle'    => __( 'Check these weights', 'logicweft-sell-by-weight' ),
			'outOfRangeText'     => __( 'A weight is outside the range the customer was told. Weigh it again, or confirm that the reading is right.', 'logicweft-sell-by-weight' ),
			'confirmReadings'    => __( 'The readings are right, save them', 'logicweft-sell-by-weight' ),
			'saveWeights'        => __( 'Save weights', 'logicweft-sell-by-weight' ),
			'saving'             => __( 'Saving…', 'logicweft-sell-by-weight' ),
			'typeAWeight'        => __( 'Type a weight, for example 1.62.', 'logicweft-sell-by-weight' ),
			'alsoInOrder'        => __( 'Also in this order', 'logicweft-sell-by-weight' ),
			'customerNote'       => __( 'Customer note', 'logicweft-sell-by-weight' ),
			'waive'              => __( 'Waive any balance', 'logicweft-sell-by-weight' ),
			'waiveHint'          => __( 'If the order weighs more than was charged, do not send the customer a pay link.', 'logicweft-sell-by-weight' ),
			'paidNote'           => __( 'Paid. A lighter order is refunded; a heavier one gets a pay link for the balance.', 'logicweft-sell-by-weight' ),
			'heldNote'           => __( 'The card is held. Saving the weights takes the payment at the corrected total.', 'logicweft-sell-by-weight' ),
			'takeFirstNote'      => __( 'The card is held. Saving the weights takes the full payment, then refunds a lighter order or sends a pay link for the balance.', 'logicweft-sell-by-weight' ),
			'unpaidNote'         => __( 'Not paid yet. Saving the weights corrects the order total before payment.', 'logicweft-sell-by-weight' ),
			'weighedTitle'       => __( 'Weighed', 'logicweft-sell-by-weight' ),
			/* translators: %s: new order total. */
			'resultRecalculated' => __( 'The order total is now %s.', 'logicweft-sell-by-weight' ),
			'resultExact'        => __( 'It weighed what was charged. Nothing to refund or collect.', 'logicweft-sell-by-weight' ),
			/* translators: %s: amount. */
			'resultRefunded'     => __( 'Refunded to the customer: %s.', 'logicweft-sell-by-weight' ),
			/* translators: %s: the amount, e.g. £1.71 */
			'resultRefundByHand' => __( 'Refund by hand: %s. The payment method cannot refund it, so pay it back to the customer yourself.', 'logicweft-sell-by-weight' ),
			/* translators: 1: balance order number, 2: amount. */
			'resultBalance'      => __( 'Balance order #%1$s for %2$s, with a pay link emailed to the customer.', 'logicweft-sell-by-weight' ),
			/* translators: %s: amount. */
			'resultWaived'       => __( 'Balance of %s waived.', 'logicweft-sell-by-weight' ),
			'stillOwed'          => __( 'Payment not taken', 'logicweft-sell-by-weight' ),
			'stillOwedText'      => __( 'The held payment was not taken. Take it from the order screen before you hand the order over.', 'logicweft-sell-by-weight' ),
			'alreadyWeighed'     => __( 'Someone else weighed this order', 'logicweft-sell-by-weight' ),
			'alreadyWeighedText' => __( 'The saved weights are shown.', 'logicweft-sell-by-weight' ),
			'saveFailed'         => __( 'The weights were not saved', 'logicweft-sell-by-weight' ),
			'nextOrder'          => __( 'Next order', 'logicweft-sell-by-weight' ),
			'weighedListTitle'   => __( 'Weighed', 'logicweft-sell-by-weight' ),
			'date'               => __( 'Date', 'logicweft-sell-by-weight' ),
			'nothingWeighed'     => __( 'Nothing weighed on this day', 'logicweft-sell-by-weight' ),
			/* translators: %s: time, e.g. "14:51". */
			'weighedAt'          => __( 'Weighed at %s', 'logicweft-sell-by-weight' ),
			'moreTitle'          => __( 'More', 'logicweft-sell-by-weight' ),
			/* translators: 1: user name, 2: role. */
			'signedInAs'         => __( 'Signed in as %1$s (%2$s)', 'logicweft-sell-by-weight' ),
			'signOut'            => __( 'Sign out', 'logicweft-sell-by-weight' ),
			'ordersInAdmin'      => __( 'Orders in WooCommerce', 'logicweft-sell-by-weight' ),
			'settingsInAdmin'    => __( 'Settings', 'logicweft-sell-by-weight' ),
			'tradeScale'         => \LogicWeft\SellByWeight\Admin\TradeScale::text(),
			'printSlip'          => __( 'Print weigh slip', 'logicweft-sell-by-weight' ),
			'printLineSlips'     => __( 'Print a slip per line', 'logicweft-sell-by-weight' ),
			'slipAfterWeighing'  => __( 'The slip prints once the order is weighed.', 'logicweft-sell-by-weight' ),
		);
	}
}
