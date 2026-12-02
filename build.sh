#!/bin/sh
# Builds dist/blokbay-blesta-<version>.zip with the blokbay folder at the root: extract it into components/gateways/nonmerchant/.
set -e
cd "$(dirname "$0")"
VERSION=$(sed -n 's/.*"version": "\([0-9.]*\)".*/\1/p' blokbay/config.json)
cp README.md LICENSE blokbay/
mkdir -p dist
OUT="dist/blokbay-blesta-$VERSION.zip"
rm -f "$OUT"
TZ=UTC find blokbay -type f -exec touch -t 202612020000 {} +
find blokbay -type f | LC_ALL=C sort | TZ=UTC zip -X -q "$OUT" -@
rm -f blokbay/README.md blokbay/LICENSE
shasum -a 256 "$OUT"
