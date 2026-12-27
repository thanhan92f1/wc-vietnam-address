# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.1.0] - 2026-12-27

### Added

- The 34 provinces and centrally governed cities (since 1 July 2025) as
  WooCommerce states `VN01` ... `VN96`, usable in shipping zones and tax rates.
- Ward/commune dropdown for the chosen province on the classic checkout and
  the My account address forms (3,321 official units).
- Server-side ward validation on the classic checkout
  (`wc_vn_address_require_known_ward` filter) and storage of the official
  spelling and ward code (`_billing_vn_ward_code`, `_shipping_vn_ward_code`),
  also for checkout block orders when the typed ward matches.
- Vietnamese field order and labels, hidden postcode, street/ward/province
  address format.
- `wp vn-address migrate [--dry-run] [--map=<file>] [--only=<orders|customers>]`
  to convert orders and customers saved with the 63 former provinces
  (Resolution 202/2025/QH15), and `wp vn-address provinces`.
- Data generated from the National Statistics Office web service by
  `bin/generate-data.php`, regenerated and compared in CI, with checksums.
- HPOS and checkout blocks compatibility.

[Unreleased]: https://github.com/thanhan92f1/wc-vietnam-address/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/thanhan92f1/wc-vietnam-address/releases/tag/v0.1.0
