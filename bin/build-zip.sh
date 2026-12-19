#!/usr/bin/env bash
# Builds surecart-chatgpt-connector.zip with production dependencies, ready to upload in WP Admin.
set -euo pipefail

cd "$(dirname "$0")/.."
SLUG=surecart-chatgpt-connector
OUT="build/$SLUG"

rm -rf build
mkdir -p "$OUT"

# Applies patches/ through cweagans/composer-patches.
composer install --no-dev --optimize-autoloader --no-interaction

cp -R surecart-chatgpt-connector.php readme.txt src vendor "$OUT/"

(cd build && zip -qr "$SLUG.zip" "$SLUG")
echo "build/$SLUG.zip"
