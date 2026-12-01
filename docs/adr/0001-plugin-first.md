# ADR 0001 — Plugin-first shared runtime
Date: 2026-12-01. Status: accepted constraint (user-approved architecture).

Context: multiple plugins and themes need a common PHP and UI engine. Independent embedded Composer copies can collide in one PHP process and duplicate assets.

Decision: one installed `chapclick-framework` plugin owns runtime; consumers register modules through public PHP contracts. Composer and npm are build-time tools. PHP >=8.3, WP >=6.9, namespace Chapclick, GPL-2.0-or-later. No compulsory consumer inheritance.

Alternatives: embedded isolated libraries (independent upgrades but duplicate code and namespace isolation), site-global Composer (central control, poor fit for typical ZIP installation).

Consequences: dependency must be installed; central breaking changes have broad impact. Enforce API compatibility guards and independent consumer data. Directory eligibility is not assumed (ADR 0005). Verify two consumers, missing/incompatible framework, clean installation and upgrade.
