#!/bin/bash
# Baut den Upload-Ordner für IONOS in der Server-Struktur:
#   _uebergabe/upload-<ziel>/public/winter/   die Winter-Edition
#   _uebergabe/upload-<ziel>/public/api/      gemeinsame Endpunkte aller Editionen
#   _uebergabe/upload-<ziel>/private/         Platz für config.php (kommt aus _uebergabe/zugangsdaten)
# Aufruf im Projektordner: _tools/upload-bauen.sh vorschau   (oder: live)
set -euo pipefail
ZIEL="${1:-vorschau}"
[ "$ZIEL" = vorschau ] || [ "$ZIEL" = live ] || { echo "Ziel: vorschau oder live"; exit 1; }
ED=winter
# Ordner auf dem Server: Vorschau /edition-vorschau, Live /edition
if [ "$ZIEL" = live ]; then SERVERDIR=edition; else SERVERDIR=edition-vorschau; fi
cd "$(dirname "$0")/.."
OUT="_uebergabe/upload-$ZIEL"
rm -rf "$OUT"
mkdir -p "$OUT/public/$ED" "$OUT/public/api" "$OUT/private"

# Alle Dateien des Projekts, die Git kennt oder kennen würde (ohne ignorierte wie config.php, _data)
git ls-files --cached --others --exclude-standard -z | while IFS= read -r -d '' f; do
  [ -f "$f" ] || continue
  case "$f" in
    CLAUDE.md|*.md|.gitignore|.claude/*|_tools/*|*.DS_Store) continue ;;
    api/config.php|api/config.example.php|api/dev-router.php|api/_data/*) continue ;;
    api/*) dest="$OUT/public/$f" ;;
    *)     dest="$OUT/public/$ED/$f" ;;
  esac
  mkdir -p "$(dirname "$dest")"
  cp -p "$f" "$dest"
done

cat > "$OUT/private/LIESMICH.txt" <<TXT
In diesen Ordner gehört config.php (auf dem Server: /$SERVERDIR/private/config.php).
Vorlage: _uebergabe/zugangsdaten/config-$ZIEL.php ausfüllen, hierher kopieren und in config.php umbenennen.
Der Unterordner data/ wird vom Server selbst angelegt.
TXT

echo "Fertig: $OUT"
find "$OUT" -type f | wc -l | xargs echo "Dateien:"
du -sh "$OUT" | cut -f1 | xargs echo "Größe:"
