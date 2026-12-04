# ChapClick WordPress Development Framework

**Phase 07.3.3 — Media Fields (0.2.0-alpha.10 candidate)**

ChapClick is a proposed open-source, shared-runtime WordPress development framework. It lets plugins and themes define administrative interfaces in PHP and renders them through a single React/TypeScript runtime using shadcn/ui. Consumers do not need Composer or Node.js at runtime.

This branch adds a private React admin runtime with shadcn-derived components, scoped Tailwind CSS, production assets and a versioned bootstrap contract. Phase 04 adds a REST-backed schema-driven settings form, server validation and site-local option storage. See [Phase 05](docs/phase-05.md) for hardening and compatibility gates, the [consumer quickstart](docs/developer/quickstart.md) and [upgrade/rollback runbook](docs/developer/upgrade-rollback.md). See [release candidate workflow](docs/phase-06.md) for package verification, exact source and publication gates. Phase 07.1 adds the additive [public settings reader](docs/contracts/settings-reader.md) and typed immutable snapshots for trusted PHP. Phase 07.2 adds explicit [settings migrations](docs/contracts/migrations.md) with default dry run and guarded commit. Phase 07.3.1 adds [Number, Email, Url, Radio and Checkbox](docs/phase-07-3-1.md), typed numeric snapshots and API 1.4.0. Public alpha.5/6 live prerelease acceptance passed; alpha.7 is publicly released. Phase 07.3.2 adds [MultiSelect, ColorPicker, DatePicker, TimePicker and Slider](docs/phase-07-3-2.md), bounded string lists and API 1.5.0. Alpha.8 is merged and exact-main CI passed; publication pending. Phase 07.3.3 adds [Image, File and Gallery](docs/phase-07-3-3.md), native WordPress Media Library and API 1.6.0. The alpha.9 [updater and UI hotfix](docs/hotfix-alpha-9.md) retains API 1.5.0. Alpha.10 incorporates that hotfix and the media fields; both remain unpublished at this snapshot. The initial 0.1.0 candidate remains separate. User-approved constraints: PHP >=8.3, WordPress >=6.9, namespace `Chapclick`, GPL-2.0-or-later, plugin-first distribution with GitHub Releases and a conditional WordPress.org target.

## Start here

1. [VISION.md](VISION.md) — product scope and non-goals.
2. [ARCHITECTURE.md](ARCHITECTURE.md) — boundaries, lifecycle and data flow.
3. [Public API](docs/contracts/public-api.md) — consumer and extension contract.
4. [Schema](docs/contracts/schema.md), [REST](docs/contracts/rest.md), [Storage](docs/contracts/storage.md), [Frontend](docs/contracts/frontend.md) — cross-layer contracts.
5. [ROADMAP.md](ROADMAP.md) — delivery order and acceptance criteria; [development phases and agent handoff](docs/development-phases.md) — status, evidence, remaining work and next milestone.
6. [AGENTS.md](AGENTS.md), [CONTRIBUTING.md](CONTRIBUTING.md), [SECURITY.md](SECURITY.md) — implementation and maintenance rules.
7. [Development workflow](docs/development.md) — toolchain, tests and local package instructions.
8. [Decision records](docs/adr/README.md), [Release](docs/release.md), [Verification](docs/verification.md) — release gates and sources.

## Proposed identifiers

| Item | Value |
|---|---|
| Repository / plugin slug / text domain | `chapclick-framework` |
| Plugin entry | `chapclick-framework.php` |
| PHP root namespace | `Chapclick\\` |
| Composer package (development metadata) | `chapclick/framework` |
| REST namespace | `chapclick/v1` |
| Hooks | `chapclick/…` |
| Asset handles | `chapclick-…` |
| CSS scope / utility prefix | `[data-chapclick-root]` / `cc` |
| Current candidate | `0.2.0-alpha.10` |

Identifiers are proposed, not reserved. The public documentation is in English to serve an international developer audience. Development is hosted in this repository. See [tagged release workflow](docs/phase-06-1.md) for publication and [release/update plan](docs/release-update-plan.md) for [native GitHub updates](docs/phase-06-2.md). Install the first approved updater-capable release manually; see [Phase 06.3](docs/phase-06-3.md) and [live release acceptance](docs/live-release-acceptance.md) for CI evidence and public release gates. The hosting repository may be transferred without changing the product identifiers.

## Distribution constraint

WordPress.org's current Plugin Developer FAQ excludes framework/library-only plugins. GitHub Releases is the primary viable channel. Obtain written clarification from the Plugin Review team before treating directory distribution as available; do not disguise a library or add artificial functionality to bypass review. See [release policy](docs/release.md).
