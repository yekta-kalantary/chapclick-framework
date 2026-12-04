# ChapClick WordPress Development Framework

This is an installation candidate, not an announcement of a public release. The exact product version and source commit are in BUILD-INFO.json. Requires PHP 8.3+ and WordPress 6.9+. License: GPL-2.0-or-later.

## Installation and verification

1. Obtain the install ZIP, matching SHA256SUMS, source archive, and release notes from the maintainer-reviewed release or candidate artifact. Verify the SHA-256 against a trusted copy of SHA256SUMS (for example, run sha256sum --check SHA256SUMS if all listed files are present). A checksum detects accidental changes but does not independently authenticate the publisher.
2. Back up files and database. In a disposable or staging WordPress site, open Plugins > Add New > Upload Plugin and upload the versioned install ZIP. Activate the plugin. The ZIP contains production autoload and compiled UI; Node.js and Composer are not required on the WordPress host.
3. Install or activate a compatible consumer plugin or theme. ChapClick is a shared framework, not a standalone settings application. Consumers register pages via the chapclick/register hook; no separate global admin application is promised. Consult the corresponding source archive's docs/developer/quickstart.md.
4. Verify registration, authorization, load/edit/save/reload, and another consumer's independent settings. Check your environment before production use.

## Updates and rollback

For 0.2.0-alpha.4 and later, a first-party GitHub updater candidate is included. Manually install the first updater-capable ZIP. Through alpha.8, stable channel by default; preview opt-in via `define('CHAPCLICK_UPDATE_PRERELEASE', true);` in wp-config.php. Starting with alpha.9, an installed prerelease follows the preview channel by default, while stable installations remain stable-only. Explicit true/false overrides the default. Older installed versions still need the opt-in or a manual verified upgrade to alpha.9. Native update discovery requires the active canonical plugin and ZipArchive. Earlier packages use Update URI: false and manual replacement only. Full update hardening remains pending. Use the same backup and staging process before replacing files. Incompatibility requires review or a matching consumer migration, not deleting options. Deactivation and replacement do not intentionally delete consumer settings. See docs/developer/upgrade-rollback.md in the matching source archive.

## Source and notices

The separate source archive corresponds to BUILD-INFO.json's exact commit and includes the build scripts, lockfiles, PHP and TypeScript source. Retain LICENSE, third-party notices, the Composer autoloader license, and the corresponding source when redistributing as required by the license. The dependency inventory documents npm runtime and selected build-output packages; it is not a full SBOM. The source archive includes the full build dependency locks.

## Scope

Versioned built-in PHP settings schema, React admin UI, REST and site-local Options API, registered capabilities, and explicit conditional semantics. The 0.2.0-alpha.1 expansion adds the public PHP read-only settings API (1.2.0); check the actual version in BUILD-INFO. No secret fields, network settings UI, automatic migrations, public settings write API or custom renderer/adapter ABI. Concurrent separate sessions use last-writer-wins, not atomic CAS. See the matching source docs for tested matrix and open gates.
