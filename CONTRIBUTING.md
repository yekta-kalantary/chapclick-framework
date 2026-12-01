# Contributing (draft)

Use a feature branch and small reviewable pull requests. Include problem, design, tests, compatibility impact and screenshots for UI changes. No credentials in code or fixtures. Discuss breaking public changes with an ADR first. Use WPCS for WP-facing code, strict types and PSR-4 for PHP; resolve formatting conflicts via a committed PHPCS ruleset. PHPStan and TypeScript strict; ESLint/Prettier. Use explicit error objects, typed parameters and return types; avoid unnecessary abstractions.

Local development: Docker Compose or equivalent pinned WordPress environment, PHP 8.3 and WP 6.9 minimum. Node and Composer versions selected in Phase 01 from compatible supported tooling, documented in repo and CI. Commit lockfiles. Do not manually edit generated `dist/` or `vendor/`; rebuild. Test on minimum plus latest supported versions at release time, with explicit versions in CI. Use fixtures and demo consumers rather than real site data.

CI commands are planned in AGENTS.md; configure and validate in Phase 01. Require successful checks before merge; include documentation and changelog for user-visible changes. Contribution licensing follows GPL-2.0-or-later, retain third-party notices. Do not contribute proprietary material without permission.
