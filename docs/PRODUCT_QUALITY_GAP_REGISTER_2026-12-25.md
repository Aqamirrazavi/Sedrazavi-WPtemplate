# Product Quality & UX/UI Gap Register
## Snapshot audit — 2026-12-25

**Repository:** Aqamirrazavi/Sedrazavi-WPtemplate  
**Branch audited:** main (public repository snapshot)  
**Purpose:** convert existing plans and claims into evidence-backed release criteria.  
**Important:** this is a repository/static review. It is not a live WordPress, browser, assistive-technology, or CI execution report.

## 1. Existing strengths observed

The repository already contains substantial groundwork:
- Separate theme, Elementor suite, companion/addons, designer core/theme, MCP bridge and standalone theme packages.
- Productization and runtime quality-gate workflow.
- v31 native Elementor/Gutenberg/portability contract.
- Release evidence, SBOM/checksum and test ledgers.
- Dedicated design-system test script and design-token sync guard are listed in package scripts.
- A public audit explicitly warns that README claims, test counts, native widget counts and portability claims require commit-pinned evidence.
- The execution roadmap correctly treats catalog metadata as distinct from a verified installable artifact and records unresolved E2E work.

These are valuable assets; do not duplicate them. Extend them with one source of truth and evidence-linked statuses.

## 2. Confirmed evidence gaps / risks

| ID | Priority | Gap / risk | Why it matters | Required closure evidence |
|---|---|---|---|---|
| Q-01 | P0 | Repository claims and snapshots need commit-pinned reconciliation | Test counts, package version and README may refer to different revisions | One SHA for README, package.json, workflow, manifests, tests and release evidence |
| Q-02 | P0 | Current CI result not established by this review | Workflow definition is not proof of a green run | Latest main/PR run URL, SHA, job results and retained artifacts |
| Q-03 | P0 | Runtime/E2E gaps documented in roadmap need closure | Build/package success does not prove a working product | Fresh clean WP + Elementor runtime E2E on exact candidate SHA |
| Q-04 | P1 | UX/UI design-system conformance lacks a single evidence-linked ledger | Having tokens or tests does not establish full experience quality | Component inventory + WCAG/manual/visual QA ledger |
| Q-05 | P1 | Accessibility conformance is not demonstrated by source docs alone | Keyboard, screen reader, zoom and contrast require real testing | WCAG 2.2 AA audit with manual evidence for critical flows |
| Q-06 | P1 | User research and usability evidence not present in the inspected snapshot | Developer intuition can miss discoverability and task failures | Moderated/unmoderated task tests, findings and iteration log |
| Q-07 | P1 | Design token parity needs runtime proof across Elementor, Gutenberg and frontend | Drift produces inconsistent customer sites | Token contract tests and screenshot comparisons in all render contexts |
| Q-08 | P1 | Native widget/template claims need item-level verification | Registry/catalog count does not prove editable controls or successful render | Per-widget registration/control/editor/save/frontend test; per-template import/edit/save/render test |
| Q-09 | P1 | Site portability needs a real cross-install test | Export success is not import/editability or data integrity | Two isolated WP installs, transfer, edit, render, rollback and data-integrity evidence |
| Q-10 | P1 | Importer security and recovery need adversarial runtime tests | Malformed/tampered packages and partial failures can damage sites | ZIP traversal, oversized archive, checksum mismatch, dependency cycle/conflict, write failure, atomic rollback tests |
| Q-11 | P1 | Legal data boundary requires continuous regression coverage | Confidential records may leak through REST, search, feeds, sitemap, attachment, cache or schema | Public/unauthenticated and cross-user negative tests for all exposure paths |
| Q-12 | P2 | Design component documentation/usage governance needs consolidation | Multiple packages can implement visually similar controls differently | Component ownership, API, variants, deprecation and release policy |
| Q-13 | P2 | Browser/device coverage is not evidenced in a single report | Responsive CSS checks do not prove actual interaction across browsers | Browser matrix and viewport screenshot/report artifacts |
| Q-14 | P2 | Performance budgets need page-level baselines | Bundle/build size does not prove Core Web Vitals | Field and lab CWV per representative templates; budgets and regression thresholds |
| Q-15 | P2 | Operational support/update lifecycle needs measurable SLOs | Product needs upgrade, rollback, diagnostics and supportability | Update failure tests, backup/restore, logs, support runbook and compatibility policy |

## 3. UX/UI implementation backlog

### P0 — Release truth and critical task success
1. Pin all evidence to a single candidate commit.
2. Run current workflow and resolve real failures only from logs.
3. Ensure primary paths have complete loading, empty, error, success and recovery states:
   - onboarding and site connection;
   - template discovery/detail;
   - compatibility and permission review;
   - install/import;
   - editor handoff and post-install confirmation.
4. Remove any claim of “verified/production-ready” when the corresponding evidence is missing.

### P1 — Design-system adoption
1. Publish one canonical token source and generated CSS/Elementor/Gutenberg mappings.
2. Inventory every visible component across theme, plugin, admin, library and starter kits.
3. Adopt the UX/UI standard in `UX_UI_DESIGN_SYSTEM_STANDARD.md`.
4. Add component state matrix and WCAG acceptance criteria.
5. Validate keyboard/focus, zoom/reflow, contrast, screen-reader announcements and RTL/LTR.
6. Conduct task-based usability tests for first-time users and professional implementers.
7. Implement screenshot regression for the golden path and representative responsive breakpoints.

