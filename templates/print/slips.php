<?php
/**
 * Weigh slips (Printing\PrintPage): one slip per order with every weighed line, or one per line for the pack.
 *
 * @package LogicWeft\SellByWeight
 *
 * @var array{title: string, slips: list<array{store: string, number: string, customer: string, weighed: string, lines: list<array{name: string, weight: string, unit_price: string, price: string}>}>} $args
 */

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( $args['title'] ); ?></title>
<?php wp_print_styles( array( \LogicWeft\SellByWeight\Printing\PrintPage::HANDLE ) ); ?>
</head>
<body>
<div class="lwwp-print-bar"><button type="button" data-lwwp-print><?php esc_html_e( 'Print', 'logicweft-sell-by-weight' ); ?></button></div>
<?php if ( array() === $args['slips'] ) : ?>
<p><?php esc_html_e( 'Nothing is weighed on this order yet. Weigh it first, then print its slip.', 'logicweft-sell-by-weight' ); ?></p>
<?php endif; ?>
<?php foreach ( $args['slips'] as $lwwp_slip ) : ?>
<section class="lwwp-slip">
	<h1><?php echo esc_html( $lwwp_slip['store'] ); ?></h1>
	<p class="lwwp-slip-meta">
		<?php
		/* translators: %s: order number. */
		echo esc_html( sprintf( __( 'Order #%s', 'logicweft-sell-by-weight' ), $lwwp_slip['number'] ) );
		if ( '' !== $lwwp_slip['customer'] ) {
			echo ' · ' . esc_html( $lwwp_slip['customer'] );
		}
		if ( '' !== $lwwp_slip['weighed'] ) {
			/* translators: %s: date and time. */
			echo '<br>' . esc_html( sprintf( __( 'Packed %s', 'logicweft-sell-by-weight' ), $lwwp_slip['weighed'] ) );
		}
		?>
	</p>
	<?php if ( 1 === count( $lwwp_slip['lines'] ) ) : ?>
		<?php $lwwp_line = $lwwp_slip['lines'][0]; ?>
	<p><strong><?php echo esc_html( $lwwp_line['name'] ); ?></strong></p>
	<dl class="lwwp-slip-one">
		<dt><?php esc_html_e( 'Net weight', 'logicweft-sell-by-weight' ); ?></dt>
		<dd><?php echo esc_html( $lwwp_line['weight'] ); ?></dd>
		<dt><?php esc_html_e( 'Price per unit', 'logicweft-sell-by-weight' ); ?></dt>
		<dd><?php echo esc_html( $lwwp_line['unit_price'] ); ?></dd>
		<dt><?php esc_html_e( 'Price', 'logicweft-sell-by-weight' ); ?></dt>
		<dd><?php echo esc_html( $lwwp_line['price'] ); ?></dd>
	</dl>
	<?php else : ?>
	<table>
		<thead>
			<tr>
				<th><?php esc_html_e( 'Item', 'logicweft-sell-by-weight' ); ?></th>
				<th class="lwwp-num"><?php esc_html_e( 'Net weight', 'logicweft-sell-by-weight' ); ?></th>
				<th class="lwwp-num"><?php esc_html_e( 'Price per unit', 'logicweft-sell-by-weight' ); ?></th>
				<th class="lwwp-num"><?php esc_html_e( 'Price', 'logicweft-sell-by-weight' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $lwwp_slip['lines'] as $lwwp_line ) : ?>
			<tr>
				<td><?php echo esc_html( $lwwp_line['name'] ); ?></td>
				<td class="lwwp-num"><?php echo esc_html( $lwwp_line['weight'] ); ?></td>
				<td class="lwwp-num"><?php echo esc_html( $lwwp_line['unit_price'] ); ?></td>
				<td class="lwwp-num"><?php echo esc_html( $lwwp_line['price'] ); ?></td>
			</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php endif; ?>
</section>
<?php endforeach; ?>
<?php wp_print_scripts( array( \LogicWeft\SellByWeight\Printing\PrintPage::HANDLE ) ); ?>
</body>
</html>
