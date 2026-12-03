# ADR 0014 — Advanced scalar fields

Status: implementation candidate, 2026-12-03.

Context: new field types must extend the authoritative scalar schema without weakening REST, stored-document, typed reader or explicit migration checks.

Decision: API 1.4.0 adds five built-in field builders, scalar numeric values, strict typed number getters, and numeric equality. REST/schema major 1 and option identity/shape remain. Number uses bounded six-place decimal values, checked using scaled integers within JavaScript safe integer range; integral values canonicalize to PHP int. Omitted constraints project as null; absent number default null. Step origin min if present, otherwise zero. Reject nonfinite, imprecise, string/boolean numbers; do not round invalid input. Email/URL use a portable strict ASCII subset, do not silently repair malformed input, and never fetch submitted URLs. Checkbox true required only on visible writes; false remains valid storage baseline. Radio follows Select enum semantics. Preserve hidden values, site ownership, no-write checks and defaults; no new dependencies.

Alternatives: decimal strings (avoid float representation but wrong JSON numeric contract); unconstrained float (cross-language comparison and overflow risks); divergent native email/URL validators (parity risks); generalized renderer SDK (out of scope). Use native accessible inputs and shared fixtures. Older readers/decoders cannot interpret newly introduced types; consumers negotiate 1.4.0 before registering and use explicit migrations/backup on existing pages. No schema or storage major bump for existing fields. Validate on all final-head CI, real REST/OptionStore and browser matrix.
