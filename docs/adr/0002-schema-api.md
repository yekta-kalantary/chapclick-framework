# ADR 0002 — PHP-authoritative schema and contracts
Date: 2026-12-01. Status: proposed.

Context: ordinary consumer should define admin forms without building JS; security cannot trust client schema.

Decision: declarative PHP builders compile versioned JSON data; typed React renderer reads it; REST handles authorized persistence against trusted server definitions. Explicit public API and schema versions; no executable expressions. Composition and constructor injection rather than framework subclass or generic DI container.

Alternatives: direct PHP HTML forms (simpler but limits shared React experience), consumer-authored React pages (more flexibility, higher developer burden), server-supplied executable code (unsafe, rejected).

Consequences: constrained schema feature set; both languages require fixtures and validation. Verify unknown/duplicate nodes rejected and browser/server agree on defaults, types and conditional behavior.
