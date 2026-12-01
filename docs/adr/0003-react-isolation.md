# ADR 0003 — Private React runtime and scoped Tailwind
Date: 2026-12-01. Status: proposed, Phase 02 spike required.

Context: WordPress and other plugins can load different React versions and global styles. ChapClick pages are standalone admin roots, not Gutenberg extensions.

Decision: one private bundled React/DOM runtime, Vite manifest, locally maintained shadcn source, Tailwind v4 prefix plus root-scoped custom styles and no global Preflight. Local portal target. No public JSX/hook extension ABI until proven safe.

Alternative: externalize React to WP handles/@wordpress/element (smaller bundle, compatibility with WP components, tighter dependency on WP React version). Shadow DOM (strong CSS isolation, more portal/media/integration complexity).

Consequences: possible duplicate React bytes; no crossing runtime boundaries. Check actual bundle size, module loading on WP 6.9 admin, unrelated pages, RTL, focus/portals and WP React coexistence. Reconsider if Gutenberg becomes a first-class requirement.
