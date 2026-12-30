=== LogicWeft Sell by Weight – Butcher, Deli & Catch Weight Pricing for WooCommerce ===
Contributors: logicweft
Tags: sell by weight, butcher, catch weight, deli, price per kg
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.1
WC requires at least: 9.5
WC tested up to: 11.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Sell meat, fish, cheese and deli goods by weight. Customers pay an estimate, you weigh, and the order is corrected to the actual weight.

== Description ==

A whole chicken, a side of salmon or a wedge of cheese never weighs exactly what the product page says. LogicWeft Sell by Weight lets customers order by the piece or in weight steps, pay an estimate at checkout, and pay the exact price once you have weighed their order.

**How it works**

1. The customer orders "1 whole chicken, about 1.6 kg at £9.50/kg". By default they pay for the highest weight in the range (1.8 kg, £17.10), and the checkout says it is an estimate and how the final price is worked out.
2. Your staff open the weigh list on a phone or tablet, weigh the chicken on your shop's scale and type 1.62 kg.
3. The order is corrected to £15.39. If the payment was taken, £1.71 is refunded to the card against that line. If the card was only held, the order is lowered before it is captured, so no refund is needed.

The customer gets an email with each line's weight, price per kg and final price, and you can print a weigh slip for the order or for each pack.

**Two ways to sell by weight**

* By the piece, priced by weight (catch weight): "1 whole chicken, about 1.6 kg at £9.50/kg". The customer picks a number of pieces.
* Loose, in weight steps: "minced beef, 250 g steps at £12.00/kg". The customer picks 250 g, 500 g, 750 g and so on.

Each product has a lowest, typical and highest weight per piece or step. Quantities stay whole numbers, so stock, coupons and reports work as they always do.

**Clear prices**

* The price per kg including tax on the product page, cart, checkout, order confirmation and emails. Per 100 g or per lb can be shown beside it; US shops can price per lb.
* The weight range, the price range and the most an order can cost, before the customer pays.
* Wording that says the amount is an estimate and how the final price is worked out.

**Weighing**

* Every order with items sold by weight reaches the weigh list, however it is paid. Paid orders wait in a new "Awaiting weighing" status instead of Processing. Held card payments and bank transfers stay On hold, and cash on delivery orders are on the list too.
* The weigh list is a web app for phones and tablets. Staff see each order's lines with their expected weight range and type the weight their scale shows. A reading outside the range asks for a second look.
* Two people can't weigh the same order twice: the second sees what the first recorded.
* A "Weighing staff" role can weigh orders without access to the rest of your shop.

**The correction is booked once**

* Not paid yet (a held card, a bank transfer still to come, cash on delivery): the line totals, tax and order total are recalculated before payment is taken. Square takes the whole amount it holds, so there the payment is taken first and the difference is refunded.
* Already paid and it weighs less: the difference is refunded per line through the payment method, when the payment method can refund. Otherwise the order shows "Refund by hand" with the amount.
* Already paid and it weighs more: a separate balance order with its own pay link is emailed to the customer, or your staff waive it. You can set an amount under which differences are always waived.
* A held card is never captured for more than was held: if the order weighs more, the hold is captured as it is and the rest becomes a balance order.
* If a held payment can't be taken, the order is not marked as paid, and your staff see a warning.

The ordered and actual weight, who weighed it and when are kept on the order, and shown in a box on the order screen.

**Works with**

* The Checkout block and the classic checkout.
* Any payment method. Refunds go through the payment method when it supports them.
* WooCommerce's order tables (HPOS) and the older order storage.
* Tax-inclusive and tax-exclusive prices, customers who pay no VAT, several tax classes on one order, and percentage and fixed-amount coupons.

**No outside services**

The plugin calls no outside service, loads nothing from other sites, and sets no cookies. Everything runs in your own WordPress site.

= Scales and the law =

LogicWeft Sell by Weight records the weight shown by your shop’s own scale. It is not a weighing instrument and does not make a scale legal for trade. Use a scale approved for trade in your country, and ask your local weights and measures office whether software connected to it must be certified.

In Great Britain this means a scale approved under the Non-automatic Weighing Instruments Regulations 2016, in the EU under Directive 2014/31/EU, and in many US states a scale with an NTEP certificate. Rules on showing estimated prices differ by country, so check the wording on your product pages fits the rules where you sell.

== Installation ==

