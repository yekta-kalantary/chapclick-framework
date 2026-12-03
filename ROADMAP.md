# Development roadmap

Milestones are ordered by dependency and acceptance gates, not calendar estimates. As of the roadmap revision, main contains product 0.2.0-alpha.5; Phase 06.3 live acceptance tooling proposes 0.2.0-alpha.6. Phase 06 candidate packaging exists; permanent tagged releases and GitHub updates are mandatory additional release gates. Prior 0.1.0 release planning is historical; select the first stable version explicitly, without downgrading an installed version. Phase 06.1–06.3 take priority before Phase 07.3. Native hardening merged in PR #12; public release acceptance remains open and is automated by the [live acceptance plan](docs/live-release-acceptance.md). See [release and update plan](docs/release-update-plan.md).

| Phase | Deliverable | Exit gate |
|---|---|---|
| 00 Design | Vision, contracts, architecture, ADRs | Owner reviews naming, release blocker, runtime and MVP |
| 01 Foundation | Plugin skeleton, bootstrap, registry, examples, CI | Installs/activates/deactivates on minimum WP/PHP; dependency/version guard; duplicate and two-consumer tests |
| 02 UI spike | React/shadcn, Vite manifest, admin root, CSS scope | One demo page renders; no unrelated assets/CSS leak; RTL and React coexistence |
| 03 Schema | Builders, compiler, TS decoder, fields and layouts | Shared fixtures, unknown/duplicate rejection, conditional semantics, accessibility |
| 04 Vertical slice | REST, validation, option store, error handling | Load/edit/save/reload, invalid no-write, unauthorized denial, no-op save, missing/default behavior |
| 05 Hardening & SDK docs | Consumer plugin/theme examples, compatibility matrix, security | Clean install ZIP, multisite checks, two consumers, rollback exercise, review |
| 06.0 Release engineering | Reproducible candidate ZIP/checksum, docs, changelog | Signed-off tests, dependency/license audit and reproducibility |
| 06.1 GitHub release automation | Approved version/tag, permanent GitHub Release, install ZIP and corresponding source | Exact main commit, all CI gates, verified assets, release notes; no release per arbitrary push |
| 06.2 GitHub update engine | Native WordPress updates from GitHub Releases | Stable-only default, compatible newer version, exact verified asset, safe network/cache behavior, repository relocation strategy |
| 06.3 Release/update hardening | End-to-end upgrade and failure/rollback scenarios | Real tagged-package upgrade, denied/corrupt/incompatible/no-update cases, multisite, preservation of settings, maintainer signoff |
| 07.1 Expansion — reader | Public PHP SettingsRuntime and immutable typed snapshots | No-write, site isolation, canonical validation and REST authorization regression tests |
| 07.2 Expansion — migration | Explicit bounded version transformations, dry run and guarded commit | Source preservation, lock contention, target validation, REST and multisite regressions |
| 07.3.1 Advanced fields | Number, Email, URL, Radio, Checkbox | Shared PHP/TS validation, storage and reader/migration regressions |
| 07.3.2 Extended fields | Multi Select, Color, Date, Time, Slider | Typed value contract, schema, persistence and compatibility |
| 07.3.3 Media | Image, File, Gallery, WordPress media integration | Capability, attachment validation and asset lifecycle tests |
| 07.4+ Expansion | Layouts, repeater, meta/field groups, tables/CRUD, renderer SDK | Each separately specified/tested; password/secrets require a separate security contract |

## Agent handoff and detailed phase backlog

Read [Development phases and handoff](docs/development-phases.md) before selecting work. The roadmap defines dependency order and exit gates; the handoff records evidence, exact next tasks and outstanding decisions. Update both documents when an acceptance gate or priority changes. Verify GitHub live; a historical CI result is not proof of a later commit or public release.

## Phase 01 backlog (execution order)

| ID | Task | Acceptance |
|---|---|---|
| F01 | Initialize Git repository, docs, license and tooling config | PHP lockfile checked in; JS lockfile deferred to Phase 02 (frontend spike); no secrets; identifiers reviewed |
| F02 | Plugin entry and compatibility guard | Unsupported PHP/WP and missing autoload produce safe diagnostic; no fatal errors |
| F03 | Composition root and runtime status | Boot once; service construction tested; no unnecessary work on public requests |
| F04 | Module/page registry | IDs validated; atomic registration; frozen registry; no duplicate overwrite |
| F05 | Hook lifecycle and error-boundary spike | plugin/theme register before freeze; late call rejected; document actual callback failure boundary |
| F06 | Consumer compatibility helper/examples | Missing, active, incompatible cases; no fatal; dependency notice for administrators |
| F07 | Admin page + asset discovery skeleton | menu and render capability checked; owned-screen tracking |
| F08 | PHPUnit, WPCS, PHPStan, integration harness, CI | Commands pinned; minimum environment smoke test; lint and test failures block merge |
| F09 | Packaging smoke test | Clean ZIP installs without development tooling; manifest and vendor check (frontend placeholder only until Phase 02) |

## Release acceptance scenarios

- Install production ZIP on clean WP 6.9 + PHP 8.3; no Node/Composer on host.
- Activate demo plugin and theme; register distinct settings pages; use same runtime. Add a second plugin and deliberately duplicate a module ID.
- Disable/remove framework or install incompatible API: consumer-dependent functionality safely disables, actionable notices, no fatal.
- Unauthorized users cannot load schema/data or save; nonce failures rejected; malformed payload and unknown field never persist.
- Valid save round-trips; defaults, hidden fields, no-op and failed storage behavior covered.
- Test clean and existing installs, plain/pretty permalinks, subdirectory, site-local multisite and network-active combinations; document excluded network admin UI.
- Verify no global CSS/JS interference, dialogs and RTL, keyboard and accessibility. Run on supported modern browser matrix selected at Phase 02.
- Upgrade from prior candidate and rollback (no incompatible migrations in MVP); preserve consumer data.
- Verify licenses, release ZIP, documented source/build, checksum and installation instructions. WordPress.org submission only if policy clarified.

## Merge and release policy

Merge approved PRs in dependency order only after technical review, required checks on the final head/current base, and conflict/branch protection checks. Verify the resulting main tree; never infer that a stacked merge reached main. A merge is not a public release. Create a version tag and permanent downloadable install artifact for each approved release version, not for every commit. See phases 06.1–06.3 before resuming 07.3.
