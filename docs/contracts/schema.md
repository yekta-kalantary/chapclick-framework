# UI schema contract (draft 1)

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
