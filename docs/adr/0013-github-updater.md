# ADR 0013 — First-party native WordPress updates

Date: 2026-12-02. Status: implemented candidate; final integration gates pending.

Decision: use native Update URI host hook and pre-download filter, exact first-party repository and canonical plugin path, stable default and explicit preview opt-in. Match GitHub API asset digest to generated update.json; bounded HTTPS fetch with explicit redirect hosts, transient cache and fresh verification at download. Validate package before giving core a temporary file. No separate updater service, shell deployment or credentials. Core owns installation and scheduling.

Consequences: initial installation of updater-capable version manual; existing inactive plugin and arbitrary external installs not covered. Require ZipArchive for verified updates. Repository changes need trusted bridge path. Integrity not publisher signature. Stable publication remains disabled pending real native update tests and review. See docs/phase-06-2.md.

## Amendment — alpha.9 candidate

Installed valid alpha/beta/rc versions follow preview releases by default; stable versions remain stable-only. An explicit boolean `CHAPCLICK_UPDATE_PRERELEASE` overrides selection; other configured values fail closed to stable. This changes only default channel discovery, not core automatic-update authorization, release selection, package verification or network trust. An older installed alpha must use the existing opt-in or install the first fixed package manually. Final review and CI remain pending.
