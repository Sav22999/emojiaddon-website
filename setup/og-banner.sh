#!/bin/sh
# Renders setup/og-banner.html to images/opengraph.png (1200×630) with headless Chrome.
set -e
cd "$(dirname "$0")/.."
CHROME="${CHROME:-/Applications/Google Chrome.app/Contents/MacOS/Google Chrome}"
"$CHROME" --headless=new --disable-gpu --hide-scrollbars --allow-file-access-from-files --force-device-scale-factor=1 \
  --window-size=1200,630 --virtual-time-budget=3000 --screenshot="$PWD/images/opengraph.png" "file://$PWD/setup/og-banner.html"
echo "images/opengraph.png updated"
