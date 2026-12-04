# UI schema contract (draft 2 — Phase 03 candidate)

Version: `1`; root contains module/page identity, settingsVersion, title and ordered nodes. Schema is a projection for rendering; server recompiles trusted definitions and never accepts schema or validation rules from the client. JSON-compatible scalars, arrays and objects only; no PHP closures, HTML, expressions or executable JS. Use JSON Schema Draft 2020-12 as a design notation if machine-readable validation is later added; this document specifies the initial subset, not a claim of full JSON Schema support.

```json
{
  "schemaVersion": 1,
  "settingsVersion": 1,
  "module": "demo-plugin",
  "page": "settings",
  "title": "Demo settings",
  "nodes": [
    {"type":"section","label":"General","children":[
      {"type":"text","name":"site_name","label":"Site name","required":true,"maxLength":120},
      {"type":"toggle","name":"enabled","label":"Enabled","default":true},
      {"type":"select","name":"mode","label":"Mode","default":"basic","options":[{"value":"basic","label":"Basic"},{"value":"advanced","label":"Advanced"}],"visibleWhen":{"field":"enabled","equals":true}}
    ]}
  ]
}
```

## Node rules

| Type | Value / properties |
|---|---|
| `text`, `textarea` | string; required means nonempty after trimming; maxLength positive integer, default `""` when omitted |
| `toggle` | boolean only; default `false` |
| `select` | string enum; distinct option values; required default must be in enum; optional omitted default is null |
| `section` | label, children; no data value |
| `grid` | columns 1–3, children; no data value |

Every field has `type`, `name`, `label`; optional `description`, `required`, `default`, `visibleWhen` where supported. Labels/description are plain text. Toggle does not accept required; a false boolean is a valid value. All explicit defaults validated at registration; missing required text/select may have empty/null initial value but saving while visible must fail until filled. No implicit coercion of strings to bool or number. Text normalizes via field-appropriate WordPress sanitization (textarea preserves line breaks); reject invalid types before normalization. Unicode length measured consistently on server and client (code points), not bytes or UTF-16 units. Define and test exact normalization and length behavior for PHP extensions in Phase 3.

Conditions: equality against one field using strict type comparison; field must exist and be a different field; reject dependency cycles. Effective visibility includes ancestors (ancestor layout conditions not supported in MVP). Hidden fields retain stored value and must not be modified by the client: server ignores submitted values for hidden fields and preserves prior value/default, skips required validation while hidden. Validate active values against the resulting document, in topological dependency order so hidden controllers retain canonical values. Unknown names always rejected. Missing visible keys are errors on full replacement. Hidden values may be returned to authorized editors; sensitive/password fields are not supported in MVP.

Proposed defensive limits: max 200 fields, nesting depth 8, max 500 select options, max 256 KiB serialized request; registration rejects definitions above limits, controller rejects oversized requests. Confirm limits in integration tests.

Unsupported field type, version or duplicate name fails registration; frontend unknown type displays a safe error and disables save. Renderers must not use `dangerouslySetInnerHTML` for schema or values. New optional properties are additive; breaking changes require a new schema major and migration plan. Fixtures must be shared between PHP compiler tests and TypeScript decoder tests.

## Implemented compiler and preview limits

The PHP compiler and TS decoder share tests/Fixtures/schema-v1.json. Raw PHP node definitions accept builder objects and arrays; browser projection is canonical scalar JSON with explicit defaults, required flags and maxLength. Required text/select with an omitted default starts blank/null; explicit invalid defaults are rejected. Settings version must be a positive JavaScript-safe integer (up to 9007199254740991). Text maxLength defaults to 4096 and ranges 1–4096 code points; PHP PCRE Unicode length and JS Array.from agree for valid UTF-8. Required blank uses PHP trim's ASCII whitespace set (space, tab, LF, CR, NUL, VT). Labels and option labels are at most 1024 UTF-8 bytes, descriptions 4096 bytes, option values 256 bytes and nonblank. Max 400 total nodes, 200 fields, 8 levels, 500 options, 256 KiB serialized node list; cycles (including cyclic layout builder objects) are rejected. Unknown properties are rejected in this pre-release compiler; additive properties need coordinated decoder support before being emitted.

Phase 04 replaces the preview with a real REST-backed form. The browser projects hidden controllers from the last canonical document and sends only visible values. Server resolves dependencies independently, preserves stored/default hidden values, validates types and normalizes text through WordPress sanitizers before required/length and conditions. If normalization makes an omitted field visible, return 422 rather than guess a value. Browser validation remains advisory. Unknown fields always rejected. No sensitive field types, HTML injection or executable expressions.

## Phase 07.3.1 additive scalar types

See [Phase 07.3.1](../phase-07-3-1.md) and [ADR 0014](../adr/0014-advanced-scalar-fields.md). Schema v1 adds number (JSON number/null, canonical min/max/step nullable), email/url (strict string grammar + maxLength), radio (select enum) and checkbox (boolean, required means true). Numeric conditions use canonical numbers; no string coercion. New types require API 1.4.0, older unknown-type decoders fail closed. Shared advanced-fields-v1.json supplements the original fixture; required omitted defaults remain valid initial values. Address fields reject malformed values without transforming them.

Phase 07.3.2 adds multiselect, color, date, time and slider to schema v1. List equality controllers are rejected; list fields can depend on scalar controllers. Canonical types and constraints in [ADR 0015](../adr/0015-extended-values.md).

Phase 07.3.3 adds image, file, gallery, exact mimeTypes, gallery minItems/maxItems. Null/empty defaults only; no media controllers. See [ADR 0016](../adr/0016-media-references.md).
