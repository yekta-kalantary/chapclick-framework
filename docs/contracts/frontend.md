# Frontend and asset contract (draft 2 — Phase 02 candidate)

Implemented subset and verification gates: [Phase 02](../phase-02.md). The future form renderer, REST URL/nonce, storage and public renderer SDK are not implemented. Bootstrap v1 carries IDs, title, locale, direction and PHP-localized messages only. PostCSS scopes all emitted selectors in addition to utility prefix; the build verifies the result. `dist/manifest.json` is the production manifest.

## Runtime choice

Vite + React + TypeScript strict + shadcn/ui (Radix-based primitives proposed) + Tailwind CSS v4. React runtime is privately bundled for the initial standalone admin pages; do not alias it to WordPress's React global or attach it to `window`. This deliberate alternative to `@wordpress/element` isolates ChapClick from core React major transitions, at the cost of duplicate bytes on pages where WP React is present. Bundle exactly one React/ReactDOM version for ChapClick; use dedupe and lockfile, check dependency tree. Never pass React elements, hooks or contexts across WP/ChapClick runtimes. Future Gutenberg integration needs a separate compatibility ADR/spike. Exact package versions determined by clean-install and peer-dependency checks, not guessed in design docs.

## Asset integration

- PHP registers `chapclick-admin` entry via WordPress script module API and styles via `wp_enqueue_style`, only on tracked screen hook suffix. Vite build manifest resolves entry, static imports and CSS recursively; use relative base and deploy all chunks. Dynamic imports resolved by browser relative to entry. Avoid editing WordPress global script handles. Test script-module loading in wp-admin on minimum WP; if unsupported or incompatible, use a single classic IIFE entry with `wp_enqueue_script` and explicit dependencies (record ADR update).
- Admin HTML has unique root ID, `data-chapclick-root`, a portal container, and escaped JSON bootstrap (e.g. data attribute encoded with `wp_json_encode` then `esc_attr`). Bootstrap includes endpoint URL, nonce, locale, `dir`, module/page IDs. No sensitive values before authorization. Mount via `createRoot` once; unmount if root removed; no globals or DOM takeover.
- `FieldRenderer` switches on validated discriminated union; unknown node disables save. React Hook Form proposed for form state; use Zod or explicit decoder for response shape after spike; mirror server validation for UX only. Native fetch adapter with nonce; TanStack Query deferred until actual server-state complexity warrants it.
- shadcn source checked into repo, customized as necessary. Do not load remote runtime assets. Keep license notices for copied source and dependencies.

## Isolation and accessibility

Tailwind v4 use theme/utilities imports without global Preflight. Utility prefix `cc:`; convert generated shadcn class strings consistently, including variants and dynamic composition. Scope all authored selectors, theme variables and resets under `[data-chapclick-root]`. Prefix alone does not scope CSS; inspect emitted selectors and CSS custom properties/keyframes for leaks. Portals mount under local root; no global body reset, dark class or global typography. Verify media/dialog primitives do not leave body styles or focus traps on unmount. Dark mode optional; if implemented root-local.

Use semantic labels, accessible errors, keyboard navigation, focus restoration, `aria-live` save status, logical spacing, `dir` and direction provider for RTL. Translate WP PHP labels using consumer text domain and runtime strings via local translation catalog; do not assume English. Test Persian/Arabic RTL, keyboard-only, and contrast. Admin UI on narrow widths must not overflow.

## JS extension policy

Public renderer SDK not part of MVP. Built-in registry is internal. Future independent renderer assets must share one ChapClick-owned React instance (or use a non-React adapter boundary); they must not bundle their own React and then call hooks in ChapClick's renderer tree. Define version negotiation, module loading, asset integrity and failure isolation before exposing a public registration API.
