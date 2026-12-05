#!/usr/bin/env bash
# Requires a disposable, empty database. No existing network is modified.
set -euo pipefail
root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
: "${WP_CLI_PHAR:?Set verified WP-CLI path}"
: "${WP_DB_HOST:?Isolated host required}"
: "${WP_DB_NAME:?Empty disposable database required}"
: "${WP_DB_USER:?Set user}"
: "${WP_DB_PASSWORD:?Set password}"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
wp() { php "$WP_CLI_PHAR" --path="$work" "$@"; }
version="${CHAPCLICK_WP_VERSION:-6.9}"
wp core download --version="$version"
wp core verify-checksums --version="$version"
wp config create --dbname="$WP_DB_NAME" --dbuser="$WP_DB_USER" --dbpass="$WP_DB_PASSWORD" --dbhost="$WP_DB_HOST"
if [[ -n "$(wp db query 'SHOW TABLES;' --skip-column-names)" ]]; then
    echo "Refusing to use a nonempty database." >&2
    exit 1
fi
wp core multisite-install --url=http://chapclick.test --title="ChapClick Network CI" --admin_user=chapclick-admin --admin_password="$(openssl rand -hex 24)" --admin_email=admin@example.test --skip-email
wp site create --slug=second --title="Second site" --email=admin@example.test
wp plugin install "$root/build/chapclick-framework-admin-ui.zip" --activate-network
cp -R "$root/examples/chapclick-demo-plugin" "$root/examples/chapclick-demo-addon" "$work/wp-content/plugins/"
wp plugin activate chapclick-demo-plugin --url=http://chapclick.test
wp plugin activate chapclick-demo-plugin chapclick-demo-addon --url=http://chapclick.test/second/
mkdir -p "$work/wp-content/mu-plugins"
cp "$root/tests/Integration/reader-observer.php" "$work/wp-content/mu-plugins/chapclick-reader-observer.php"
cp "$root/tests/Integration/migration-observer.php" "$work/wp-content/mu-plugins/chapclick-migration-observer.php"
cp "$root/tests/Integration/advanced-fields-observer.php" "$work/wp-content/mu-plugins/chapclick-advanced-fields-observer.php"
cp "$root/tests/Integration/extended-fields-observer.php" "$work/wp-content/mu-plugins/chapclick-extended-fields-observer.php"
cp "$root/tests/Integration/media-fields-observer.php" "$work/wp-content/mu-plugins/chapclick-media-fields-observer.php"
CHAPCLICK_NETWORK_MODE=primary wp eval-file "$root/tests/Integration/multisite.php" --url=http://chapclick.test --user=chapclick-admin
CHAPCLICK_NETWORK_MODE=secondary wp eval-file "$root/tests/Integration/multisite.php" --url=http://chapclick.test/second/ --user=chapclick-admin
CHAPCLICK_NETWORK_MODE=verify wp eval-file "$root/tests/Integration/multisite.php" --url=http://chapclick.test --user=chapclick-admin
wp eval-file "$root/tests/Integration/advanced-fields.php" --url=http://chapclick.test --user=chapclick-admin
wp eval-file "$root/tests/Integration/advanced-fields.php" --url=http://chapclick.test/second/ --user=chapclick-admin
wp eval-file "$root/tests/Integration/extended-fields.php" --url=http://chapclick.test --user=chapclick-admin
wp eval-file "$root/tests/Integration/extended-fields.php" --url=http://chapclick.test/second/ --user=chapclick-admin
wp eval-file "$root/tests/Integration/media-fields.php" --url=http://chapclick.test --user=chapclick-admin
wp eval-file "$root/tests/Integration/media-fields.php" --url=http://chapclick.test/second/ --user=chapclick-admin
if [[ -n "${CHAPCLICK_NATIVE_PRIOR_ZIP:-}" ]]; then
    source "$root/scripts/native-upgrade.sh"
    cc_native_upgrade multisite
fi
echo "Network-active framework and site-local consumer isolation passed."
