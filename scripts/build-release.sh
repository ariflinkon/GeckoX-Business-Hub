#!/usr/bin/env bash
# Builds geckox-website.zip for upload to Hostinger shared hosting (no SSH or Composer needed on the server).
# Run on your own computer or in CI from the project root: bash scripts/build-release.sh
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="$ROOT/release"
rm -rf "$OUT" && mkdir -p "$OUT/geckox"

git -C "$ROOT" archive HEAD | tar -x -C "$OUT/geckox"
cd "$OUT/geckox"
composer install --prefer-dist --no-dev --optimize-autoloader --no-interaction --no-progress
if [ -f package.json ] && command -v npm >/dev/null; then npm ci --no-audit --no-fund && npm run build && rm -rf node_modules; fi
rm -rf tests scripts .github android-app
find vendor -type d -name .git -prune -exec rm -rf {} +
cd "$OUT" && zip -qr geckox-website.zip geckox
echo "Created $OUT/geckox-website.zip"
