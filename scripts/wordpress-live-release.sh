#!/usr/bin/env bash
# Install only previously verified public release ZIPs in a fresh disposable database/site.
set -euo pipefail
root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
: "${CHAPCLICK_LIVE_DISPOSABLE:?Explicit disposable opt-in required}"
test "$CHAPCLICK_LIVE_DISPOSABLE" = 1
: "${WP_CLI_PHAR:?Verified CLI path required}"
: "${WP_DB_HOST:?Isolated database host required}"
: "${WP_DB_NAME:?Empty disposable database required}"
: "${WP_DB_USER:?Database user required}"
: "${WP_DB_PASSWORD:?Database password required}"
: "${CHAPCLICK_LIVE_PAIR:?Verified release directory required}"
: "${CHAPCLICK_LIVE_PRIOR_VERSION:?Prior version required}"
: "${CHAPCLICK_LIVE_PRIOR_COMMIT:?Prior commit required}"
: "${CHAPCLICK_LIVE_TARGET_VERSION:?Target version required}"
: "${CHAPCLICK_LIVE_TARGET_COMMIT:?Target commit required}"
: "${CHAPCLICK_TEST_MODE:?Single or multisite required}"
[[ "$CHAPCLICK_TEST_MODE" == single || "$CHAPCLICK_TEST_MODE" == multisite ]]
[[ "$WP_DB_HOST" =~ ^127\.0\.0\.1:[0-9]+$ ]]
[[ "$WP_DB_NAME" == wordpress ]]
python3 "$root/scripts/release_bundle.py" verify "$CHAPCLICK_LIVE_PAIR/prior" "$CHAPCLICK_LIVE_PRIOR_VERSION" "$CHAPCLICK_LIVE_PRIOR_COMMIT"
python3 "$root/scripts/release_bundle.py" verify "$CHAPCLICK_LIVE_PAIR/target" "$CHAPCLICK_LIVE_TARGET_VERSION" "$CHAPCLICK_LIVE_TARGET_COMMIT"
prior="$CHAPCLICK_LIVE_PAIR/prior/chapclick-framework-$CHAPCLICK_LIVE_PRIOR_VERSION.zip"
target="$CHAPCLICK_LIVE_PAIR/target/chapclick-framework-$CHAPCLICK_LIVE_TARGET_VERSION.zip"
work="$(mktemp -d)"
state="$(mktemp)"
server=""
cleanup() {
    if [[ -n "$server" ]]; then kill "$server" 2>/dev/null || true; wait "$server" 2>/dev/null || true; fi
    rm -f "$state"
    rm -rf "$work"
}
trap cleanup EXIT
wp() { php "$WP_CLI_PHAR" --path="$work" "$@"; }
version="${CHAPCLICK_WP_VERSION:-6.9}"
wp core download --version="$version"
wp core verify-checksums --version="$version"
wp config create --dbname="$WP_DB_NAME" --dbuser="$WP_DB_USER" --dbpass="$WP_DB_PASSWORD" --dbhost="$WP_DB_HOST"
if [[ -n "$(wp db query 'SHOW TABLES;' --skip-column-names)" ]]; then
    echo "Refusing a nonempty database." >&2
    exit 1
fi
wp config set DISABLE_WP_CRON true --raw
url=http://chapclick.test
network=()
if [[ "$CHAPCLICK_TEST_MODE" == multisite ]]; then
    wp core multisite-install --url="$url" --title="ChapClick Live CI" --admin_user=chapclick-admin --admin_password="$(openssl rand -hex 24)" --admin_email=admin@example.test --skip-email
    wp site create --slug=second --title="Second site" --email=admin@example.test
    network=(--network)
else
    url=http://127.0.0.1:8082
    wp core install --url="$url" --title="ChapClick Live CI" --admin_user=chapclick-admin --admin_password="$(openssl rand -hex 24)" --admin_email=admin@example.test --skip-email
