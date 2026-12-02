# Development roadmap

Milestones are ordered by dependency and acceptance gates, not calendar estimates. Phases 01–05 are on main. Phase 06 targets main for release-candidate review. Phase 07.1 is an expansion candidate stacked on Phase 06, not part of the 0.1.0 release. Phase 06 prepares a release candidate, not public publication; see [Phase 06](docs/phase-06.md). Phase 00 remains a design baseline; the technical proposals and test results require review before merge. See [development workflow](docs/development.md).

| Phase | Deliverable | Exit gate |
|---|---|---|
| 00 Design | Vision, contracts, architecture, ADRs | Owner reviews naming, release blocker, runtime and MVP |
| 01 Foundation | Plugin skeleton, bootstrap, registry, examples, CI | Installs/activates/deactivates on minimum WP/PHP; dependency/version guard; duplicate and two-consumer tests |
| 02 UI spike | React/shadcn, Vite manifest, admin root, CSS scope | One demo page renders; no unrelated assets/CSS leak; RTL and React coexistence |
| 03 Schema | Builders, compiler, TS decoder, fields and layouts | Shared fixtures, unknown/duplicate rejection, conditional semantics, accessibility |
| 04 Vertical slice | REST, validation, option store, error handling | Load/edit/save/reload, invalid no-write, unauthorized denial, no-op save, missing/default behavior |
| 05 Hardening & SDK docs | Consumer plugin/theme examples, compatibility matrix, security | Clean install ZIP, multisite checks, two consumers, rollback exercise, review |
| 06 Release 0.1.0 | GitHub release ZIP/checksum, docs, changelog | Signed-off test results, dependency/license audit, release reproducibility checks |
| 07.1 Expansion — reader | Public PHP SettingsRuntime and immutable typed snapshots | No-write, site isolation, canonical validation and REST authorization regression tests |
| 07.2 Expansion — migration | Explicit bounded version transformations, dry run and guarded commit | Source preservation, lock contention, target validation, REST and multisite regressions |
| 07.3+ Expansion | Advanced fields, meta/field groups, repeater, tables/CRUD, renderer SDK | Each capability separately specified/tested; no expansion publication before initial release approval |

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
