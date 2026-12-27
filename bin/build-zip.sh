#!/usr/bin/env bash
#
# Builds the installable plugin zip from the committed files and writes its
# SHA-256 sum.
#
# The zip contains what `git archive` exports (see .gitattributes for the
# development files left out). The plugin has no Composer runtime
# dependencies, so nothing else is added.
#
# Output: dist/wc-vietnam-address-<version>.zip and dist/SHA256SUMS
# Usage:  bin/build-zip.sh

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SLUG="wc-vietnam-address"
cd "$ROOT"

fail() {
    echo "error: $*" >&2
    exit 1
}

VERSION="$(sed -n 's/^ \* Version: *//p' "${SLUG}.php")"
[[ "$VERSION" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || fail "cannot read the version from ${SLUG}.php"
grep -q "^const VERSION = '${VERSION}';" "${SLUG}.php" || fail "VERSION constant does not match ${VERSION}"
grep -q "^Stable tag: ${VERSION}\$" readme.txt || fail "readme.txt stable tag does not match ${VERSION}"
grep -q "^## \[${VERSION}\]" CHANGELOG.md || fail "CHANGELOG.md has no section for ${VERSION}"
if [[ "${GITHUB_REF_TYPE:-}" == "tag" ]]; then
    [[ "${GITHUB_REF_NAME}" == "v${VERSION}" ]] || fail "tag ${GITHUB_REF_NAME} does not match version ${VERSION}"
fi

BUILD="${ROOT}/build/zip"
rm -rf "$BUILD" "${ROOT}/dist"
mkdir -p "$BUILD" "${ROOT}/dist"
git archive --format=tar --prefix="${SLUG}/" HEAD | tar -x -C "$BUILD"
PLUGIN="${BUILD}/${SLUG}"

for file in "${SLUG}.php" readme.txt README.md LICENSE CHANGELOG.md DATA-SOURCES.md \
    data/vn-address.php data/SHA256SUMS assets/data/wards.json assets/js/ward-select.js \
    src/Plugin.php src/Data.php src/Cli/Command.php; do
    [[ -f "${PLUGIN}/${file}" ]] || fail "missing ${file} in the zip"
done
for path in tests bin .github composer.json phpcs.xml.dist phpstan.neon.dist; do
    [[ ! -e "${PLUGIN}/${path}" ]] || fail "${path} must not be in the zip"
done

(cd "$PLUGIN" && sha256sum -c --quiet data/SHA256SUMS) || fail "data checksums do not match"
find "$PLUGIN" -name '*.php' -print0 | xargs -0 -n 1 php -l > /dev/null

ZIP="${SLUG}-${VERSION}.zip"
(cd "$BUILD" && zip -q -r -X "${ROOT}/dist/${ZIP}" "$SLUG")
(cd "${ROOT}/dist" && sha256sum "$ZIP" > SHA256SUMS)

echo "Built dist/${ZIP}"
cat "${ROOT}/dist/SHA256SUMS"
