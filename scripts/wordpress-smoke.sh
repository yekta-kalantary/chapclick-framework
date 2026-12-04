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
# WP-CLI 2.12 tar extraction truncated long 7.1.5 core paths in CI.
# Fetch the official ZIP and retain the independent core checksum gate.
if [[ "$wp_version" == "7.1.5" ]]; then
    download="$(mktemp -d)"
    curl --fail --silent --show-error --location --retry 3 "https://wordpress.org/wordpress-7.1.5.zip" -o "$download/core.zip"
    unzip -tq "$download/core.zip"
    unzip -q "$download/core.zip" -d "$download"
    cp -a "$download/wordpress/." "$work/"
    rm -rf "$download"
else
    wp core download --version="$wp_version"
fi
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
# Optional cache job uses only a dedicated loopback Redis instance in disposable CI.
if [[ -n "${CHAPCLICK_REDIS_PORT:-}" ]]; then
    [[ "$CHAPCLICK_REDIS_PORT" =~ ^[0-9]{1,5}$ ]]
    (( CHAPCLICK_REDIS_PORT > 0 && CHAPCLICK_REDIS_PORT <= 65535 ))
    wp config set WP_REDIS_HOST 127.0.0.1
    wp config set WP_REDIS_PORT "$CHAPCLICK_REDIS_PORT" --raw
    wp config set WP_REDIS_CLIENT phpredis
    wp config set WP_REDIS_PREFIX "chapclick-ci-$(openssl rand -hex 8):"
    wp plugin install redis-cache --version=3.0.2
    wp plugin verify-checksums redis-cache
    wp plugin activate redis-cache
    wp redis enable
    wp redis status
    wp eval 'if (!wp_using_ext_object_cache() || !wp_cache_set("probe", "persistent", "chapclick-ci", 300)) { exit(1); }'
    wp eval 'if (!wp_using_ext_object_cache() || wp_cache_get("probe", "chapclick-ci") !== "persistent") { exit(1); }'
    echo "Redis object cache verified across separate WordPress processes."
fi
wp plugin install "$root/build/chapclick-framework-admin-ui.zip" --activate
wp plugin is-active chapclick-framework
cp -R "$root/examples/chapclick-demo-plugin" "$root/examples/chapclick-demo-addon" "$work/wp-content/plugins/"
cp -R "$root/examples/chapclick-demo-theme" "$work/wp-content/themes/"
wp plugin activate chapclick-demo-plugin chapclick-demo-addon
wp theme activate chapclick-demo-theme
wp user create chapclick-reader reader@example.test --role=subscriber --user_pass="$(openssl rand -hex 24)" --porcelain
mkdir -p "$work/wp-content/mu-plugins"
cp "$root/tests/Integration/observer.php" "$work/wp-content/mu-plugins/chapclick-test-observer.php"
cp "$root/tests/Integration/reader-observer.php" "$work/wp-content/mu-plugins/chapclick-reader-observer.php"
cp "$root/tests/Integration/migration-observer.php" "$work/wp-content/mu-plugins/chapclick-migration-observer.php"
cp "$root/tests/Integration/advanced-fields-observer.php" "$work/wp-content/mu-plugins/chapclick-advanced-fields-observer.php"
cp "$root/tests/Integration/extended-fields-observer.php" "$work/wp-content/mu-plugins/chapclick-extended-fields-observer.php"
cp "$root/tests/Integration/media-fields-observer.php" "$work/wp-content/mu-plugins/chapclick-media-fields-observer.php"