### P1 — Product experience
1. Library: search/filter/sort, trustworthy previews, clear compatibility and verification labels.
2. Detail page: requirements, version, changelog, license, preview and artifact integrity.
3. Import wizard: preflight, permissions, progress, atomic result, rollback and audit trail.
4. Dashboard: installed assets, update status, site connection, import history and actionable diagnostics.
5. Elementor: widget discovery, control grouping, sensible defaults, responsive controls and editor parity.
6. Starter kits: real content, accessible defaults, no placeholder links, semantic heading structure.

### P2 — Operational quality
1. Add support diagnostics with privacy-safe redaction.
2. Define supported WordPress/PHP/Elementor/browser matrix and end-of-life policy.
3. Add backup/restore and update rollback drills.
4. Add field performance monitoring with opt-in and data minimization.
5. Add localization QA and jurisdiction-specific legal copy review.

## 4. Release acceptance gates

A release candidate must satisfy all applicable gates:

- [ ] **Identity:** commit SHA, package version and release manifest agree.
- [ ] **Static:** PHP lint, TypeScript, WordPress Coding Standards, dependency/license scan.
- [ ] **Security:** nonce/auth/capability separation, ownership, CSRF, XSS, SQLi, SSRF, upload/ZIP validation, secrets scan.
- [ ] **Runtime:** clean WordPress install, plugin/theme activation, no fatal/warning regression.
- [ ] **Elementor:** every shipped widget registers as native Widget_Base and supports its documented controls.
- [ ] **Templates:** every advertised template imports, opens, edits, saves and renders.
- [ ] **Gutenberg:** each advertised block registers and renders natively.
- [ ] **Portability:** Site A → Site B export/import/edit/render succeeds.
- [ ] **Accessibility:** WCAG 2.2 AA automated + manual checks on critical journeys.
- [ ] **UX:** task testing shows users can complete core journeys without critical blockers.
- [ ] **Responsive:** 320, 360, 375, 390, 414, 768, 1024, 1280, 1440 and 1920px checks.
- [ ] **Performance:** CWV and bundle budgets meet documented thresholds.
- [ ] **Data:** legal/confidential content is private across frontend, REST, search, feeds, sitemap, schema, cache and exports.
- [ ] **Recovery:** interrupted install/update and rollback are tested.
- [ ] **Evidence:** reports and artifacts are attached to the exact candidate SHA.

## 5. Evidence schema

For each test record:
- `id`, requirement, package/component, status;
- candidate commit SHA and package version;
- environment (WP/PHP/Elementor/browser/OS);
- viewport, locale and direction;
- test type (unit/integration/E2E/manual/accessibility/performance/security);
- command or reproducible steps;
- expected and actual result;
- artifact URL/path and timestamp;
- defect reference and owner.

Allowed statuses: `NOT_ASSESSED`, `DESIGNED`, `IMPLEMENTED_UNVERIFIED`, `AUTOMATED_PASS`, `MANUAL_PASS`, `BLOCKED`, `NOT_APPLICABLE`.

Never aggregate a test count unless the exact test inventory and run are available. Never mark manual accessibility or usability work as passed by an automated axe scan alone.

## 6. Immediate execution sequence

1. Reconcile main branch and candidate commit.
2. Run existing quality-gates workflow; do not replace the current pipeline with duplicate CI.
3. Fix the documented WordPress runtime failure and obtain a fresh green run.
4. Build a golden end-to-end slice: discover one verified template → inspect compatibility → install → open/edit/save in Elementor → render → rollback.
5. Apply design-system and WCAG gates to that slice.
6. Expand verification in batches across all widgets/templates/blocks.
7. Complete Site A→Site B and adversarial package tests.
8. Publish evidence-backed release notes and update the README claims.

## 7. Source standards

- WCAG 2.2: https://www.w3.org/TR/WCAG22/
- WordPress Coding Standards: https://developer.wordpress.org/coding-standards/wordpress-coding-standards/
- WordPress Accessibility Coding Standards: https://developer.wordpress.org/coding-standards/wordpress-coding-standards/accessibility/
- WordPress Theme Accessibility: https://developer.wordpress.org/themes/classic-themes/functionality/accessibility/
- GOV.UK Components: https://design-system.service.gov.uk/components/
- GOV.UK Patterns: https://design-system.service.gov.uk/patterns/
- Core Web Vitals: https://web.dev/articles/vitals

## 8. Audit limitations

This register is based on publicly readable repository files and workflow definitions. It does not assert that a particular test currently fails or that a feature is absent from source. It identifies where evidence is missing or where the roadmap itself records unresolved work. Re-run the audit on the exact candidate SHA before each release.


## 9. Live E2E finding and remediation — 2026-12-25

The candidate commit `a407bbddd5f5c14887eaaac99ed3d547d66cc3ab` passed static quality, TypeScript, build/package, regression tests, checksums and MCP runtime. The live WordPress portability workflow exposed a real Site A → Site B failure: no `elementor_library` record was created for the selected template.

**Root cause confirmed from repository inputs:** the E2E fixture requested `hero-legal-luxury`, but no such JSON file exists in the canonical Elementor template directory. The exporter silently ignored unknown selected template slugs, allowing a valid-looking ZIP to omit the requested asset.

**Remediation committed to the feature branch:**
- Exporter now fails closed and returns a structured `missing_template` error when a requested template is missing or unreadable.
- E2E fixture now requests the existing canonical `template-hero-section` template.
- Live E2E explicitly verifies the expected template path exists in the ZIP before activation/hydration.
- Contract test protects the fail-closed behavior.

**Status:** `IMPLEMENTED_UNVERIFIED` until the new candidate SHA completes both live WordPress and productization runtime workflows. Do not mark portability `PASS` based on this code change alone.
