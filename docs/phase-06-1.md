# Phase 06.1 — Tagged GitHub release automation

Product 0.2.0-alpha.3; public PHP API remains 1.3.0. No runtime dependency, schema, REST or storage changes. Stable release disabled until updater/hardening and owner approval.

## Workflow
1. Merge approved changes to main. Wait for the latest Framework CI and Compatibility matrix push runs for the exact main SHA to succeed. They preserve all previous tests, independent rebuild, ZIP installation, Redis, multisite and browser gates. No PR/synthetic merge artifact can be published.
2. In Actions > Tagged GitHub Release, select main. Supply exact product version and full approved main SHA; leave publish unchecked for read-only validation. The workflow downloads the exact successful Framework CI candidate artifact (not a fresh or different build), verifies all asset names, SHA256SUMS, internal ZIP manifest, header and build provenance. It refuses missing/expired artifacts, failed/incomplete runs or a changed main. If an artifact expired, a new main push with passing CI is needed; do not bypass the gate.
3. Explicitly dispatch again with publish checked. Revalidate the same conditions. The separate publishing job has contents:write; preview and normal CI remain read-only. Reserve a new lightweight vVERSION tag at the approved SHA; create a draft prerelease and attach the complete tested assets. Download the draft assets and compare them against the local verified bundle. Publish only after all checks, without marking the alpha as latest.
4. The resulting GitHub Release supplies a versioned install ZIP, corresponding source tarball, update.json, SHA256SUMS, notices, build provenance, audits and release notes. Do not install GitHub-generated source ZIPs. No tag or release on every push. The repository must permit the scoped GITHUB_TOKEN release operations.

## Failure / recovery
Existing tag or release (including a draft) fails closed; no force move, overwrite or automatic deletion. A failed publishing job may leave an orphan tag or incomplete draft; inspect exact tag/SHA, draft assets and CI before owner-controlled recovery. Never replace a published version. Enabling GitHub immutable releases/tag rules is an owner settings decision; workflow policy alone is not technical immutability. GitHub Actions dispatch requires the workflow on default branch. The current connector cannot necessarily dispatch it; use GitHub Actions UI if needed.

## Update metadata v1
update.json is generated from verified ZIP and exact build provenance, never handwritten. Contains format, slug, tag, version, channel, commit, requiresPhp, requiresWordPress and asset {name,size,sha256}. No arbitrary URLs, no secrets. Tested version claims come from successful CI, not a hardcoded testedWordPress field. This is the prerelease metadata contract for future updater implementation; stable metadata/selection and cryptographic publisher authenticity are Phase 06.2/06.3 decisions. SHA-256 integrity is not a signature. Update URI stays false until updater exists.

## Verification
Unit tests cover bundle generation, unexpected/missing/tampered files, metadata mismatch, version/commit mismatch and main-run/artifact gate failures. Publisher shell-script tests use a simulated GitHub CLI: verified draft success, existing tag/release rejection, corruption and main movement before publication, and non-main denial. They do not prove the real GitHub write permissions or API behavior. Main CI verifies the actual candidate. A real authenticated draft upload/download/publication requires a deliberate release workflow dispatch after merge; do not claim publication until confirmed. Current stable release is not authorized by this milestone.

References: https://cli.github.com/manual/gh_release_create ; https://docs.github.com/en/actions/how-tos/manage-workflow-runs/manually-run-a-workflow ; https://docs.github.com/en/repositories/releasing-projects-on-github/managing-releases-in-a-repository .
