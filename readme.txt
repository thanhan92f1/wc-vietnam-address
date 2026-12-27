=== Vietnam Address for WooCommerce ===
Contributors: thanhan92f1
Tags: woocommerce, vietnam, address, checkout, provinces
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 0.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Vietnamese addresses after the 2025 reform: 34 provinces as states, ward/commune dropdown from official data, no postcode, migration from the 63 former provinces.

== Description ==

Since 1 July 2025 Viet Nam has 34 provinces and centrally governed cities and no district level: an address is street, ward/commune, province. This plugin:

* registers the 34 provinces as WooCommerce states, usable in shipping zones and tax rates;
* turns the city field of the classic checkout and the My account address forms into a ward/commune dropdown for the chosen province (3,321 official units);
* validates the ward on the server and stores the official spelling and the five-digit ward code on the order;
* hides the postcode and uses the Vietnamese address order;
* converts addresses saved with the 63 former provinces: `wp vn-address migrate --dry-run`.

The data comes from the National Statistics Office's administrative unit service (Decision 19/2025/QĐ-TTg) and is regenerated and verified automatically. The plugin makes no external requests.

With the Cart and Checkout blocks the provinces, field order and hidden postcode work, but the ward stays a text field (the blocks do not support dependent dropdowns yet).

== Installation ==

1. Upload the zip in Plugins -> Add New -> Upload Plugin and activate it (WooCommerce must be active).
2. Optionally convert old addresses with WP-CLI: `wp vn-address migrate --dry-run`, then `wp vn-address migrate`.

== Frequently Asked Questions ==

= Are wards of old addresses converted? =

No. Former districts were split between several new wards, so only the province is converted. Customers choose their new ward on their next order.

= Can customers type a ward that is not in the list? =

Not on the classic checkout by default. Return false from the `wc_vn_address_require_known_ward` filter to accept free text.

== Changelog ==

= 0.1.0 =
* First release.
