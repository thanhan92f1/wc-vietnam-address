# Vietnam Address for WooCommerce

[![CI](https://github.com/thanhan92f1/wc-vietnam-address/actions/workflows/ci.yml/badge.svg)](https://github.com/thanhan92f1/wc-vietnam-address/actions/workflows/ci.yml)

Vietnamese addresses for WooCommerce after the 2025 administrative reform:
the 34 provinces as states, a ward/commune dropdown filled from the official
code list, no postcode, the Vietnamese address order, and a WP-CLI command
that converts addresses saved with the 63 former provinces.

## Why

Since 1 July 2025 Viet Nam has 34 provinces and centrally governed cities
(Resolution 202/2025/QH15) and no district level any more: an address is
*street, ward/commune, province*. The official list has 3,321 ward-level
units (Decision 19/2025/QĐ-TTg).

WooCommerce ships no states for Viet Nam and asks for a city and a postcode,
which Vietnamese addresses do not use. Shop owners have asked for Vietnamese
provinces for years
([support forum](https://wordpress.org/support/topic/state-of-vietnam-country/),
[woocommerce/woocommerce#7094](https://github.com/woocommerce/woocommerce/issues/7094)),
and address plugins such as
[VietAddr](https://wordpress.org/plugins/vietaddr/) show that the need is
real; data written for the former three-level, 63-province structure is now
outdated. Without states, shipping zones cannot be
set per province, and old saved addresses point to provinces that no longer
exist.

This plugin uses only the official data published by the National
Statistics Office ([danhmuchanhchinh.nso.gov.vn](https://danhmuchanhchinh.nso.gov.vn/)),
regenerated and verified in CI. See [DATA-SOURCES.md](DATA-SOURCES.md).

## Features

1. **34 provinces as WooCommerce states** (`VN01` Hà Nội ... `VN96` Cà Mau,
   the official two-digit codes with a `VN` prefix). They work everywhere
   WooCommerce uses states: checkout, "My account", admin order screens,
   tax rates and **shipping zones per province**.
2. **Ward/commune dropdown** on the classic checkout and the "My account"
   address forms: the city field becomes a searchable select listing the
   wards, communes and special zones of the chosen province. The chosen name
   is saved in the city field, so e-mails, invoices and shipping labels show
   it without changes; the official five-digit ward code is saved in order
   meta (`_billing_vn_ward_code`, `_shipping_vn_ward_code`).
3. **Server-side validation**: on the classic checkout a ward that does not
   belong to the province is rejected (filter
   `wc_vn_address_require_known_ward` to accept free text). Names typed
   without diacritics or without the unit type are recognised when they are
   unambiguous and saved in their official spelling.
4. **Vietnamese address format and fields**: province before ward before
   street, labels "Province / City" and "Ward / Commune", no postcode.
5. **Migration from the 63 former provinces**:
   `wp vn-address migrate --dry-run` reports, `wp vn-address migrate`
   converts orders (HPOS and legacy storage) and customer addresses. Former
   codes ("02"), names in any spelling ("Hà Giang", "HA GIANG", "Tỉnh Hà
   Giang") and common abbreviations ("HCM", "BRVT") are recognised; codes
   invented by other plugins can be mapped with `--map=file.json`.
6. No external requests at runtime, no tracking, no settings page.

### Checkout blocks

The Cart and Checkout blocks get the provinces, the field order, the labels
and the hidden postcode. A **dependent** ward dropdown is not possible there
yet: WooCommerce's Additional Checkout Fields API only offers selects with a fixed option list, and a single list of 3,321
units would be unusable. With the blocks the ward stays a text field; when
the text matches an official unit of the chosen province it is saved in its
official spelling with its code, otherwise it is kept as typed. Use the
classic checkout (`[woocommerce_checkout]`) if you need the dropdown.

## Requirements

WordPress 6.6+, WooCommerce 9.0+, PHP 8.2+ with `mbstring`.

## Installation

Download `wc-vietnam-address-<version>.zip` from the
[releases](https://github.com/thanhan92f1/wc-vietnam-address/releases), check
it against `SHA256SUMS`, then upload it in *Plugins -> Add New -> Upload
Plugin*.

```sh
sha256sum -c SHA256SUMS
```

## Migrating old addresses

Back up the database first, then:

```sh
wp vn-address migrate --dry-run        # report only
wp vn-address migrate                  # orders and customers
wp vn-address migrate --only=customers
wp vn-address migrate --map=old-codes.json
wp vn-address provinces                # the 34 state codes
```

`old-codes.json` maps saved values to state codes:

```json
{ "HANOI": "VN01", "SG": "VN79" }
```

Only the province is converted. Former districts were split between several
new wards, so wards cannot be converted reliably; customers pick their new
ward on their next order. Values that cannot be mapped are listed at the end
of the run.

## Hooks

| Hook | Type | Purpose |
| --- | --- | --- |
| `wc_vn_address_states` | filter | Change the province list or names shown as states. |
| `wc_vn_address_require_known_ward` | filter | Return `false` to accept any text as ward on the classic checkout. |

## Development

All checks run in GitHub Actions:

1. `composer lint` (WordPress Coding Standards) and `composer analyse`
   (PHPStan level 8);
2. `composer test`: unit tests on PHP 8.2, 8.3 and 8.4, including data
   integrity (counts, codes, checksums, NFC, sorting, lookups);
3. integration tests in the WordPress test suite with WooCommerce
   (`bin/run-integration-tests.sh`), on the latest and the oldest supported
   WordPress/WooCommerce;
4. the `data` job regenerates the data from the official source and fails on
   any difference, also weekly;
5. the release zip is built and installed in a fresh WordPress with WP-CLI,
   including a migration run;
6. gitleaks.

See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

GPL-2.0-or-later. See [LICENSE](LICENSE). The administrative unit data is
public legal information; see [DATA-SOURCES.md](DATA-SOURCES.md).
