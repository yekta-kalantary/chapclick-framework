# Phase 07.3.1 — Advanced scalar fields

Product 0.2.0-alpha.7 candidate, PHP API 1.4.0; schema/REST v1, site-local option identity and existing settingsVersion semantics unchanged. No new dependencies. [ADR 0014](adr/0014-advanced-scalar-fields.md), [schema](contracts/schema.md), [public API](contracts/public-api.md). Alpha.5 → alpha.6 live prerelease acceptance passed; stable-only gates are tracked separately.

| Builder | Wire type | Defaults and validation |
|---|---|---|
| Number | JSON number or null | Null omitted default; min/max optional inclusive, positive optional step; six decimal places, absolute limit 1e9, step origin min or zero; no string coercion |
| Email | string | Empty omitted default; required nonempty; strict ASCII dot-atom + dotted DNS domain, 254 total/64 local byte limit; maxLength applies |
| Url | string | Empty omitted default; required nonempty; http/https only, ASCII DNS-style hostname (including localhost/IPv4-shaped names), optional port 1–65535, safe path/query/fragment with well-formed percent escapes; no credentials, IPv6 literals or Unicode IRI in this increment |
| Radio | string or null | Select option rules; optional omitted null; required must select |
| Checkbox | boolean | Omitted false; required means true on visible save; explicit required default false rejected; hidden false is preserved |

Numbers are not money/decimal arithmetic primitives. Fractional values use bounded binary float representation of a decimal; step and range are checked using scaled integers (1e6), invalid input rejected, integral values canonicalize to PHP int. Do not silently coerce numeric strings or sanitize invalid addresses into another value. No whitespace/control characters, raw HTML, address lookup, DNS check or HTTP request is performed. Consumers escape according to output context; URL syntax is not an SSRF-safe remote request policy. Punycode domains and percent-encoded paths can be supplied explicitly. New numeric equality compares canonical values; existing string/bool/null conditions retain strict comparison. Required fields with omitted default may begin blank/false/null; visible save requires valid values.

## Consumer API

Use Chapclick\\Fields\\Number, Email, Url, Radio and Checkbox inside a registration callback guarded by supportsApi('1.4.0', '2.0.0'). Number::make('amount')->min(-2)->max(10)->step(0.25)->default(0); Email and Url expose TextField methods; Radio exposes Select methods; Checkbox exposes required/default. SettingsSnapshot::getNumber and getNullableNumber return exact canonical numeric values; no string coercion. Earlier getString/getBoolean/getNullableString behavior unchanged. Upgrade or back up before adopting new types; rollback of plugin files does not undo a consumer data migration. Older versions do not support new types. Explicit migration required when changing existing field types, and old runtimes must not register the new consumer definition.

## Acceptance

Shared advanced-fields-v1.json exercises compiled schema, valid/invalid values, strict equality, step, limits, address grammar, null/false/zero. PHPUnit and Vitest consume it; real disposable WordPress integration exercises REST no-write/no-op, typed Options API, reader, hidden values, migration dry-run/commit and both multisite sites. Browser matrix tests real input controls, error and save/reload. Keep prior compatibility, audit, reproducibility, native-upgrade and all CI gates. Record actual final-head results before merge. Alpha.7 is not released yet.

Numeric UI retains the native browser edit buffer for incomplete negative or decimal input; invalid/nonfinite draft state is never serialized as null. Localized field errors use the distinct invalidValue bootstrap message. Scaled integer arithmetic is represented exactly in binary64 in PHP (no 32-bit native integer overflow); supported CI runners are 64-bit, so 32-bit execution itself is not claimed tested.
