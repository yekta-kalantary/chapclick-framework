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
    rm -f "$state"
    echo "Exact candidate native upgrade, pre/post-install failures, core automatic-update policy, WP-CLI and file rollback passed ($mode)."
}