fi
wp plugin install "$prior"
wp plugin activate chapclick-framework "${network[@]}"
cp -R "$root/examples/chapclick-demo-plugin" "$root/examples/chapclick-demo-addon" "$work/wp-content/plugins/"
mkdir -p "$work/wp-content/mu-plugins"
cp "$root/tests/Integration/reader-observer.php" "$work/wp-content/mu-plugins/chapclick-reader-observer.php"
cp "$root/tests/Integration/migration-observer.php" "$work/wp-content/mu-plugins/chapclick-migration-observer.php"
if [[ "$CHAPCLICK_TEST_MODE" == multisite ]]; then
    wp plugin activate chapclick-demo-plugin --url="$url"
    wp plugin activate chapclick-demo-plugin chapclick-demo-addon --url="$url/second/"
    CHAPCLICK_NETWORK_MODE=primary wp eval-file "$root/tests/Integration/multisite.php" --url="$url" --user=chapclick-admin
    CHAPCLICK_NETWORK_MODE=secondary wp eval-file "$root/tests/Integration/multisite.php" --url="$url/second/" --user=chapclick-admin
else
    wp plugin activate chapclick-demo-plugin chapclick-demo-addon
    wp eval '
        foreach (["chapclick-demo-plugin" => ["site_name"=>"Live prior","enabled"=>true,"mode"=>"basic"], "chapclick-demo-addon" => ["site_name"=>"Independent"]] as $module=>$values) {
            $r=new WP_REST_Request("PUT","/chapclick/v1/modules/$module/pages/settings/settings");
            $r->set_header("Content-Type","application/json");
            $r->set_body(wp_json_encode(["schemaVersion"=>1,"settingsVersion"=>1,"values"=>$values]));
            if (rest_do_request($r)->get_status()!==200) { exit(1); }
        }
    ' --user=chapclick-admin
fi
snapshot() {
    CHAPCLICK_NATIVE_ACTION="$1" CHAPCLICK_NATIVE_STATE="$state" CHAPCLICK_NATIVE_EXPECT_ZIP="$2" \
        wp eval-file "$root/tests/Integration/native-upgrade.php" --url="$url" --user=chapclick-admin
    if [[ "$1" == verify && "$CHAPCLICK_TEST_MODE" == multisite ]]; then
        CHAPCLICK_NATIVE_ACTION=verify CHAPCLICK_NATIVE_STATE="$state" CHAPCLICK_NATIVE_EXPECT_ZIP="$2" \
            wp eval-file "$root/tests/Integration/native-upgrade.php" --url="$url/second/" --user=chapclick-admin
    fi
}
live() {
    CHAPCLICK_LIVE_ACTION="$1" wp eval-file "$root/tests/Integration/live-update.php" --url="$url" --user=chapclick-admin
}
rollback() {
    wp plugin install "$prior" --force
    if ! wp plugin is-active chapclick-framework "${network[@]}"; then wp plugin activate chapclick-framework "${network[@]}"; fi
    snapshot verify "$prior"
}
snapshot snapshot "$prior"
live stable
live preview
live bulk
snapshot verify "$target"
live current
rollback
CHAPCLICK_LIVE_ACTION=cli wp plugin update chapclick-framework --require="$root/tests/Integration/live-update-cli.php" --url="$url" --user=chapclick-admin
snapshot verify "$target"
live current
if [[ "$CHAPCLICK_TEST_MODE" == single ]]; then
    rollback
    log="$work/chapclick-live-server.log"
    php -S 127.0.0.1:8082 -t "$work" >"$log" 2>&1 &
    server=$!
    curl --fail --silent --show-error --retry 5 --retry-connrefused --retry-delay 1 "$url/" >/dev/null
    for setting in off on; do
        CHAPCLICK_LIVE_ACTION="cron-$setting" wp cron event run wp_version_check --require="$root/tests/Integration/live-update-cli.php" --url="$url" --user=chapclick-admin
        expected="$prior"
        if [[ "$setting" == on ]]; then expected="$target"; fi
        snapshot verify "$expected"
    done
    grep -Eq '\[200\]: GET /[?].*wp_scrape_key=' "$log"
    live current
    echo "Real scheduled automatic update and local fatal-error loopback verified."
fi
echo "Live GitHub tagged-package acceptance passed ($CHAPCLICK_TEST_MODE): $CHAPCLICK_LIVE_PRIOR_VERSION -> $CHAPCLICK_LIVE_TARGET_VERSION"
