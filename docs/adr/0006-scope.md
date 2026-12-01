# ADR 0006 — Vertical slice before expansion
Date: 2026-12-01. Status: proposed.

Decision: ship 0.1.0 only after a real settings page flows from consumer PHP through schema, React, REST and options, with two consumers and compatibility/security checks. Defer meta fields, tables, CRUD, migrations engine, public JS SDK and optional Composer library distribution. Do not implement empty layers or a generic DI container just to match a directory tree.

Alternative: build every subsystem before integration (higher rework risk), prototype UI only (does not prove persistence/security).

Consequences: smaller initial scope, faster discovery of hard boundaries, later features need separate contracts. Acceptance is an installable tested plugin, not a collection of skeleton classes.
