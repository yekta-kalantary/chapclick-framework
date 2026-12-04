# Alpha.9 — updater and native form UI hotfix candidate

Base source ZIP identifies commit `c8769551b9f9133e6ef2b3cd30c4da07c2087ab1`; live repository state not checked. Source candidate only; no public tag/release or install ZIP. API 1.5.0, REST/schema and storage remain unchanged.

## Updater

The old implementation queries `/releases/latest` unless the explicit preview constant is true. A GitHub prerelease-only project therefore cannot discover its next alpha without configuration. The hotfix follows the installed channel for valid prerelease versions; explicit true/false overrides, stable defaults to stable. Core still owns scheduling/authorization and all GitHub asset digests, compatibility checks, canonical ZIP path, and fresh package verification remain in place. This addresses the identified channel mismatch, not all possible host/network failures.

For currently installed alpha.4–alpha.8, add `define('CHAPCLICK_UPDATE_PRERELEASE', true);` in wp-config.php before the stop-editing line (edit any existing definition instead of duplicating it), then Dashboard > Updates > Check again. Allow the release cache (up to an hour) to expire if necessary. For WP-CLI, `wp transient delete chapclick_release_v1_preview --network`, `wp transient delete update_plugins --network`, then `wp eval 'wp_update_plugins();'`. Verify active canonical `chapclick-framework/chapclick-framework.php`, ZipArchive, public release assets and PHP/WP requirements. If blocked, manually install a verified approved build on staging first. The source ZIP is not an install package. Never bypass hash/manifest checks.

## Form fields

All schema types reviewed: text, textarea, email, url, number, select, toggle, checkbox, radio, multiselect, color, date, time, slider. Preserve controlled values and native number/temporal editing buffers. Scoped shadcn-inspired tokens, checkbox/radio indicator resets, select chevron, slider track/thumb, switch, color and field-group styles; logical properties, system dark mode, focus/error/disabled and forced-colors rules. Native browser dropdown and date/time/color popovers are retained; exact Radix/shadcn parity is not asserted. No new npm package or runtime API.

## Validation and release gate

Local PHP syntax and entrypoint guards passed. Added unit channel cases, modified real WP integration channel fixtures, and browser appearance/keyboard/scope regression. Full PHPUnit, PHPCS, PHPStan, npm build/lint/typecheck/Vitest and WordPress/Playwright matrix were not run: no Composer/vendor/ZipArchive, npm dependency install failed (offline cache miss and online npm failure). Run repository CI and inspect browser screenshots (LTR/RTL, light/dark, disabled/invalid states) before approval. Verify actual published ZIP and real native discovery/upgrade from old alpha and subsequent alpha.9 on staging, preserving consumer settings. No security checks may be relaxed. Next phase only after acceptance: 07.3.3 Image/File/Gallery.
