# Phase 07.3.2 — Extended Fields Engine

Product alpha.8 candidate / PHP API 1.5.0. REST/schema version 1 and site-local option identity unchanged. [ADR 0015](adr/0015-extended-values.md) specifies list, canonicalization, bounds and compatibility.

| Builder | Wire value | Constraints |
|---|---|---|
| MultiSelect | list<string> | options, minItems, maxItems, required, [] default, canonical schema order |
| ColorPicker | string | uppercase #RRGGBB or empty; optional palette of 32 unique suggestions |
| DatePicker | string | Gregorian YYYY-MM-DD or empty; inclusive min/max |
| TimePicker | string | HH:mm or empty; inclusive min/max, no timezone or seconds |
| Slider | number | bounded Number constraints; nonnull, aligned endpoints |

Number precision/range unchanged from ADR 0014. List size <=500 and individual option <=256 UTF-8 bytes; total schema/document/request limits unchanged. No object/list nesting, type coercion, arbitrary code or remote fetching. Required omitted defaults may be empty initially except Slider always has a valid numeric default. Array controller equality rejected at registration, scalar controller conditions supported. Hidden values preserve canonical baseline. Lists in snapshots are returned by value (PHP copy-on-write); getStringList rejects non-list values. PUT accepts valid unordered selections and lowercase HEX, returns canonical order/uppercase; GET decoder and stored/migrated values must be canonical. Browser draft validation expects canonical UI values. Explicit consumer type-change migration required; backup before adoption. Do not downgrade runtime and leave incompatible consumer schema/data active.

## Usage

Negotiate supportsApi('1.5.0', '2.0.0') before registering the new builders. See [quickstart](developer/quickstart.md) for examples. Calendar, time and range controls use native browser controls; selection uses keyboard-accessible checkbox group; color has picker, hex text and optional palette. Native picker UI may differ by browser and OS.

## Acceptance

49 shared fixture value cases and 13 invalid schemas; PHP compiler/validator and TS canonical decoder, list snapshot copy and shape tests. Disposable real WordPress REST, OptionStore, canonical no-op, hidden list, explicit migration, single/cache and both network sites; browser tests selection count, palette, date/time, keyboard slider and persistence. Preserve prior native upgrade/rollback, packaging/audit and all final-head CI. Record actual runs and merge only after required gates. No release without separately approved exact-main publication.
