# ADR 0009 — Manual distribution, reproducible candidate pipeline

Date: 2026-12-02. Status: implemented candidate; owner review required.

Context: plugin-first distribution needs an auditable ZIP and exact corresponding source. Permanent repository and directory eligibility are unresolved. Default archive timestamps and filesystem ordering create nondeterminism.

Decision: use normalized sorted ZIP entries, source commit timestamp and explicit root Composer version; verify a strict package allowlist, assets, license notices, installed package set and internal SHA-256 manifest. Compare independent same-runner clean builds; preserve source and audit reports. Use Update URI: false in external manual packages, without an updater. Keep workflow permissions read-only and publishing owner-controlled. RC product version distinct from final 0.1.0.

Alternatives: auto-publish on merge/tag (rejected before signoff), external build service/container (deferred; requires pinned image and reproducibility scope), embedded Composer runtime (not the current architecture).

Consequences: Python and Git required at build time only; exact Composer/npm locks still apply. New runtime package types or asset extensions require explicit review. Same-toolchain equality is not cross-platform proof; SHA-256 is not a signature. Before final release approve security reporting and license review, publish matching source and artifacts, and rerun final-version checks.
