# Phase 07.2 — Settings Migration Engine (candidate)

Product 0.2.0-alpha.2; additive PHP API 1.3.0. Stacked on Phase 07.1, separate from 0.1.0 release. REST/schema v1 and option identity/shape unchanged. No new package dependencies. See [migration contract](contracts/migrations.md).

Scope: immutable one-step definitions, atomic registration, bounded contiguous chain, explicit administrator-authorized dry run/commit, exact target validation, scalar shape validation, no downgrade, no automatic execution, per-page named database lock shared with normal writes, fresh document comparison and readback. No secrets, external callback sandbox, automatic recovery, migration UI/CLI command, network-wide batch or persistent history.

Acceptance: unit tests cover invalid registry, two-step migration, absent/current/future versions, authorization, dry run, bad output/callback failure/conflict and guards. Disposable WordPress fixture tests actual Options API, two independent DB sessions contending for the same lock, denied update, REST version guard and normal write contention, Reader and Redis; multisite checks isolated site migrations and switched context denial. Prior packaging, rollback, E2E and compatibility gates remain. Record actual results before approval.

Operational restrictions: MySQL-compatible single primary named locks required for writes in this alpha; previous version workers and arbitrary external writers do not cooperate. Backup and quiesce requests, inspect uncertain results, no automatic rollback. A failed dry run performs no framework writes, but installed callbacks must be pure. Validation of historic schemas is consumer-owned; final schema strictly enforced. No production compatibility claim before final CI and review.
