# Architecture

Status: proposed implementation baseline. User-approved product constraints are fixed; remaining decisions are reviewable ADRs.

## Context and dependency direction

```mermaid
flowchart TD
  A[Consumer plugin A] --> P[Chapclick Public API]
  B[Consumer plugin B / theme] --> P
  P --> R[Module and page registry]
  R --> S[Schema and validation]
  R --> H[WordPress admin integration]
  H --> U[React runtime]
  U --> E[WordPress REST endpoints]
  E --> V[Authorization and settings service]
  V --> S
  V --> O[Option storage adapter]
  O --> W[WordPress options API]
```

Single shared runtime; isolated module identity, capability, storage keys and registrations. Logical isolation, not a PHP sandbox. PHP is authoritative; browser receives only serializable UI data and authorized values. The dependency direction is consumer -> public facade/contracts -> application services -> domain contracts; WordPress integration implements external adapters. Core does not depend on React. Avoid general-purpose DI until multiple real services require it; explicit constructor wiring in a composition root.

## Repository target

```text
chapclick-framework/
  chapclick-framework.php
  src/
    Bootstrap/       # composition root, environment checks, lifecycle
    Contracts/       # explicit public PHP contracts
    Core/            # runtime, consumer registry
    Admin/           # page definitions, menu adapter
    Schema/          # typed definitions, compiler, constraints
    Forms/           # form/layout definitions
    Fields/          # built-in field types
    Settings/        # read/write application service
    Storage/         # option adapter
    Rest/            # controllers, WP_Error mapping
    Assets/          # scoped asset loading
    Support/         # identifiers, errors, translations
  resources/admin/
    components/ui/  # locally maintained shadcn source
    components/fields/
    renderers/
    contracts/
    lib/
    main.tsx
  dist/             # generated build output
  languages/
  tests/{Unit,Integration,E2E}/
  examples/{demo-plugin,demo-theme}/
  docs/{adr,contracts}/
  scripts/
  .github/workflows/
  composer.json
  composer.lock
  package.json
  package-lock.json
  vite.config.ts
  components.json
  README.md
```

PSR-4 maps `Chapclick\\` to `src/`. Only explicitly documented symbols in `Chapclick\\Contracts`, facade and selected builders are public; all other implementations internal. Third-party PHP dependencies kept minimal and prefixed where necessary; the Chapclick public namespace itself is never scoped. No global class/function names except deliberate WordPress integration hooks. Keep one package until independent release needs are demonstrated.

## Lifecycle

1. Main file contains plugin headers and a conservative compatibility guard before autoloading PHP 8.3 code. Check PHP, WordPress and production autoload file. In unsupported environments, register an admin notice where safe; never parse incompatible implementation code. Guard direct access.
2. Bootstrap on `init` priority 5; all active normal plugins and theme functions have loaded by then. Construct services once per request. Do not access user-dependent APIs before WordPress initialization.
3. On `init` priority 10 emit `chapclick/register` once with Runtime. Consumers must attach callbacks before `init`; callbacks check API compatibility. Registry collects module definitions and validates ownership, duplicates and schema. On `init` priority 20 freeze registrations. The framework owns these priorities; do not register asynchronously or after freeze.
4. `admin_menu`: register validated pages with explicit capabilities. Store actual screen hook suffix per page. `admin_enqueue_scripts`: enqueue one runtime only on owned screens; bootstrap root contains public IDs, locale, endpoint URL and REST nonce. No scripts on unrelated admin screens.
5. `rest_api_init`: register stable routes; look up the frozen registry during requests. Permission checks run before reading values or mutating state. Ensure REST registration works on normal, CLI and multisite boot paths; do not condition module registration on `is_admin()`.
6. Deactivation: stop rendering, preserve data. Uninstall: remove only framework-owned transient/cache state by default; consumer options remain unless consumer explicitly runs its own deletion flow. No destructive migration during activation.

Registration is atomic per `registerModule` call; invalid module definitions are rejected without publishing partial state. Standard WordPress action dispatch does not isolate exceptions thrown by arbitrary callbacks. Consumers must catch documented registration exceptions in their callbacks; the framework can record a sanitized diagnostic and continue for rejected modules. Phase 01 tests this boundary. Do not promise isolation from arbitrary third-party PHP failures. See public API for the callback pattern.

## Read and write flow

GET settings -> resolve module/page -> capability -> compile schema -> option read -> apply defaults only to absent keys -> return safe projection. PUT -> authenticate -> capability -> check request shape and schema version -> normalize and validate complete document -> reject unknown keys and invalid values -> write one option -> reread canonical value -> return. No partial field persistence after validation failure. The first release intentionally has last-writer-wins behavior for concurrent administrators; no false optimistic-lock guarantee. See storage contract.

## Operational constraints

- Standard single-site and site-local multisite options; network admin/settings UI out of MVP. Validate network-active framework plus per-site consumers before claiming support.
- Public PHP APIs, REST path major, schema version and persistent data schema versions are separate concerns. Breaking changes require an explicit compatibility plan.
- Assets shipped locally; no CDN runtime. Versioned immutable chunk URLs; build manifest is required and validated. No production hot reload.
- Registry is request-local; no cross-site global cache. Persist only options and necessary framework migration metadata. Do not log request payloads or credentials.
- No automatic destructive changes when consumers disappear. Consumers own domain data and its migrations.

## Risks

| Risk | Mitigation / release gate |
|---|---|
| Central runtime update breaks all consumers | API version ranges, two-consumer tests, release notes, rollback instructions |
| WordPress.org rejects framework | GitHub-first; seek explicit review before directory claims |
| CSS leak / portal escape | Prefixed and root-scoped CSS, local reset and portal host, unrelated-page E2E |
| React version conflicts | One bundled runtime on owned screens; avoid cross-runtime React components; test coexistence |
| Unauthorized settings reads/writes | Capability on menu, render and each REST endpoint; allowlist and server validation |
| Dependency namespace collision | Minimize and scope vendor dependencies; test conflicting versions |
| Concurrent edits | Document last-writer-wins; defer genuine atomic compare-and-swap |
| Consumer disappears / changes schema | Preserve data, explicit migrations, reject incompatible schema submissions |
