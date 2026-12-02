# ChapClick 0.1.0 — proposed release notes

Status: release candidate; final publication and compatibility claims require approval of exact final commit and artifact checksums. Read BUILD-INFO.json for the actual version. No release date is claimed.

## Added
- Shared WordPress framework plugin with versioned PHP registration contracts and immutable module/page registry.
- Private React and TypeScript admin runtime, shadcn-derived primitives, scoped Tailwind CSS, RTL-aware layouts.
- TextInput, Textarea, Toggle, Select, Section, Grid, defaults and single-equality conditional logic.
- REST v1 and site-local non-autoloaded settings documents, server-side normalization, capability checks, nonce-authenticated admin transport, validation errors and readback.
- Site-bound registry for multisite, cross-site switch guard, duplicate-save guard and bounded stored documents.
- Executable plugin, add-on and theme examples in the source archive, consumer quickstart and rollback runbook.
- Install ZIP with production autoload and compiled assets, exact corresponding source, SHA-256, runtime dependency/license inventory, audit reports and independent same-toolchain reproducibility check.

## Compatibility and security
Minimum PHP 8.3 and WordPress 6.9. Public PHP API 1.1.0, schema v1, REST namespace chapclick/v1. Refer to the exact candidate's successful CI runs before asserting compatibility. WordPress.org distribution is not approved; updates are manual verified ZIP replacement. No secrets/password fields or general migration runner, public settings reader, external renderer SDK, network settings UI, CAS or automatic updater. No general Safari, database or cache backend certification.

## Upgrade notes
Existing alpha.4/alpha.5 candidate settings use the same site-local option identity and persisted shape; no destructive migration is planned. Test with your installed consumers and back up first. See docs/developer/upgrade-rollback.md in source.
