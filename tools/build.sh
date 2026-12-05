#!/bin/bash
# Build a release zip and tarball into release/ (never dist/build/out).
set -euo pipefail
cd "$(dirname "$0")/.."
NAME=kolaysms-php
rm -rf "release/${NAME}" "release/${NAME}.zip" "release/${NAME}.tar.gz"
mkdir -p "release/${NAME}"
# Library payload (no vendor, no tests caches).
for path in composer.json LICENSE README.md README.tr.md CHANGELOG.md phpunit.xml.dist phpstan.neon phpcs.xml.dist; do
  if [ -f "$path" ]; then
    cp "$path" "release/${NAME}/"
  fi
done
cp -r src config tests tools "release/${NAME}/"
find "release/${NAME}" -name '*.router' -delete
find "release/${NAME}" -name '.phpunit.result.cache' -delete
(cd release && zip -qr "${NAME}.zip" "${NAME}" && tar -czf "${NAME}.tar.gz" "${NAME}")
echo "ZIP $(wc -c < release/${NAME}.zip) bytes"
echo "TAR $(wc -c < release/${NAME}.tar.gz) bytes"
unzip -l "release/${NAME}.zip" | tail -20
