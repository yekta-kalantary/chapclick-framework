# Phase 03 — Schema & Forms Engine (candidate)

Stacked on the Phase 02 UI branch; no merge or release. The registry compiles built-in PHP field/layout definitions before publishing immutable pages. Public API grows additively to 1.1.0; consumers requiring schema builders must negotiate >=1.1.0 <2.0.0. No new runtime PHP or npm dependencies. Browser uses a typed decoder and local form state with accessible native input/textarea/select/switch controls styled inside the existing shadcn-derived design system. Native controls are locally authored, not claims of copied upstream shadcn primitives. Only Button/Card/Dialog are adapted upstream shadcn components.

## Acceptance checks

Shared PHP/TS fixture, invalid schema and cycle rejection, immutable registration, UTF-8 length, hidden value preview retention, required/length errors, reset and reload discarding unsaved changes; continue all Phase 02 isolation, RTL, coexistence, and ZIP tests. The demo plugin uses the builders; the add-on and theme remain backward-compatible empty-page consumers. All results must be recorded before merge.

## Deliberate scope

No Form builder wrapper is required; Page::schema plus nested Section/Grid define a single page form. No REST, nonce, storage, server request sanitization, external fields, repeater, table, or save action. Phase 04 owns actual write semantics; never treat this preview as a production form persistence system. Schema bounds and API details in docs/contracts/schema.md and public-api.md. Native select and toggle are intentional for accessibility and no new dependency; a later UI component ADR can expand them.
