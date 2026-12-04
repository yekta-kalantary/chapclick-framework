# REST contract (draft 2 — Phase 04 candidate)

Namespace `chapclick/v1`. Use `rest_url()` to build endpoint URLs; do not hardcode `/wp-json/` (plain permalinks/subdirectory/multisite). Use core `register_rest_route` on `rest_api_init` with explicit permission callbacks. Cookie auth plus `X-WP-Nonce` generated for `wp_rest`; nonce is not authorization. Same-origin request, credentials included; do not expose nonce to public pages.

| Method | Route relative to namespace | Result |
|---|---|---|
| GET | `/modules/{module}/pages/{page}/settings` | Authorized schema and values |
| PUT | `/modules/{module}/pages/{page}/settings` | Validate complete visible field document; return canonical saved values |

No list-all endpoints in MVP. Route params match public ID rules. Resolve only registered module/page; authorize before reading options. A missing page returns 404; permission denied returns 401/403 via WordPress. Menu visibility is not an authorization check. Recheck capability at HTML rendering. Do not allow arbitrary keys, SQL, file paths or callables in request.

### GET response (200)

```json
{"schemaVersion":1,"settingsVersion":1,"schema":{"schemaVersion":1,"settingsVersion":1,"module":"demo-plugin","page":"settings","title":"Demo","nodes":[]},"values":{"site_name":"Example","enabled":true}}
```

Illustrative abbreviated schema; real nodes match values. `Cache-Control: no-store` for sensitive/admin responses; do not cache authenticated settings at shared proxy/CDN.

### PUT request

```json
{"schemaVersion":1,"settingsVersion":1,"values":{"site_name":"Example","enabled":false}}
```

Require JSON object, strict versions, `values` object, content type application/json (allow charset). Reject unknown top-level and field keys. No schema in write request. Resolve stored data and evaluate hidden fields per schema contract. Validate all visible fields before writing. Success 200 returns `{schemaVersion,settingsVersion,values}`. Browser replaces form values with canonical response after save. No automatic retry of writes. A stale schema version (not a concurrent-edit token) returns 409 and prompts reload. Last-writer-wins for same schema.

### Error contract

Use `WP_Error` serialization with stable machine codes and localized messages. WordPress auth errors retain core codes/shape. Example:

```json
{"code":"chapclick_validation_failed","message":"Review the fields.","data":{"status":422,"fields":{"site_name":[{"code":"required","message":"Site name is required."}]}}}
```

| HTTP | ChapClick code / behavior |
|---|---|
| 400 | `chapclick_invalid_request` — shape or unknown keys |
| 401/403 | WordPress auth/capability errors |
| 404 | `chapclick_not_found` |
| 409 | `chapclick_schema_mismatch` or `chapclick_migration_required` |
| 413 | `chapclick_payload_too_large` |
| 422 | `chapclick_validation_failed` |
| 500 | `chapclick_storage_failed` — generic public message |

No stack traces, option names, database messages or secret values in responses. On nonce failure, prompt page reload; do not retry an uncertain write. GET retry only transient network failures with bounded backoff. Test guest, wrong capability, invalid nonce, invalid schema, unknown keys, hidden fields, failed storage, no-op save and two consumer IDs.

## Implemented details
See [Phase 04](../phase-04.md). Browser bootstrap includes endpoint and nonce only on capability-protected owned pages. Cookie auth is delegated to WordPress; controller and service both require logged-in user and registered capability. Other core-supported authentication remains subject to the same capability check. Only matched URL parameters determine identity. Core malformed JSON errors can precede the controller (rest_invalid_json); malformed shape errors use chapclick_invalid_request. No-store is applied on successful responses and via rest_post_dispatch to this namespace. Request-size limit is applied before the controller's own decode, not before WordPress's global parsing. GET has no automatic retry in this candidate; manual reload only. This is stricter than the optional bounded-backoff approach.

Phase 07.3.1: schema v1 values add bounded JSON numbers for declared number fields; numeric strings, nonfinite/imprecise values, invalid range/step, malformed addresses, invalid options and required unchecked boxes are rejected on visible writes. Existing route, authorization, nonces, no-store, hidden baseline and no-write semantics unchanged. See [advanced fields](../phase-07-3-1.md).

API 1.5.0 admits JSON arrays of strings only for declared multiselect fields. JSON objects, nesting, unknown options and duplicates rejected; valid unordered selections and lowercase HEX canonicalized on writes. Same capability, nonce, body limit, no-store and hidden baseline rules. See [extended fields](../phase-07-3-2.md).

API 1.6.0 media writes require page capability and changed references additionally require upload_files, current-site attachment read/edit permissions, allowed MIME and accepted status. Clearing requires upload_files; unchanged references are preserved including stale IDs. No metadata or URL returned. Server rejects decimal float tokens for attachment IDs; JS cannot distinguish lexical 1.0 from 1. See [ADR 0016](../adr/0016-media-references.md).
