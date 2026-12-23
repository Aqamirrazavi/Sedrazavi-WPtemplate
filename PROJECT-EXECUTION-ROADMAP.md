# SedRazavi Platform — Execution Roadmap

Last updated: 2026-12-07

## Product outcome

Build a reusable Elementor ecosystem with:
1. A public template/widget/kit library with search, filters, detail pages and trustworthy previews.
2. A secure, auditable import/install flow into a user's WordPress site.
3. Starter experiences (initially law-office and personal landing-page themes).
4. A reusable responsive design system for desktop, tablet and mobile.
5. A language switch that localizes both interface copy and jurisdiction-specific legal terminology; it must not merely translate words literally.

## Current verified position

- The repository contains a substantial platform foundation and a Universal Elementor Addon Suite.
- The latest recorded package/build workflow (run #144) passed bundle creation, PHP linting and package validation.
- The same run's WordPress E2E job failed while rendering the floating CTA widget: the harness could not resolve the namespaced `esc_html_e()` call.
- A follow-up harness patch was committed to the feature branch to add an explicit namespaced bridge. This patch still requires a fresh CI run; it is not yet verified green.
- The library engine currently exposes catalog metadata, but the catalog is marked unverified/metadata-only. Preview is metadata-only, and install/rollback deliberately fail closed with 501. Therefore the library is not yet an end-to-end importer.
- PR #1 remains the integration path; do not treat the platform as released or production-ready until its checks pass and the PR is reviewed/merged.

## Delivery sequence

### P0 — Stabilize the engineering baseline

- Verify the latest harness shim with a fresh WordPress + WP-CLI E2E run.
- Fix each subsequent real failure based on logs; avoid adding speculative mocks.
- Keep package, PHP lint, static checks and E2E as separate visible checks.
- Reconcile PR #1 scope and remaining gaps before merge.

**Acceptance:** current branch passes package/build and a real disposable WordPress E2E environment; failures are reproducible and logged.

### P1 — Define and build the product experience

Create the core information architecture:
- Library landing page: categories, search, filters, sort and curated collections.
- Template detail page: screenshots, responsive preview, compatibility, requirements, version, changelog and trust/verification state.
- Import journey: connect target site, check compatibility, review permissions, install, report outcome and support rollback.
- User workspace: saved items, installed items, import history and site connections.
- Admin workspace: catalog moderation, artifact verification, versioning, access control, audit log and support operations.

**Acceptance:** a user can discover a real verified item, inspect it, understand compatibility and complete an installation with a clear result.

### P2 — Replace metadata placeholders with a secure artifact pipeline

- Define a versioned manifest schema and immutable artifact storage.
- Verify checksums and signatures server-side.
- Add compatibility checks for WordPress, PHP, Elementor and required plugins.
- Implement least-privilege site authorization and short-lived installation credentials.
- Implement atomic installation, rollback and audit events.
- Keep unverified records non-installable.

**Acceptance:** no item is installable until its artifact, checksum, manifest and compatibility have passed verification; install and rollback are tested against disposable WordPress sites.

### P3 — Establish the design system and starter themes

- Define tokens: typography, spacing, color, radii, elevation, breakpoints and RTL behavior.
- Build accessible primitives and Elementor widgets from the same visual rules.
- Design and implement the law-office and personal landing-page starter kits.
- Ensure desktop/tablet/mobile parity and keyboard/screen-reader support.
- Separate legal content packs by jurisdiction; English localization must use the destination jurisdiction's appropriate concepts and disclaimers.

**Acceptance:** starter kits share consistent components, have no horizontal overflow at supported widths and pass semantic/accessibility checks.

### P4 — Quality, release and operations

- Browser tests at 320, 360, 375, 390, 414, 768 and 1440 CSS pixels.
- Record actual `scrollWidth`, `innerWidth`, CTA bounds/wrapping and off-canvas dimensions.
- Validate navigation targets, headings, forms, RTL/LTR and language switching.
- Add security, performance, backup/restore and update tests.
- Publish release notes, installation instructions and rollback guidance.

**Acceptance:** release candidate passes automated tests and a manual browser checklist on clean WordPress installations.

## Public homepage audit — tracked separately

Issue #5 tracks the current public landing-page findings: generic page title, missing semantic heading outline, placeholder navigation links and the suspicious Services fragment. The viewport report is qualitative; exact overflow measurements must be collected before declaring a breakpoint pass/fail.

No live-site content or settings should be changed without authorized access and an explicit deployment/change window.

## Working rule

Prefer small, reviewable commits and measurable acceptance criteria. A successful ZIP build is not proof of a working installer; a visual mockup is not a shipped interface; and a metadata record is not a verified template artifact.
