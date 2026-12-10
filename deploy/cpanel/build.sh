#!/usr/bin/env bash
# Construit le ZIP à déposer via le File Manager cPanel (section 14 bis).
# À lancer sur un poste ou en CI avec PHP 8.3+, Composer et Node 20+ :
#   bash deploy/cpanel/build.sh
# Produit dist/acs-digital-<version>.zip, sans .env, node_modules, tests ni données.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
VERSION="$(git -C "$ROOT" describe --tags --always --dirty 2>/dev/null || date +%Y%m%d%H%M)"
WORK="$(mktemp -d)"
OUT="$ROOT/dist"
trap 'rm -rf "$WORK"' EXIT

echo "→ Export du code suivi par git ($VERSION)"
git -C "$ROOT" archive --format=tar HEAD | tar -x -C "$WORK"

cd "$WORK"
echo "→ Dépendances PHP de production"
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress
# Paquets éventuellement installés depuis les sources : retirer les dépôts git embarqués.
find vendor -type d \( -name .git -o -name .github \) -prune -exec rm -rf {} +
echo "→ Assets (Vite) compilés localement : aucun Node.js en production"
npm ci --no-audit --no-fund
npm run build

rm -rf node_modules tests .github phpunit.xml .editorconfig .gitattributes .npmrc .styleci.yml \
       database/database.sqlite storage/logs/*.log
echo "$VERSION" > VERSION

mkdir -p "$OUT"
ZIP="$OUT/acs-digital-$VERSION.zip"
rm -f "$ZIP"
zip -qr "$ZIP" . -x '.env' -x '.env.*.local'
sha256sum "$ZIP" | tee "$ZIP.sha256"
echo "✓ $ZIP"
