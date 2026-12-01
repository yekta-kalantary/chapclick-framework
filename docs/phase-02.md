# Phase 02 — Admin UI engine (candidate)

## Implementation and decisions

Stacked on the verified Phase 01 branch while PR #1 awaits maintainer review. No merge or public release is implied. ADR 0003 remains subject to review. The private React 19 bundle deliberately does not use WordPress React; this avoids cross-runtime coupling for standalone pages. Uses WordPress script modules with versioned Vite filenames and local files only. No global root or public component API.

- PHP manifest reader validates the entry, all static and dynamic chunks and linked CSS/assets; resolves static styles recursively; only actual authorized hook suffixes enqueue. Invalid/missing assets render an escaped localized fallback.
- Version 1 bootstrap consists of module/page ID, title, WP user locale, dir and localized PHP messages. No REST URL/nonce yet because Phase 04 owns endpoints. Decoder fails closed. React uses one root per host and unmounts removed hosts; React text escaping, local portals and direction provider.
- Local Button, Card and Dialog derive from pinned MIT shadcn source. Tailwind v4 utilities have cc: prefix, no Preflight. PostCSS scopes compiled selectors and rejects unprefixed global property registrations/keyframes. Build verifies emitted CSS and gzip budgets (150 KiB JS, 35 KiB CSS). Native CSS handles explicit component states.
- The demo dialog is transient; no settings can be persisted. WordPress-localized strings are passed from PHP, so future catalogs need no JS runtime translation dependency. Full translation catalog is not part of this spike; RTL tested with WordPress fa_IR locale.
- Browser target: Chromium 111+, Firefox 128+, Safari 16.4+ (Tailwind v4 modern CSS baseline). Current CI verifies Chromium and Firefox only; Safari/WebKit and wider production matrix remain future checks.
- No new runtime PHP dependencies. Frontend lock resolved by real npm in CI. Third-party notices are generated from installed production dependency licenses plus emitted build-time code and shadcn MIT source; full release audit is a later release gate.

## Commands

Use Node 22.x (CI pins 22.23.5) and npm 11.21.1; the initial npm 10.9.9 resolver crashed in Arborist (edgesOut), so the verified npm 11 release is explicitly pinned. Use the committed npm lock once generated. Run npm ci, npm run lint, npm run typecheck, npm test, npm run build, then composer lint, composer analyse, composer test, composer package. The package now requires a valid manifest and includes dist and third-party notices. Run npm run test:e2e against the isolated WP test site set up by scripts/wordpress-smoke.sh with CHAPCLICK_WP_PATH, CHAPCLICK_TEST_URL and disposable CHAPCLICK_TEST_PASSWORD. See CI for exact setup; never use a real site or database.

## Gates

- Actual locked npm install and audit; PHP/TS static checks and unit tests.
- Bundle size and stylesheet selector scope measured; no frontend asset outside owned screens.
- Fresh install ZIP, consumer compatibility, authorized menu/render, invalid manifest unit tests.
- Browser mount, two consumers, WordPress React coexistence, outside-root CSS isolation, local modal portal, keyboard/focus restoration, cleanup on root removal, narrow RTL and dashboard without assets.
- Results recorded on PR. Keep phase 02 separate from phase 01 until owner reviews both.

References: https://vite.dev/guide/backend-integration.html ; https://developer.wordpress.org/reference/functions/wp_enqueue_script_module/ ; https://developer.wordpress.org/reference/hooks/admin_enqueue_scripts/ ; https://tailwindcss.com/docs/preflight ; https://ui.shadcn.com/docs/installation/vite .
