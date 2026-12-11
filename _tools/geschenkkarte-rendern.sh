#!/bin/bash
# Rendert _tools/geschenkkarte-vorlage.html zu api/assets/geschenkkarte.jpg (2380 x 1678 px).
# Braucht Google Chrome. Aufruf aus dem Projektordner: bash _tools/geschenkkarte-rendern.sh
set -e
cd "$(dirname "$0")/.."
CHROME="/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"
TMP="$(mktemp -d)"
"$CHROME" --headless=new --disable-gpu --hide-scrollbars --force-device-scale-factor=2 \
  --window-size=1190,839 --virtual-time-budget=3000 \
  --screenshot="$TMP/karte.png" "file://$PWD/_tools/geschenkkarte-vorlage.html" >/dev/null 2>&1
mkdir -p api/assets
sips -s format jpeg -s formatOptions 88 "$TMP/karte.png" --out api/assets/geschenkkarte.jpg >/dev/null
rm -rf "$TMP"
sips -g pixelWidth -g pixelHeight api/assets/geschenkkarte.jpg