CHAPCLICK_SMOKE_MODE=active wp eval-file "$root/tests/Integration/wordpress.php" --user=chapclick-admin
wp eval-file "$root/tests/Integration/settings.php" --user=chapclick-admin
wp eval-file "$root/tests/Integration/settings-reader.php" --user=chapclick-admin
wp eval-file "$root/tests/Integration/migrations.php" --user=chapclick-admin
wp eval-file "$root/tests/Integration/advanced-fields.php" --user=chapclick-admin
wp eval-file "$root/tests/Integration/extended-fields.php" --user=chapclick-admin
wp eval-file "$root/tests/Integration/media-fields.php" --user=chapclick-admin
CHAPCLICK_UPDATE_FIXTURE="$root/build/chapclick-framework-admin-ui.zip" wp eval-file "$root/tests/Integration/updater.php" --user=chapclick-admin
CHAPCLICK_UPDATE_MODE=preview CHAPCLICK_UPDATE_FIXTURE="$root/build/chapclick-framework-admin-ui.zip" wp eval-file "$root/tests/Integration/updater.php" --user=chapclick-admin
CHAPCLICK_SMOKE_MODE=unauthorized wp eval-file "$root/tests/Integration/wordpress.php" --user=chapclick-reader
CHAPCLICK_SMOKE_MODE=missing wp eval-file "$root/tests/Integration/wordpress.php" --user=chapclick-admin --skip-plugins=chapclick-framework
CHAPCLICK_SMOKE_MODE=incompatible wp eval-file "$root/tests/Integration/wordpress.php" --user=chapclick-admin --skip-plugins=chapclick-framework
# Optional rollback exercise uses only the explicitly supplied prior candidate ZIP.
if [[ -n "${CHAPCLICK_ROLLBACK_ZIP:-}" ]]; then
    test -f "$CHAPCLICK_ROLLBACK_ZIP"
    CHAPCLICK_ROLLBACK_MODE=seed wp eval-file "$root/tests/Integration/rollback.php" --user=chapclick-admin
    wp plugin install "$CHAPCLICK_ROLLBACK_ZIP" --force
    if ! wp plugin is-active chapclick-framework; then wp plugin activate chapclick-framework; fi
    test "$(wp plugin get chapclick-framework --field=version)" = "0.1.0-alpha.4"
    CHAPCLICK_ROLLBACK_MODE=old wp eval-file "$root/tests/Integration/rollback.php" --user=chapclick-admin
    wp plugin install "$root/build/chapclick-framework-admin-ui.zip" --force
    if ! wp plugin is-active chapclick-framework; then wp plugin activate chapclick-framework; fi
    test "$(wp plugin get chapclick-framework --field=version)" = "$(sed -n 's/^ \* Version: //p' "$root/chapclick-framework.php")"
    CHAPCLICK_ROLLBACK_MODE=new wp eval-file "$root/tests/Integration/rollback.php" --user=chapclick-admin
    echo "Candidate ZIP downgrade and re-upgrade preserved consumer settings."
fi
if [[ -n "${CHAPCLICK_NATIVE_PRIOR_ZIP:-}" ]]; then
    source "$root/scripts/native-upgrade.sh"
    cc_native_upgrade single
fi
wp plugin deactivate chapclick-demo-plugin chapclick-demo-addon
wp plugin deactivate chapclick-framework
# Test data was created only on the disposable CI site.
addon_key="chapclick_s_$(printf %s chapclick-demo-addon:settings | sha256sum | cut -d ' ' -f1)"
wp option get "$addon_key" --format=json | grep -q Independent
wp option delete "$addon_key"
if [[ -n "${CHAPCLICK_REDIS_PORT:-}" ]]; then
    CHAPCLICK_CACHE_KEY="$addon_key" wp eval 'if (!wp_using_ext_object_cache() || get_option(getenv("CHAPCLICK_CACHE_KEY"), null) !== null) { exit(1); }'
    echo "Persistent object-cache option invalidation verified after deletion."
fi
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
    CHAPCLICK_MEDIA_BROWSER=1 wp eval-file "$root/tests/Integration/media-fixtures.php" --user=chapclick-admin
    cp "$root/scripts/browser-observer.php" "$work/wp-content/mu-plugins/chapclick-browser-observer.php"
fi
