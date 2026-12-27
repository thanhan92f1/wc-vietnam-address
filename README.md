# Vietnam Address for WooCommerce

Vietnamese addresses for WooCommerce after the 2025 administrative reform.

Since 1 July 2025 Viet Nam has 34 provinces and centrally governed cities
(Resolution 202/2025/QH15) and no district level: an address is street,
ward/commune, province. WooCommerce ships no states for Viet Nam and asks for a
city and a postcode, so Vietnamese shops get free-text provinces that cannot be
used for shipping zones and addresses in a format nobody uses.

This plugin will:

1. register the 34 provinces as WooCommerce states;
2. replace the city field with a ward/commune dropdown that depends on the
   province (about 3,300 units, official data);
3. drop the postcode and use the Vietnamese address format;
4. provide a WP-CLI command that converts saved addresses from the 63 former
   provinces.

Work in progress; see the pull requests.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
