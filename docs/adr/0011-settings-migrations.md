# ADR 0011 — Explicit bounded settings migrations

Date: 2026-12-02. Status: implemented expansion candidate; review pending.

Decision: register immutable sequential steps on the page, run only via explicit MigrationRuntime (API 1.3.0) with site scope and page capability. Validate source/intermediate shape and target schema, then compare and replace a single document. Default dry run; no auto-migration or downgrade. Normal and migration writes share connection-scoped named database lock. Reject unavailable lock, reentrancy and stale source. Continue WordPress Options API rather than raw data SQL. Do not silently revert after uncertain commit.

Alternatives: init-triggered migrations (unexpected writes), add_option lock (core upsert is not a dependable mutex), transient expiry (stale owner race), full transaction/CAS (outside Options API and broader adapter scope). Named lock requires compatible single-primary DB and cooperating writers; maintenance window and verified backup mandatory. Existing REST/API semantics remain except lock contention may fail saves. No historical schemas or callback sandbox; consumer owns semantic transforms. See contracts/migrations.md.
