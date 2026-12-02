#!/usr/bin/env bash
# Requires a disposable, empty database and the verified WP-CLI phar.
set -euo pipefail

root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
: "${WP_CLI_PHAR:?Set the path to the WP-CLI phar}"
: "${WP_DB_HOST:?Use an isolated database host}"
: "${WP_DB_NAME:?Use an isolated empty database}"
: "${WP_DB_USER:?Set the disposable database user}"
: "${WP_DB_PASSWORD:?Set the disposable database password}"

if [[ -n "${CHAPCLICK_WP_PATH:-}" ]]; then
    work="$CHAPCLICK_WP_PATH"
    mkdir -p "$work"
    if [[ -n "$(ls -A "$work")" ]]; then
        echo "Refusing to use a nonempty WordPress directory." >&2
        exit 1
    fi
else
    work="$(mktemp -d)"
    trap 'rm -rf "$work"' EXIT
fi
wp() {
    php "$WP_CLI_PHAR" --path="$work" "$@"
}

wp_version="${CHAPCLICK_WP_VERSION:-6.9}"
wp core download --version="$wp_version"
wp core verify-checksums --version="$wp_version"
wp config create --dbname="$WP_DB_NAME" --dbuser="$WP_DB_USER" --dbpass="$WP_DB_PASSWORD" --dbhost="$WP_DB_HOST"
existing_tables="$(wp db query 'SHOW TABLES;' --skip-column-names)"
if [[ -n "$existing_tables" ]]; then
    echo "Refusing to run against a nonempty database." >&2
    exit 1
fi
wp core install --url="${CHAPCLICK_TEST_URL:-http://chapclick.test}" --title="ChapClick CI" --admin_user=chapclick-admin --admin_password="${CHAPCLICK_TEST_PASSWORD:-$(openssl rand -hex 24)}" --admin_email=admin@example.test --skip-email

# The installed URL must match the HTTP document root, not WP-CLI's filesystem path.
site_url="${CHAPCLICK_TEST_URL:-http://chapclick.test}"
wp option update siteurl "$site_url"
wp option update home "$site_url"
test "$(wp option get siteurl)" = "$site_url"
test "$(wp option get home)" = "$site_url"
wp plugin install "$root/build/chapclick-framework-admin-ui.zip" --activate
wp plugin is-active chapclick-framework
cp -R "$root/examples/chapclick-demo-plugin" "$root/examples/chapclick-demo-addon" "$work/wp-content/plugins/"
cp -R "$root/examples/chapclick-demo-theme" "$work/wp-content/themes/"
wp plugin activate chapclick-demo-plugin chapclick-demo-addon
wp theme activate chapclick-demo-theme
wp user create chapclick-reader reader@example.test --role=subscriber --user_pass="$(openssl rand -hex 24)" --porcelain
mkdir -p "$work/wp-content/mu-plugins"
cp "$root/tests/Integration/observer.php" "$work/wp-content/mu-plugins/chapclick-test-observer.php"

CHAPCLICK_SMOKE_MODE=active wp eval-file "$root/tests/Integration/wordpress.php" --user=chapclick-admin
wp eval-file "$root/tests/Integration/settings.php" --user=chapclick-admin
CHAPCLICK_SMOKE_MODE=unauthorized wp eval-file "$root/tests/Integration/wordpress.php" --user=chapclick-reader
CHAPCLICK_SMOKE_MODE=missing wp eval-file "$root/tests/Integration/wordpress.php" --user=chapclick-admin --skip-plugins=chapclick-framework
CHAPCLICK_SMOKE_MODE=incompatible wp eval-file "$root/tests/Integration/wordpress.php" --user=chapclick-admin --skip-plugins=chapclick-framework
wp plugin deactivate chapclick-demo-plugin chapclick-demo-addon
wp plugin deactivate chapclick-framework
# Test data was created only on the disposable CI site.
addon_key="chapclick_s_$(printf %s chapclick-demo-addon:settings | sha256sum | cut -d ' ' -f1)"
wp option get "$addon_key" --format=json | grep -q Independent
wp option delete "$addon_key"
CHAPCLICK_SMOKE_MODE=missing wp eval-file "$root/tests/Integration/wordpress.php" --user=chapclick-admin
if wp plugin is-active chapclick-framework; then
    echo "Framework remained active after deactivation." >&2
    exit 1
fi
echo "Production ZIP installation, consumer registration, and deactivation smoke checks passed."

if [[ -n "${CHAPCLICK_WP_PATH:-}" ]]; then
    : "${CHAPCLICK_TEST_PASSWORD:?Browser site needs a disposable test password}"
    wp plugin activate chapclick-framework
    wp plugin activate chapclick-demo-plugin chapclick-demo-addon
    wp language core install fa_IR
    wp user create chapclick-rtl rtl@example.test --role=administrator --user_pass="$CHAPCLICK_TEST_PASSWORD" --porcelain
    wp user meta update chapclick-rtl locale fa_IR
    cp "$root/scripts/browser-observer.php" "$work/wp-content/mu-plugins/chapclick-browser-observer.php"
fi
