# ADR 0008 — Bind the registry to its bootstrap site

Date: 2026-12-02. Status: implemented candidate; pending review.

Context: a network-active framework registers site-local consumers during the normal WordPress request. switch_to_blog() changes the database/cache/site context but does not reload another site's active plugins. Reusing the original registry could expose or modify settings on a site where those consumers were never registered.

Decision: capture the bootstrap site ID and fail closed on registration, lookup, menu, asset and settings authorization outside that context. Restore the original site to resume normal use. New requests on a second site construct their own registry. Preserve existing per-site option key format, API and hooks.

Alternatives: per-site registry cache (incorrect without reloading consumers), network-global registry (changes ownership model), supporting arbitrary cross-site writes (out of scope).

Limits: not a sandbox against trusted PHP or storage filters; arbitrary code can directly access options. Network admin UI and cross-site APIs remain excluded.

Verification: unit scope transition; disposable network with network-active framework and different site-local consumers; separate boot per site, isolation and rejection after switching.
