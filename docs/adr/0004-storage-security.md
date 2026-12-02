# ADR 0004 — Native storage and server authority
Date: 2026-12-01. Status: implemented candidate in Phase 04, pending review.

Decision: one non-autoloaded site option per page, derived key, versioned document, strict server validation and capability checks. Explicit no-op semantics, no deletion on deactivation/uninstall by framework. Last-writer-wins documented; no false atomic concurrency promise.

Alternatives: custom table (more control, migration/operational cost), option per field (partial write risk and increased operations), Settings API form submission (less appropriate for chosen React transport).

Consequences: simple native persistence and bounded MVP; no transactional multi-resource operations, no secret storage, no network UI. Test no-op, malformed stored document, missing defaults, hidden fields, unauthorized and simultaneous consumer pages. Real migration support is future work.

Implementation details and remaining verification gates: [Phase 04](../phase-04.md). Missing known fields may use defaults; unknown persisted fields fail with migration-required. WordPress text normalization is server-authoritative; no automatic write replay or migration. The existing Options API does not provide transactional compare-and-swap.
