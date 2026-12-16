=== Print Order for WooCommerce ===
Contributors: keramaros
Tags: woocommerce, print, order, pdf, invoice
Requires at least: 5.8
Tested up to: 6.9
Requires PHP: 7.4
WC requires at least: 7.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Print WooCommerce orders as a clean A4 page (or save as PDF from the browser), with shop and customer details, products, discounts, totals, shipping and payment method.

== Description ==

A lightweight alternative to full invoicing plugins, for printing received orders.

* Shop header: logo, name, address, VAT number, tax office, phone, email.
* Customer billing / shipping details, plus any extra order meta (e.g. VAT number, tax office) via "Label|meta_key" lines.
* Products table: image, name, variation attributes, SKU, quantity, regular price, discount (amount and %), final price, VAT, line total. Each column can be toggled.
* Totals (subtotal, discount, shipping, fees, taxes, refunds, total), shipping method and payment method.
* A4 print view with optional auto-print. Save as PDF via the browser print dialog — no external libraries.
* Print from: order edit screen, orders list action, bulk action (multiple orders, one per page), and My Account (optional).
* HPOS compatible.
* Templates can be overridden by copying `templates/*.php` / `style.css` to `yourtheme/kpof-print-order/`.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` and activate it.
2. Configure it in WooCommerce > Print Order.

== Frequently Asked Questions ==

= Is my data removed when I delete the plugin? =

No, by default all settings and stored order item prices are kept. Enable "Delete all plugin data" under WooCommerce > Print Order > Uninstall before deleting the plugin to remove everything.

== Changelog ==

= 1.0.0 =
* Initial release.
