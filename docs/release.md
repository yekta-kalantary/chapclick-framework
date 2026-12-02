# Build, distribution and release policy

## Primary distribution

GitHub Releases: `chapclick-framework-0.1.0.zip` (proposed filename). Archive root `chapclick-framework/`, contains main plugin, PHP source, production autoload/vendor, `dist/` with assets/manifest, languages, license, third-party notices, readme and link to exact source tag/build instructions. No dev dependencies, node_modules, secrets, tests or local config in install ZIP. Source repo remains complete, including frontend source and lockfiles. Include checksum and generated dependency/license inventory. WordPress runtime requires neither Composer nor Node.

## WordPress.org target: blocked pending review

Official FAQ currently excludes framework/library-only plugins. Ask Plugin Review for eligibility guidance before preparing directory submission. No assumption of approval or policy exception. If not eligible, remain GitHub-only and reconsider distribution architecture only if directory availability is a hard product requirement. Do not create fake end-user features, auto-download frameworks, or use repository distribution to bypass policies. A genuine separately designed standalone product could be considered only if it independently meets guidelines and team approval.

If approved, maintain separate release packaging profiles: directory package uses WordPress.org updates, readme metadata and SVN tag workflow; GitHub package uses a verified `Update URI` to prevent slug collisions. Do not include an external updater in the directory package. The existing candidate uses manual updates; `Update URI` alone does not provide updates. Phase 06.2 now requires the GitHub update engine before stable publication. Define migration between channels before enabling both, one active copy per site. Verify slug availability and trademark/name concerns before submission. Phase 06 uses Update URI: false for the manual GitHub/external build to avoid slug collisions while the permanent repository is undecided. This does not implement an updater; a directory build would need a separate approved profile. Keep repository ownership out of public API identifiers and runtime contracts.

## CI release gates

- Pin action versions/SHAs and supported PHP/Node toolchain; use clean checkout of release tag.
- Validate composer metadata and install from lock (`composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction`) in staging; build frontend from `npm ci` and `npm run build`; ensure private vendor scoping retains public namespace if introduced. Run tests with dev dependencies before production staging.
- Lint, static analysis, unit, integration, E2E, vulnerability review and license scan. Fail on missing manifest/assets, incorrect plugin headers or unauthorized files. Verify archive contents and fresh installation in isolated WP environment; record real results.
- Publish only after maintainer review; record artifact SHA-256, source commit, changelog and test matrix. Do not label tested versions before tests pass. Provide backup/rollback instructions; GitHub-native updates are now required before the first approved stable publication; no separate update server is planned.

## License

Framework GPL-2.0-or-later (user decision). Retain notices for all included dependencies and copied UI code; verify GPL compatibility for exact locked versions and assets. `LICENSE` contains the GPL v2 license text (from the GNU GPL section of the WordPress source license); the project grants version 2 or later. Plugin headers must declare the SPDX identifier. License text is not a substitute for dependency license audit.

## Phase 06 candidate pipeline
See [Phase 06](phase-06.md) for exact artifact contract, reproducibility gate and owner-controlled publication checklist. No automatic release or tag is created. The candidate artifact is not an approval to publish.

## Approved roadmap extension (not implemented)

Phases 06.1–06.3 supersede the earlier manual-only release target. See [Release and Update Plan](release-update-plan.md). Current main is 0.2.0-alpha.2; the first stable version must be chosen explicitly. Preserve old candidate history. Merge approval is distinct from release approval; never silently publish untested branches or downgrade installed versions. The temporary repository owner/name is configuration, not a public API identity.

## Phase 06.1 implementation candidate
See [tagged release automation](phase-06-1.md). Explicit main-only dispatch with exact SHA and successful main push workflows; prerelease only until stable gates. The workflow publishes the tested candidate ZIP and associated source, verified by re-download from draft assets. No automatic update engine yet.
