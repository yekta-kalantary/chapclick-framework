# Source verification and open decisions

Reviewed 2026-12-01. These sources justify platform constraints; design choices are ChapClick proposals and have not been tested.

| Source | Relevance |
|---|---|
| [Plugin Developer FAQ](https://developer.wordpress.org/plugins/wordpress-org/plugin-developer-faq/) | Framework/library-only directory exclusion |
| [Detailed Plugin Guidelines](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/) | GPL-compatible contents, human-readable source, update restrictions |
| [Plugin Dependencies](https://make.wordpress.org/core/2024/03/05/introducing-plugin-dependencies-in-wordpress-6-5/) | Slug dependencies, no version or load-order guarantee |
| [Plugin headers](https://developer.wordpress.org/plugins/plugin-basics/header-requirements/) | Requires PHP/WordPress, Update URI |
| [WordPress 6.9 server compatibility](https://make.wordpress.org/hosting/2026/05/27/wordpress-6-9-server-compatibility/) | Baseline environment |
| [REST authentication](https://developer.wordpress.org/rest-api/using-the-rest-api/authentication/) | Cookie and REST nonce |
| [REST custom endpoints](https://developer.wordpress.org/rest-api/extending-the-rest-api/adding-custom-endpoints/) | Permission callback and response conventions |
| [Options API](https://developer.wordpress.org/plugins/settings/options-api/) | Native persistence |
| [update_option](https://developer.wordpress.org/reference/functions/update_option/) | Return value and autoload behavior |
| [Script Modules](https://make.wordpress.org/core/2024/03/04/script-modules-in-6-5/) | Integration candidate, admin support to be tested |
| [React transition note](https://make.wordpress.org/core/2026/06/05/react-19-upgrade-temporarily-reverted-in-gutenberg/) | Coexistence/version risks |
| [shadcn Vite](https://ui.shadcn.com/docs/installation/vite), [RTL](https://ui.shadcn.com/docs/rtl) | UI setup, logical direction support |
| [Tailwind Preflight](https://tailwindcss.com/docs/preflight) | Omit global reset, prefix |

## Open decisions and blockers

- The current development repository is established; its location is temporary. Plugin slug and Composer package availability are not checked or reserved. Permanent distribution location is pending.
- WordPress.org eligibility requires written clarification; GitHub path viable independent of it.
- Proposed runtime isolation uses bundled React, not WP React. Benchmark bundle and test coexistence; exact versions of React, Tailwind, shadcn dependencies, Vite, Node, Composer/testing packages remain unpinned pending compatibility checks. Browser support target TBD.
- Native hook callback failure tests are pending. Isolation is limited to atomic registration and consumer handling of documented exceptions; arbitrary third-party PHP failures are not guaranteed recoverable.
- Full JSON schema machine-readable validator, atomic concurrency, migrations and public renderer ABI not implemented; explicitly deferred.
- Security contact and maintenance policy require owner approval. GPL compatibility of exact dependencies not audited yet.
- Public docs authored in English for global audience.

## Test matrix plan (not executed)

PHP 8.3 + WP 6.9 minimum pair mandatory. Test minimum WP with newer supported PHP and latest stable WP with minimum PHP; select currently supported combinations from official compatibility table at implementation. Test clean and upgraded database, persistent cache, multisite site-local mode, plain and pretty permalinks, active theme and two consumers, missing/incompatible framework, RTL/LTR, major modern browsers, security failure paths. Record exact versions and pass/fail in release notes; do not infer support from declared minimums.

## Phase 05 matrix update (2026-12-02)
Minimum PHP 8.3/WP 6.9 remains mandatory. Added PHP 8.4 with WP 6.9, PHP 8.3 with WP 7.1.5 (official stable release: https://wordpress.org/news/2026/11/wordpress-7-1-5-release/), network-active multisite, and Playwright WebKit jobs. See docs/phase-05.md for scope and pending gates; record CI results before claiming compatibility.
