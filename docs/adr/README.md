# Architecture decision records

Status `accepted constraint` indicates user-approved scope; `proposed` indicates a technical choice requiring review or a spike. Do not interpret proposed as implemented.

| ADR | Decision | Status |
|---|---|---|
| [0001](0001-plugin-first.md) | Shared plugin runtime | Accepted constraint |
| [0002](0002-schema-api.md) | PHP-authoritative schema, versioned contracts | Proposed |
| [0003](0003-react-isolation.md) | Private bundled React and scoped CSS | Proposed; spike |
| [0004](0004-storage-security.md) | Site-local options, capability and validation | Proposed |
| [0005](0005-distribution.md) | GitHub-first, conditional directory | Proposed; external blocker |
| [0006](0006-scope.md) | Vertical slice first, no speculative abstractions | Proposed |
| [0007](0007-foundation-contract-correction.md) | Resolve impossible getter/setter signatures | Proposed; Phase 01 PR |

| [0008](0008-site-scope.md) | Bootstrap-site registry and storage scope | Implemented candidate; review pending |

| [0009](0009-release-candidate.md) | Deterministic manual release candidate | Implemented candidate; owner review |

| [0010](0010-trusted-settings-reader.md) | Trusted PHP read-only settings API | Implemented expansion candidate; review pending |

| [0011](0011-settings-migrations.md) | Explicit bounded settings migrations and write locking | Implemented candidate; review pending |

| [0012](0012-tagged-releases.md) | Explicit tagged release of tested main candidate | Implementation candidate |

| [0013](0013-github-updater.md) | First-party verified native updates | Implemented candidate; validation pending |

| [0014](0014-advanced-scalar-fields.md) | Bounded number and strict address/selection fields | Implementation candidate; review pending |

| [0015](0015-extended-values.md) | Flat string-list and extended format contracts | Implementation candidate; review pending |

| [0016](0016-media-references.md) | Site-local media references and native WordPress picker | Implementation candidate; review pending |

New records: context, decision, alternatives, consequences, validation criteria, status/date. Supersede rather than silently rewrite accepted decisions.
