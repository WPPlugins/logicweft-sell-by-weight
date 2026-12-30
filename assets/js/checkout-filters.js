/**
 * LogicWeft Sell by Weight: in the Cart and Checkout blocks, shows the weight beside a weighed item's name
 * ("Minced beef · 750 g"), because the quantity counts pieces or weight steps. Reads extensions.lwwp from the Store
 * API (src/Checkout/StoreApi.php). Plain JavaScript, no build step.
 */
( function () {
	var checkout = window.wc && window.wc.blocksCheckout;
	if ( ! checkout || typeof checkout.registerCheckoutFilters !== 'function' ) {
		return;
	}
	checkout.registerCheckoutFilters( 'lwwp', {
		itemName: function ( name, extensions, args ) {
			var cartItem = args && args.cartItem;
			var data = cartItem && cartItem.extensions && cartItem.extensions.lwwp;
			if ( ! data || ! data.weighed || ! data.label ) {
				return name;
			}
			return name + ' · ' + data.label;
		},
	} );
} )();
