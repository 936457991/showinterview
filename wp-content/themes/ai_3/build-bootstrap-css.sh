#!/bin/bash

# Build a trimmed Bootstrap CSS from SCSS (Scheme B)
# Output:
#   assets/libs/basic/bootstrap/bootstrap.custom.min.css
#
# Requirements (run on your machine):
#   - node + npm (or npx)
#   - sass (via npx sass)
#
# Usage:
#   cd wp-content/themes/wordpress-theme-puock-2.8.11
#   bash build-bootstrap-css.sh

set -euo pipefail

THEME_DIR="$(cd "$(dirname "$0")" && pwd)"
BOOT_DIR="${THEME_DIR}/assets/libs/basic/bootstrap"
SCSS_IN="${BOOT_DIR}/bootstrap-custom.scss"
CSS_OUT="${BOOT_DIR}/bootstrap.custom.min.css"

if [ ! -f "${SCSS_IN}" ]; then
  echo "❌ Missing ${SCSS_IN}"
  exit 1
fi

echo "🔧 Building trimmed Bootstrap CSS..."
echo "  input : ${SCSS_IN}"
echo "  output: ${CSS_OUT}"
echo ""

# Ensure dependencies exist (Bootstrap SCSS comes from node_modules/bootstrap)
if [ ! -d "${THEME_DIR}/node_modules/bootstrap/scss" ]; then
  echo "📦 node_modules/bootstrap not found. Installing deps (will add bootstrap + sass)..."
  npm install --save-dev bootstrap sass
fi

# Build (compressed)
npx --yes sass "${SCSS_IN}:${CSS_OUT}" --style=compressed --load-path="${THEME_DIR}/node_modules"

echo ""
echo "✅ Done: ${CSS_OUT}"
ls -lh "${CSS_OUT}"


