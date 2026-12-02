# Phase 06 — Release engineering (candidate)

## Scope
Prepare 0.1.0, using 0.1.0-rc.1 until maintainers approve the final candidate. PHP API 1.1.0, schema v1, REST v1 and settings version/identity unchanged. Product header and npm root metadata synchronized; no dependency resolution changes. Composer is build tooling, not a second supported embedded runtime. No Packagist publication or directory submission.

## Build and artifact contract
- scripts/package.sh stages only the PHP source, runtime autoload, manifest-validated assets, required notices and installation/release notes. Production Composer install uses locked metadata and no plugins/scripts; root version set explicitly. Current runtime PHP dependency set is empty; changes require deliberate packaging/notice review.
- scripts/package_archive.py uses sorted file entries, fixed regular-file permissions, source commit timestamp (SOURCE_DATE_EPOCH), no symlinks, no path traversal, no duplicate members and a strict install allowlist. Reject wrong plugin header, unknown or missing assets, missing license files, unexpected PHP packages, oversized archive and internal per-file SHA-256 mismatch. Python is build-only.
- scripts/release-candidate.sh compares the tested install ZIP with an independent clean worktree build of the exact checked-out commit and same runner tools. The comparison is byte-for-byte; if different, fail and print per-file hashes. This proves same-environment reproduction only, not cross-platform/toolchain reproducibility.
- Candidate bundle has versioned install ZIP, git archive of exact corresponding source, SHA256SUMS, BUILD-INFO.json, BUILD-TOOLS.txt, npm dependency inventory and notices, npm runtime and full audit JSON, locked Composer audit JSON and draft release notes. The npm inventory covers runtime and selected code-emitting build dependencies, not all transitive build inputs; all build dependencies are preserved in locks. Composer-generated autoloader includes its MIT license. Keep source and notices with distribution as required by GPL. SHA-256 is integrity, not a signature.
- Existing Foundation/WordPress workflow runs packaging tests, checks reproduction and prepares the artifact; installation/browser gates use the same original ZIP (compared byte-identical). The candidate artifact uploads only if the job succeeds. Compatibility matrix jobs are separate mandatory review gates; a candidate artifact is not a release approval. A pull request checkout can be a synthetic merge commit: BUILD-INFO records the actual built commit, not an inferred branch SHA. For final publication build from a clean approved main/tag and rerun checks.

## Update collision
Use WordPress's documented Update URI: false for manual external packages until the permanent channel is selected. This disables normal WordPress.org slug-based updates (absent third-party update handling); no updater is implemented. Do not copy this header into a potential directory build. Reference: https://make.wordpress.org/core/2021/06/29/introducing-update-uri-plugin-header-in-wordpress-5-8/ .

## Owner-controlled release gates
1. Final Phase 05 and 06 PRs reviewed/merged in order into main. Verify actual main tree, not merely PR merged statuses.
2. Review exact stable version/header, dependencies/licenses (including build-output provenance and Composer autoloader), full dev and runtime audit output, private vulnerability reporting/contact, threat model and accessibility findings. Resolve any unacceptable findings; absence of high/critical advisories is not proof of no vulnerabilities.
3. Decide permanent GitHub repository and update channel; approve manual distribution. WordPress.org framework-only policy remains an external blocker. Do not create a tag or public release until approval.
4. Bump rc.1 to 0.1.0 in PHP/npm root metadata together, commit and rerun every workflow on final code. The byte-identical build gate, all browser/compatibility jobs, artifact manifest/hash verification and actual ZIP install must pass. Record exact checked-out source commit/toolchain/results.
5. Owner publishes the exact reviewed install ZIP, source archive, checksums, notices, build provenance and release notes from a successful final main/tag run. No automatic publication workflow with contents:write; no release was created by this phase.

## Not included
Public PHP settings reader, migrations, public renderer/custom storage SDK, expanded PHP 8.5/MariaDB coverage, full accessibility/security audit, signing infrastructure and WordPress.org approval. Keep the candidate unreleased until required maintainer review. No claims of broad platform support or successful checks without CI evidence.
