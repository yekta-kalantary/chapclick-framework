# Phase 07.3.3 — Media Fields Engine

Product 0.2.0-alpha.10 candidate / PHP API 1.6.0. [ADR 0016](adr/0016-media-references.md) is the security and lifecycle contract. Existing REST/schema major 1, option identity, settingsVersion and capabilities unchanged. No new dependencies or endpoints.

| Builder | Wire value | Constraint |
|---|---|---|
| Image | integer or null | supported raster image MIME subset |
| File | integer or null | supported exact file MIME subset |
| Gallery | list<int> | <=100 unique ordered image IDs, minItems/maxItems |

IDs 1–2147483647. Null/empty list defaults only; no nonempty registration defaults. Scalar visibility controller supported; media fields cannot be controllers. Strict integer PHP IDs (decimal float JSON tokens rejected even when mathematically integral; JS numbers cannot distinguish lexical 1 from 1.0, server remains authoritative). Store ordered lists without sorting. Existing string lists unchanged. Mixed/nested values, URLs, paths, objects, strings and nonpositive IDs rejected. Native WordPress picker handles thumbnails/upload; form displays IDs, reorder and remove-reference. No custom preview URLs or metadata endpoint. Deleting a reference does not delete media, and deactivation/uninstall do not cascade. Authorized write verifies attachment existence, current site, MIME metadata, read/edit permission and upload_files on changes; unchanged/stale IDs remain readable for recovery. MIME is not content verification; consumers must revalidate at use. Explicit migration target validates media including clears. See ADR for precise limitations.

## Public API

Negotiate supportsApi('1.6.0', '2.0.0'). Image::make('hero')->mimeTypes(['image/png']); File::make('document')->mimeTypes(['application/pdf']); Gallery::make('gallery')->minItems(1)->maxItems(5). Builders support label/description/required/visibleWhen. Snapshot::getAttachmentId returns ?int, getAttachmentIds returns list<int>; typed structural getters do not resolve attachments. Use WordPress attachment APIs in a trusted, authorized rendering context and escape output appropriately.

## Acceptance

29 shared value cases, 11 malformed schemas, PHP/TS parity except lexical JSON integer distinction, typed snapshot isolation. Real disposable WP REST tests: valid current-site refs, wrong MIME/type, missing IDs, duplicate/nested/object, required permissions, hidden values, no-op, deleted attachment recovery, unlink without delete, explicit migration; both multisite sites. Native modal browser test: actual picker, saved ID/order, reload and unlink. Preserve existing compatibility and package/audit gates. No final-head pass claimed yet. Alpha.8 exact-main publication must remain possible; alpha.10 merge/release gated separately.
