#!/usr/bin/env bash
# Build the installable plugin zip (ms-featured-image.zip) from the production files.
# Run `composer install --no-dev --optimize-autoloader` first so vendor/ holds only runtime dependencies.
set -euo pipefail

SLUG="ms-featured-image"
FILES=(
  assets
  blocks
  src
  vendor
  views
  CHANGELOG
  index.php
  LICENSE
  "${SLUG}.php"
  README.md
  uninstall.php
)

cd "$(dirname "$0")/.."

if [[ ! -f vendor/autoload.php ]]; then
  echo "vendor/autoload.php is missing; run composer install --no-dev first." >&2
  exit 1
fi

STAGING="$(mktemp -d)"
trap 'rm -rf "${STAGING}"' EXIT

mkdir "${STAGING}/${SLUG}"
cp -R "${FILES[@]}" "${STAGING}/${SLUG}/"
rm -f "${SLUG}.zip"
(cd "${STAGING}" && zip -qr -X - "${SLUG}") > "${SLUG}.zip"

echo "Built ${SLUG}.zip"
