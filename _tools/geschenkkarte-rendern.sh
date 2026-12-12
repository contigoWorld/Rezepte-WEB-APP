#!/bin/bash
# Rendert _tools/geschenkkarte-vorlage.html (DIN lang, zwei Seiten) zu
# api/assets/geschenkkarte-winter-vorne.jpg und -hinten.jpg (je 2382 x 1122 px).
# Braucht Google Chrome. Aufruf aus dem Projektordner: bash _tools/geschenkkarte-rendern.sh
set -e
cd "$(dirname "$0")/.."
CHROME="/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"
TMP="$(mktemp -d)"
mkdir -p api/assets
for s in vorne hinten; do
  "$CHROME" --headless=new --disable-gpu --hide-scrollbars --force-device-scale-factor=2 \
    --window-size=1191,561 --virtual-time-budget=3000 \
    --screenshot="$TMP/$s.png" "file://$PWD/_tools/geschenkkarte-vorlage.html?s=$s" >/dev/null 2>&1
  sips -s format jpeg -s formatOptions 88 "$TMP/$s.png" --out "api/assets/geschenkkarte-winter-$s.jpg" >/dev/null
  sips -g pixelWidth -g pixelHeight "api/assets/geschenkkarte-winter-$s.jpg" | tail -2
done
rm -rf "$TMP"
