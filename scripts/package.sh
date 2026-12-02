#!/usr/bin/env bash
set -euo pipefail

root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
stage="$(mktemp -d)"
trap 'rm -rf "$stage"' EXIT

target="$stage/chapclick-framework"
mkdir -p "$target" "$root/build"
test -f "$root/composer.lock"
commit="$(git -C "$root" rev-parse HEAD)"
version="$(sed -n 's/^ \* Version: //p' "$root/chapclick-framework.php")"
export SOURCE_DATE_EPOCH="${SOURCE_DATE_EPOCH:-$(git -C "$root" show -s --format=%ct HEAD)}"
test "$version" = "$(node -p 'require(process.argv[1]).version' "$root/package.json")"
test "$version" = "$(node -p 'require(process.argv[1]).version' "$root/package-lock.json")"
test "$version" = "$(node -p 'require(process.argv[1]).packages[""].version' "$root/package-lock.json")"
cp "$root/chapclick-framework.php" "$root/composer.json" "$root/composer.lock" "$root/LICENSE" "$target/"
cp "$root/docs/release-install.md" "$target/README.md"
release_series="${version%%-*}"
cp "$root/docs/release-notes-$release_series.md" "$target/RELEASE-NOTES.md"
cp -R "$root/src" "$target/"
COMPOSER_ROOT_VERSION="$version" composer install --working-dir="$target" --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress --no-plugins --no-scripts
test -f "$target/vendor/autoload.php"
php -r 'require $argv[1]; if (!class_exists("Chapclick\\Bootstrap\\Lifecycle")) { exit(1); }' "$target/vendor/autoload.php"

test -f "$root/dist/manifest.json"
test -f "$root/dist/THIRD-PARTY-NOTICES.txt"
test -f "$root/dist/DEPENDENCIES.json"
php -r 'require $argv[1]; (new Chapclick\Assets\Manifest($argv[2]))->load();' "$target/vendor/autoload.php" "$root/dist"
cp -R "$root/dist" "$target/"
cp -R "$root/third-party" "$target/"
api_version="$(php -r 'require $argv[1]; echo Chapclick\Core\FrameworkRuntime::API_VERSION;' "$target/vendor/autoload.php")"
python3 - "$target/BUILD-INFO.json" "$commit" "$version" "$SOURCE_DATE_EPOCH" "$api_version" <<'PY'
import json, sys
from pathlib import Path
path, commit, version, epoch, api = sys.argv[1:]
Path(path).write_text(json.dumps({"format": 1, "commit": commit, "version": version, "sourceDateEpoch": int(epoch), "phpApi": api, "schemaVersion": 1, "restNamespace": "chapclick/v1", "distribution": "manual-plugin-zip"}, indent=2, sort_keys=True) + "\n")
PY
archive="$root/build/chapclick-framework-admin-ui.zip"
rm -f "$archive"
python3 "$root/scripts/package_archive.py" create "$target" "$archive"
unzip -tq "$archive"
(cd "$root/build" && sha256sum "$(basename "$archive")" > "$(basename "$archive").sha256")
echo "Verified install candidate (not a public release): $archive"
