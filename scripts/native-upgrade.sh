#!/usr/bin/env bash
# Sourced only inside the disposable WordPress integration harness after consumer fixtures are seeded.
cc_native_upgrade() {
    local mode="$1" prior="$CHAPCLICK_NATIVE_PRIOR_ZIP" target="$root/build/chapclick-framework-admin-ui.zip"
    local state case_name version
    local -a network=()
    if [[ "$mode" == multisite ]]; then network=(--network); fi
    test -f "$prior"
    test -f "$target"
    state="$(mktemp "$work/chapclick-native-state.XXXXXX")"
    version="$(sed -n 's/^ \* Version: //p' "$root/chapclick-framework.php")"
    # Start with exact old source-built package, not an edited version header.
    wp plugin install "$prior" --force
    if ! wp plugin is-active chapclick-framework "${network[@]}"; then
        wp plugin activate chapclick-framework "${network[@]}"
    fi
    test "$(wp plugin get chapclick-framework --field=version)" = "0.2.0-alpha.4"
    if [[ "$mode" == single ]]; then
        CHAPCLICK_ROLLBACK_MODE=seed wp eval-file "$root/tests/Integration/rollback.php" --user=chapclick-admin
    fi
    CHAPCLICK_NATIVE_ACTION=snapshot CHAPCLICK_NATIVE_STATE="$state" CHAPCLICK_NATIVE_EXPECT_ZIP="$prior" \
        wp eval-file "$root/tests/Integration/native-upgrade.php" --user=chapclick-admin
    for case_name in offline rate-limit missing-asset malformed incompatible tamper redirect unsafe-zip no-update repository-moved relocated-asset post-install; do
        CHAPCLICK_NATIVE_ACTION=upgrade CHAPCLICK_NATIVE_CASE="$case_name" CHAPCLICK_NATIVE_TARGET="$target" \
            wp eval-file "$root/tests/Integration/native-upgrade.php" --user=chapclick-admin
        CHAPCLICK_NATIVE_ACTION=verify CHAPCLICK_NATIVE_STATE="$state" CHAPCLICK_NATIVE_EXPECT_ZIP="$prior" \
            wp eval-file "$root/tests/Integration/native-upgrade.php" --user=chapclick-admin
    done
    CHAPCLICK_NATIVE_ACTION=upgrade CHAPCLICK_NATIVE_CASE=valid CHAPCLICK_NATIVE_TARGET="$target" \
        wp eval-file "$root/tests/Integration/native-upgrade.php" --user=chapclick-admin
    test "$(wp plugin get chapclick-framework --field=version)" = "$version"
    CHAPCLICK_NATIVE_ACTION=verify CHAPCLICK_NATIVE_STATE="$state" CHAPCLICK_NATIVE_EXPECT_ZIP="$target" \
        wp eval-file "$root/tests/Integration/native-upgrade.php" --user=chapclick-admin
    if [[ "$mode" == multisite ]]; then
        CHAPCLICK_NATIVE_ACTION=verify CHAPCLICK_NATIVE_STATE="$state" CHAPCLICK_NATIVE_EXPECT_ZIP="$target" \
            wp eval-file "$root/tests/Integration/native-upgrade.php" --user=chapclick-admin --url=http://chapclick.test/second/
    fi
    # Verified manual file rollback and second native upgrade, with the same database.
    wp plugin install "$prior" --force
    if ! wp plugin is-active chapclick-framework "${network[@]}"; then
        wp plugin activate chapclick-framework "${network[@]}"
    fi
    CHAPCLICK_NATIVE_ACTION=verify CHAPCLICK_NATIVE_STATE="$state" CHAPCLICK_NATIVE_EXPECT_ZIP="$prior" \
        wp eval-file "$root/tests/Integration/native-upgrade.php" --user=chapclick-admin
    CHAPCLICK_NATIVE_ACTION=upgrade CHAPCLICK_NATIVE_CASE=valid CHAPCLICK_NATIVE_TARGET="$target" \
        wp eval-file "$root/tests/Integration/native-upgrade.php" --user=chapclick-admin
    CHAPCLICK_NATIVE_ACTION=verify CHAPCLICK_NATIVE_STATE="$state" CHAPCLICK_NATIVE_EXPECT_ZIP="$target" \
        wp eval-file "$root/tests/Integration/native-upgrade.php" --user=chapclick-admin
    # Reinstall old exact package, then use the real WP-CLI plugin update command.
    wp plugin install "$prior" --force
    if ! wp plugin is-active chapclick-framework "${network[@]}"; then
        wp plugin activate chapclick-framework "${network[@]}"
    fi
    CHAPCLICK_NATIVE_ACTION=verify CHAPCLICK_NATIVE_STATE="$state" CHAPCLICK_NATIVE_EXPECT_ZIP="$prior" \
        wp eval-file "$root/tests/Integration/native-upgrade.php" --user=chapclick-admin
    CHAPCLICK_NATIVE_ACTION=cli CHAPCLICK_NATIVE_CASE=valid CHAPCLICK_NATIVE_TARGET="$target" \
        wp plugin update chapclick-framework --require="$root/tests/Integration/native-upgrade-cli.php" --user=chapclick-admin
    test "$(wp plugin get chapclick-framework --field=version)" = "$version"
    CHAPCLICK_NATIVE_ACTION=verify CHAPCLICK_NATIVE_STATE="$state" CHAPCLICK_NATIVE_EXPECT_ZIP="$target" \
        wp eval-file "$root/tests/Integration/native-upgrade.php" --user=chapclick-admin
    if [[ "$mode" == multisite ]]; then
        CHAPCLICK_NATIVE_ACTION=verify CHAPCLICK_NATIVE_STATE="$state" CHAPCLICK_NATIVE_EXPECT_ZIP="$target" \
            wp eval-file "$root/tests/Integration/native-upgrade.php" --user=chapclick-admin --url=http://chapclick.test/second/
    fi
    if [[ "$mode" == single ]]; then
        cc_native_cron "$prior" "$target" "$state"
    fi
    rm -f "$state"
    echo "Exact candidate native upgrade, pre/post-install failures, core automatic-update policy, WP-CLI and file rollback passed ($mode)."
}

