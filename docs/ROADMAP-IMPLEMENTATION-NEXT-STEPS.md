# SedRazavi Platform — Next Implementation Plan

**Status date:** 2026-12-07  
**Scope:** Product delivery plan for the WordPress/Elementor template platform and its first public-facing starter site.  
**Rule:** Do not change the live WordPress site or merge platform code into `main` until the relevant acceptance checks pass.

## Current verified baseline

- The repository has a build/package workflow that succeeded in workflow run #144.
- The same run's Live WordPress + WP-CLI E2E job failed in the Phase 6 independence harness at the Floating CTA widget render step. The failure was a missing `esc_html_e()` helper in the isolated harness, not a confirmed production WordPress fatal error.
- The current feature branch contains a namespaced `esc_html_e()` bridge, but the failed run executed an earlier merge snapshot that did not contain it. A fresh PR run is required to validate the correction.
- The public homepage audit is tracked in GitHub issue #2. Confirmed findings include no semantic H1–H6 headings, dead/incomplete navigation targets, a 416.4px primary CTA at a 390px viewport, and a 400px off-canvas panel at that same viewport.
- The template-library engine is not yet production-ready: catalog entries are metadata-only/unverified and installation/rollback deliberately fail closed until a verified artifact resolver/installer exists.

## Delivery order

### P0 — Establish a trustworthy green baseline
1. Trigger a fresh CI run from the current feature-branch head (not the stale PR merge snapshot).
2. Confirm package build, PHP lint, widget rendering, template import, and clean WordPress E2E checks.
3. Fix the next genuine test or runtime defect one at a time; do not add speculative WordPress mocks.
4. Keep PR #1 open until all required checks pass and its scope is reviewed.

**Exit criteria:** Build/package and Live WordPress + WP-CLI E2E are green on the same current commit.

### P1 — Repair the audited public homepage
1. Replace the generic page title with a meaningful Persian title and description.
2. Add one semantic H1 and correctly nested H2/H3 headings.
3. Convert visible navigation labels into real links; create actual sections for Services, Portfolio, FAQ, Contact, and About where intended.
4. Remove whitespace from the Services section ID and make both desktop and off-canvas menus point to the same valid destinations.
5. Make the hero CTA fluid: max-width 100%, sensible inline padding, and wrapping allowed.
6. Set the off-canvas panel width responsively (for example, min( min(88vw, 360px) )) and ensure it cannot exceed the viewport.
7. Verify keyboard focus, accessible names, RTL alignment, and reduced-motion behavior.

**Exit criteria:** No horizontal overflow at 320, 360, 375, 390, 414, 768, and 1440px; all visible navigation controls work; heading outline is meaningful; CTA and drawer fit every tested viewport.

**Change control:** Issue #2 documents the live audit. Production edits require an authorized WordPress admin session and a backup/rollback point. Do not use credentials pasted into chat; use a temporary least-privilege account or a user-operated browser handoff.

### P2 — Design the actual template-library experience
Create and review the following screens before implementing the front end:
1. Library home: category navigation, search, filters, sorting, featured kits, and responsive card grid.
2. Template detail: preview gallery, compatibility, required plugins, version, update date, license, and installation requirements.
3. Import flow: destination-site connection, dependency check, preview, selective import, progress, result, and rollback/error states.
4. User dashboard: connected sites, saved templates, imports, license/subscription, support, and activity.
5. Admin cockpit: catalog moderation, artifact verification, versioning, access control, audit trail, and import telemetry.

**Design system:** RTL/LTR-aware layout primitives; typography and spacing tokens; color/contrast tokens; buttons, inputs, badges, cards, tables, dialogs, navigation, empty/loading/error states; breakpoints and keyboard interaction rules. English switching must localize content and legal terminology by target jurisdiction, not merely translate Persian strings.

**Exit criteria:** Approved desktop and mobile designs for the five screen groups, plus a documented component/token inventory.

### P3 — Make the catalog and installer real
1. Replace demo/placeholder catalog records with real, owned, versioned Elementor JSON/ZIP artifacts.
2. Define and validate a signed manifest: artifact URL, SHA-256, version, compatibility, dependencies, license, and publisher.
3. Implement secure artifact download and checksum/signature verification.
4. Implement staging/preview and selective import with explicit dependency checks.
5. Implement rollback and safe failure recovery.
6. Add capability-based permissions, nonce checks, rate limits, audit events, and per-site connection management.
7. Add integration tests for valid, invalid, tampered, incompatible, interrupted, and repeated imports.

**Exit criteria:** A real template can be discovered, previewed, installed to a connected test site, verified, and rolled back. Unverified packages remain non-installable.

### P4 — Release readiness
1. Run accessibility, security, performance, and responsive QA.
2. Test clean installs and upgrades on supported WordPress/Elementor versions.
3. Publish documentation, privacy/data handling, license terms, support policy, and changelog.
4. Create a staged release candidate; deploy only after owner approval.
5. Monitor errors and import outcomes before general availability.

## Immediate next actions

- [ ] Run fresh CI on the latest feature-branch commit and verify the harness bridge.
- [ ] Keep issue #2 as the production homepage remediation checklist.
- [ ] Start P2 screen design before building more library UI.
- [ ] Keep catalog install/rollback disabled until P3 verification is complete.
- [ ] Do not claim the product is launch-ready until P0–P4 exit criteria are met.
