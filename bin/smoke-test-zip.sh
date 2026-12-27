#!/usr/bin/env bash
#
# Installs the release zip in a fresh WordPress with WooCommerce using
# WP-CLI and checks that it works: states, the ward list served to the
# browser, and a real migration run with the WP-CLI command.
#
# Needs a MySQL server (DB_* variables) and network access.
# Usage: bin/smoke-test-zip.sh <zip> [<install-dir>]

set -euo pipefail

ZIP="$(realpath "$1")"
WP_DIR="${2:-/tmp/wordpress-smoke}"
DB_NAME="${DB_NAME:-wordpress}"
DB_USER="${DB_USER:-root}"
DB_PASS="${DB_PASS:-root}"
DB_HOST="${DB_HOST:-127.0.0.1}"
PORT=8089
URL="http://127.0.0.1:${PORT}"

if ! command -v wp > /dev/null; then
    curl -fsSL --retry 5 --retry-all-errors -o /tmp/wp-cli.phar https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
    chmod +x /tmp/wp-cli.phar
    sudo mv /tmp/wp-cli.phar /usr/local/bin/wp
fi
WP=(wp --path="$WP_DIR" --allow-root)

FAILURES=0
check() {
    if [[ "$2" == "$3" ]]; then
        echo "ok   - $1"
    else
        echo "FAIL - $1 (expected '$2', got '$3')"
        FAILURES=$((FAILURES + 1))
    fi
}

rm -rf "$WP_DIR"
mkdir -p "$WP_DIR"
"${WP[@]}" core download --quiet
"${WP[@]}" config create --dbname="$DB_NAME" --dbuser="$DB_USER" --dbpass="$DB_PASS" --dbhost="$DB_HOST" --skip-check
"${WP[@]}" core install --url="$URL" --title="Smoke test" --admin_user=admin \
    --admin_password="$(openssl rand -hex 16)" --admin_email=admin@example.com --skip-email
"${WP[@]}" plugin install woocommerce --activate
# WooCommerce schedules a redirect to its setup wizard on activation; WP-CLI
# stops the next admin-context command silently when it fires.
"${WP[@]}" transient delete _wc_activation_redirect
# New stores start in "coming soon" mode, which hides the site from visitors.
"${WP[@]}" option update woocommerce_coming_soon no
"${WP[@]}" plugin install "$ZIP" --activate
"${WP[@]}" plugin is-active wc-vietnam-address || { echo "the plugin is not active" >&2; exit 1; }

check "34 provinces registered as states" "34" \
    "$("${WP[@]}" eval 'echo count( (array) WC()->countries->get_states( "VN" ) );')"
check "province name" "Hồ Chí Minh" \
    "$("${WP[@]}" eval 'echo WC()->countries->get_states( "VN" )["VN79"];')"
check "WP-CLI lists the provinces" "34" \
    "$("${WP[@]}" vn-address provinces --format=json | jq length)"
check "WP-CLI counts the wards" "3321" \
    "$("${WP[@]}" vn-address provinces --format=json | jq '[.[].wards] | add')"

# Orders saved before the reform: an old code, an old name and a current code.
IDS="$("${WP[@]}" eval '
foreach ( array( "02", "Tỉnh Bình Dương", "VN01" ) as $state ) {
    $order = wc_create_order();
    $order->set_billing_country( "VN" );
    $order->set_billing_state( $state );
    echo $order->save(), " ";
}')"
read -r OLD_CODE OLD_NAME CURRENT <<<"$IDS"

DRY="$("${WP[@]}" vn-address migrate --dry-run)"
echo "$DRY"
check "dry run reports the orders" "1" "$(grep -c 'Orders: 3 scanned, 2 would change.' <<<"$DRY")"
check "dry run saves nothing" "02" "$("${WP[@]}" eval "echo wc_get_order( ${OLD_CODE} )->get_billing_state();")"

"${WP[@]}" vn-address migrate
check "old code migrated" "VN08" "$("${WP[@]}" eval "echo wc_get_order( ${OLD_CODE} )->get_billing_state();")"
check "old name migrated" "VN79" "$("${WP[@]}" eval "echo wc_get_order( ${OLD_NAME} )->get_billing_state();")"
check "current code kept" "VN01" "$("${WP[@]}" eval "echo wc_get_order( ${CURRENT} )->get_billing_state();")"

# The browser loads the ward list from the plugin directory.
php -S "127.0.0.1:${PORT}" -t "$WP_DIR" > /tmp/php-server.log 2>&1 &
SERVER=$!
trap 'kill "$SERVER" 2> /dev/null || true' EXIT
sleep 2
check "ward list is served" "34" \
    "$(curl -fsS "${URL}/wp-content/plugins/wc-vietnam-address/assets/data/wards.json" | jq 'keys | length')"

echo "# ${FAILURES} failure(s)"
[[ "$FAILURES" -eq 0 ]]