# Test the core scheduled version-check event on a local HTTP WordPress instance.
# The separate PHP process handles the actual fatal-error loopback. No other updates or mail are permitted.
cc_native_cron() (
    local prior="$1" target="$2" state="$3"
    local old_site old_home server log
    old_site="$(wp option get siteurl)"
    old_home="$(wp option get home)"
    log="$(mktemp "$work/chapclick-cron-log.XXXXXX")"
    wp plugin install "$prior" --force
    if ! wp plugin is-active chapclick-framework; then wp plugin activate chapclick-framework; fi
    CHAPCLICK_NATIVE_ACTION=verify CHAPCLICK_NATIVE_STATE="$state" CHAPCLICK_NATIVE_EXPECT_ZIP="$prior" \
        wp eval-file "$root/tests/Integration/native-upgrade.php" --user=chapclick-admin
    # Avoid an unrelated HTTP-triggered cron during the controlled CLI event.
    if wp config has DISABLE_WP_CRON; then
        echo "Unexpected existing cron configuration in disposable test." >&2
        exit 1
    fi
    wp config set DISABLE_WP_CRON true --raw
    wp option update siteurl http://127.0.0.1:8082
    wp option update home http://127.0.0.1:8082
    php -S 127.0.0.1:8082 -t "$work" >"$log" 2>&1 &
    server=$!
    cleanup() {
        kill "$server" 2>/dev/null || true
        wait "$server" 2>/dev/null || true
        wp option update siteurl "$old_site"
        wp option update home "$old_home"
        wp config delete DISABLE_WP_CRON
        rm -f "$log"
    }
    trap cleanup EXIT
    curl --fail --silent --show-error --retry 5 --retry-connrefused --retry-delay 1 http://127.0.0.1:8082/ >/dev/null
    for setting in off on; do
        CHAPCLICK_NATIVE_ACTION="cron-$setting" CHAPCLICK_NATIVE_CASE=valid CHAPCLICK_NATIVE_TARGET="$target" \
            wp cron event run wp_version_check --require="$root/tests/Integration/native-upgrade-cli.php" --user=chapclick-admin
        expected="$prior"
        if [[ "$setting" == on ]]; then expected="$target"; fi
        CHAPCLICK_NATIVE_ACTION=verify CHAPCLICK_NATIVE_STATE="$state" CHAPCLICK_NATIVE_EXPECT_ZIP="$expected" \
            wp eval-file "$root/tests/Integration/native-upgrade.php" --user=chapclick-admin
    done
    # Do not let a successful filesystem comparison mask a skipped loopback.
    grep -Eq '\[200\]: GET /[?].*wp_scrape_key=' "$log"
    echo "Scheduled native auto-update and real local fatal-error loopback passed."
)
