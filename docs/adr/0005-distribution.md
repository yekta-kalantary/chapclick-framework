# ADR 0005 — Distribution channels
Date: 2026-12-01. Status: proposed; external blocker.

User target: GitHub Releases and WordPress.org. Official directory FAQ currently excludes framework/library-only plugins. Do not assume Plugin Dependencies changes eligibility.

Decision: ship clean install ZIP via GitHub; seek written Plugin Review clarification before submission. If eligible, separate release profiles and update channels. No external updater in directory build. No auto-download or artificial functionality to bypass policies.

Alternative: embedded scoped library for directory-distributed consumers (requires product architecture reconsideration, not part of MVP).

Consequences: WordPress.org cannot be guaranteed; manual dependency installation may be needed. Verify official response and slug availability, license/source compliance, upgrade channel and dependency UX before directory release.