1. Install and activate WooCommerce, then this plugin.
2. Go to WooCommerce > Settings > Products > Sell by weight and choose what customers pay at checkout: the highest weight (recommended) or the typical weight.
3. Edit a simple product. Under General, set "Sell by weight" to "By the piece" or "Loose, in weight steps", enter the price per kg as the regular price, and enter the lowest, typical and highest weight.
4. Give the people who weigh orders the "Weighing staff" role, or use a shop manager account.
5. Open the weigh list from WooCommerce > Weigh list on a phone or tablet, and add it to the home screen.

== Frequently Asked Questions ==

= Which payment methods does it work with? =

All of them. When the payment method can refund, a lighter order is refunded automatically against the weighed line. When it can't, the order screen shows "Refund by hand" with the amount to pay back.

= Why does the customer pay for the highest weight? =

So the correction is almost always a refund and the customer never pays more than the checkout said. You can charge the typical weight instead; then some orders need a balance payment.

= What happens when an order weighs more than was paid? =

The order keeps what was paid, and a separate balance order with a pay link is emailed to the customer. Staff can waive it instead, and you can set an amount under which the difference is always waived.

= What if the card was only held, not charged? =

The order is recalculated to the weighed amount before the payment is captured, so there is nothing to refund. If it weighs more than the hold, the hold is captured and the rest becomes a balance order, because a payment method can't capture more than it held. With Square, the whole hold is captured first and any difference is refunded.

= Does it read my scale? =

No. Staff type the weight the scale shows. The plugin does not connect to scales.

= Does stock change after weighing? =

No. Stock is counted in pieces or weight steps, as ordered.

= Can I print labels for the packs? =

You can print a weigh slip from the browser for the whole order, or one per line to put in or on each pack, with the net weight, price per kg and price.

= What data does the plugin store? =

The weights of each weighed line, the staff user who weighed the order, and when. They are included in WordPress's personal data export, and the staff user is removed by its erasure tools. The plugin adds suggested text to your privacy policy guide.

= What is removed when I delete the plugin? =

Its settings and the Weighing staff role. Orders keep their weights, because they are part of the order's prices. Orders still waiting to be weighed move to Processing when you deactivate the plugin.

== Screenshots ==

1. A product sold by the piece and priced by weight: the price per kg, the weight range and the most it can cost.
2. The checkout, with the estimate and how the final price is worked out for each item.
3. The weigh list on a tablet: every order waiting to be weighed.
4. Weighing an order: type the weight your scale shows, with the expected range beside it.
5. The order weighed, with the difference refunded and a slip to print.
6. The order screen: charged and weighed weight, the final price and how the difference was settled.
7. The email the customer gets, with each weight and final price.
8. Setting up a product: the way it is sold and its lowest, typical and highest weight.
9. The settings.
10. A printed weigh slip.

== External services ==

LogicWeft Sell by Weight does not send data from your site to any outside service, and it loads no remote scripts, styles, fonts, images or sounds. Refunds and payments go through the payment methods you have set up in WooCommerce.

== Source code and build ==

The JavaScript and CSS in `assets/operator/` are compiled. Their human-readable source ships with the plugin in `apps/`: the weigh list app and its service worker (`apps/operator`), the shared stylesheets (`apps/ui`) and the shared app shell, components and design tokens (`apps/wc-ops-core-ui`), written in TypeScript and React. The files in `assets/js/` are written by hand and are not compiled.

To rebuild `assets/operator/` from that source, use Node.js 20 or newer and pnpm 10 or newer in the plugin folder:

`pnpm install && pnpm build`

The build uses Vite, TypeScript and React, as listed in the `package.json` files. React itself is not bundled: the app uses the copy that ships with WordPress. The PHP code is not compiled. The shared operations library it uses ships as readable PHP in `vendor-prefixed/`, namespaced under `LogicWeft\SellByWeight\Vendor` so it never clashes with other plugins.

== Third-party libraries ==

Everything bundled is GPL-compatible. The licence texts are in the plugin's `licenses/` folder.

* wc-ops-core, LogicWeft's shared WooCommerce operations library (GPLv2 or later, by the same author).
* Workbox 7 (MIT) with idb (ISC), in the weigh list app's service worker.

== Changelog ==

= 1.0.1 =
* Admin notices limited to the plugin's own screens.

= 1.0.0 =
* First release.
