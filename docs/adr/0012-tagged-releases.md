# ADR 0012 — Publish only the tested main candidate

Status: implementation candidate. Date: 2026-12-02.

Decision: explicit main-only workflow_dispatch, exact approved SHA, latest successful main push CI in both workflows, verified candidate artifact. Separate read-only preview and write-scoped publication job. Reserve unique version tag, create draft, upload and download/compare every asset, then publish as prerelease. No per-commit publication or tag replacement. Stable disabled before Phase 06.2/06.3. Generate update.json from install archive; checksums are not signatures.

Alternatives: automatic tag push release (risks untested or unauthorized publication), rebuilding in publisher (may differ from tested ZIP), publishing Actions artifact alone (expires). Keep existing build tooling and use GitHub native releases. Failure leaves draft/tag for explicit recovery, not unsafe automatic deletion. Require actual publication test after merge; GitHub immutable release settings separate. See docs/phase-06-1.md.
