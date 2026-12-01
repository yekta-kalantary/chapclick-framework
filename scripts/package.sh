#!/usr/bin/env bash
set -euo pipefail

root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
stage="$(mktemp -d)"
trap 'rm -rf "$stage"' EXIT

target="$stage/chapclick-framework"
mkdir -p "$target" "$root/build"
if [[ ! -f "$root/composer.lock" ]]; then
    echo "Resolve and review composer.lock before packaging." >&2
    exit 1
fi
cp "$root/chapclick-framework.php" "$root/composer.json" "$root/composer.lock" "$root/LICENSE" "$root/README.md" "$target/"
cp -R "$root/src" "$target/"
composer install --working-dir="$target" --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress
test -f "$target/vendor/autoload.php"
php -r 'require $argv[1]; if (!class_exists("Chapclick\\Bootstrap\\Lifecycle")) { exit(1); }' "$target/vendor/autoload.php"

test -f "$root/dist/manifest.json"
test -f "$root/dist/THIRD-PARTY-NOTICES.txt"
php -r 'require $argv[1]; (new Chapclick\Assets\Manifest($argv[2]))->load();' "$target/vendor/autoload.php" "$root/dist"
cp -R "$root/dist" "$target/"
cp -R "$root/third-party" "$target/"
archive="$root/build/chapclick-framework-admin-ui.zip"
rm -f "$archive"
(cd "$stage" && zip -q -r "$archive" chapclick-framework)
unzip -tq "$archive"
(cd "$root/build" && sha256sum "$(basename "$archive")" > "$(basename "$archive").sha256")
echo "Admin UI archive (not a public release): $archive"
