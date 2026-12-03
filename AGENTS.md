# Instructions for coding agents

Read `README.md`, `ROADMAP.md`, `docs/development-phases.md`, `ARCHITECTURE.md`, relevant `docs/contracts/`, ADRs and current milestone before changing code. Do not invent Chapclick APIs or claim an unimplemented feature works.

## Invariants

- PHP minimum 8.3, WordPress minimum 6.9, root namespace `Chapclick`, GPL-2.0-or-later. Plugin-first shared runtime; no required Composer installation on host.
- Public contracts are explicit and versioned. Do not change signature, hook, identifier, route, persisted shape or schema silently; propose/update ADR and migration plan.
- Prefer simple constructor injection/composition and WordPress native APIs. Do not add a generic container, ORM, router or additional dependency without a real use case and tests.
- All requests untrusted. Check capability on menu/render/REST, validate on server, allowlist fields, sanitize and escape at output; nonce is not authorization. No unsafe dynamic code, remote runtime JS, credentials or sensitive logs.
- Module ownership is derived from registry; no arbitrary option keys. No destructive deactivation/uninstall. Avoid global state and assets outside owned pages. No global Tailwind Preflight.
- Keep PHP and TS schema fixtures synchronized. Explicitly document any behavior difference. Do not add renderer SDK until its ADR is accepted.
- English source/docs, localizable user-facing strings, RTL support. Use `Chapclick` exactly; do not change case to `ChapClick` in namespaces.

## Workflow

1. Identify task, relevant contracts and acceptance tests; keep scope to milestone.
2. Implement smallest coherent change and tests. Do not create empty architectural layers solely because a directory is listed.
3. Run relevant lint/type/static/unit/integration/E2E checks. PHP and frontend commands are configured; follow the current milestone and never claim an unrun check passed.
4. Report actual commands/results, unrun tests and blockers. Never fabricate results. Update docs/changelog for public changes.
5. No publish, external repository mutation, release, migration or destructive action without authorization.

Foundation commands: `composer validate --strict`, `composer audit --locked`, `composer lint`, `composer analyse`, `composer test`, `composer package`. Run `scripts/wordpress-smoke.sh` with an isolated empty test database. See `docs/development.md`. Frontend commands: `npm ci`, `npm run lint`, `npm run typecheck`, `npm run test`, `npm run build`, `npm run test:e2e`. Run frontend tests against the isolated WordPress site per docs/phase-02.md. Phase 03 shares schema fixtures between PHP and TypeScript.

## Cross-agent continuity

- Repository documentation is the durable source of truth; do not assume access to earlier chats. Start from the live main SHA, open PRs, branch heads and the handoff ledger in `docs/development-phases.md`. Reconcile contradictions before editing.
- Continue an existing in-scope PR instead of duplicating a branch; otherwise use one dedicated branch/PR for one milestone. Never develop directly on main. Keep dependent PRs ordered. Do not silently skip a release gate or an unresolved ADR.
- Before handoff, update the milestone status, concrete outstanding work, test evidence (SHA, workflow/run links and actual result), blockers and next action. Distinguish implemented, merged, verified and publicly released. Never write secrets, local chat contents or user-specific data into this public repo.
- Merge only within maintainer authorization, after technical review and all final-head/current-base gates. Verify resulting main tree. Publication requires separately approved version/commit and the release workflow; no automated stable release, tag overwrite or bypass of checks.
