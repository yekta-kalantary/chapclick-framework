# Product vision

## Goal

One installed ChapClick plugin provides a consistent, secure admin application runtime for independently developed WordPress plugins and themes. Consumers describe forms, settings and later resource tables through a typed PHP API. WordPress remains the source of identity, permissions and persistence; React renders declarative data rather than executing server-provided code.

## Users

- Consumer developers: register an isolated module and its pages with PHP; no frontend build for built-in components.
- Extension developers: contribute validated, versioned field types and renderer assets through an explicit extension SDK (after the initial release).
- Site administrators: install/update one framework runtime, configure consumer products, receive actionable dependency and validation errors.
- Maintainers: own the public compatibility contract and release security fixes independently of consumers.

## MVP (0.1.0)

- Safe bootstrap, dependency/version guard, module registry and diagnostics.
- One top-level or submenu settings page per definition; explicit capability.
- Schema-driven forms: text, textarea, select, toggle; section and grid; equality-based conditional visibility.
- React/TypeScript/shadcn admin runtime; localized LTR/RTL; scoped CSS.
- Site-local option storage, server validation, authenticated read/write endpoints.
- Two example consumers (plugin and theme), compatibility tests and installable release ZIP.

## Deferred

Meta boxes, Gutenberg integration, custom post types/taxonomies, repeater/flexible content, media, dynamic option endpoints, CRUD/tables, workflow actions, user/term/network storage, public JS extension SDK, optional Composer library distribution, automatic GitHub updates. Do not design a generic ORM, router, template engine or full Laravel clone.

## Non-goals

No mandatory WooCommerce dependency, no frontend styling of consumer themes, no remote code execution, no hosted dependency or telemetry by default, no automatic silent installation, no guarantee of isolation from malicious PHP plugins (same WordPress process), no guarantee of repository approval.

## Success criteria

A clean WordPress 6.9 / PHP 8.3 installation can install the built ZIP without npm/Composer. Two independent consumers use the same runtime without page, asset or data collisions. A permitted admin can load, validate, save and reload settings. An unauthorized user cannot read or change them. Missing/incompatible framework produces a safe diagnostic without fatal errors. All release gates pass.
