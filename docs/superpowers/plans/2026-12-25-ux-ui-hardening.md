# UX/UI Hardening Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [x]`) syntax for tracking.

**Goal:** Align WordPress and Elementor design tokens and prevent demo-only case/client data from appearing in production dashboards.

**Architecture:** Keep elementor-addon-suite/assets/tokens.json as the canonical design token source. Map its semantic colors and layout presets into wordpress-theme/theme.json; gate all React mock data behind an explicit demoMode flag and use empty states by default.

**Tech Stack:** WordPress theme.json, PHP 7.4+, React 19, TypeScript, Vite, Node contract tests, existing GitHub Actions.

**Spec:** docs/superpowers/specs/2026-12-25-ux-ui-hardening-design.md

## Global Constraints
- Do not add a new runtime dependency.
- Preserve existing shortcode and Elementor widget identifiers.
- Demo mode defaults to false.
- Never claim browser/screen-reader/WCAG conformance from static tests alone.
- Keep RTL/LTR behavior logical and preserve existing light/dark token aliases.

## Review Focus
- Missing or malformed server case arrays must resolve to an empty list, never demo data.
- Demo mode must be opt-in and must not leak into production through a permissive default.
- Empty client portal must not dereference an absent case.
- A case switch must keep selected case valid when the data set changes.
- Theme palette must preserve all existing accessible status colors and map to canonical token values.

---

### Task 1: Enforce design token parity

**Files:**
- Modify: wordpress-theme/theme.json
- Test: scripts/test-ux-ui-quality-contract.cjs

**Interfaces:**
- Source: elementor-addon-suite/assets/tokens.json
- Target: WordPress settings.color.palette, settings.spacing.spacingSizes, settings.typography.fluid

- [x] Add failing assertions for canonical palette values and spacing/fluid type presets.
- [x] Confirm the UX contract fails before implementation.
- [x] Map primary, secondary, accessible text/status, dark background/surface/accent colors to canonical token values.
- [x] Add a six-step spacing scale and enable fluid typography.
- [x] Run node scripts/test-ux-ui-quality-contract.cjs and node scripts/test-phase4-design-system.cjs.

### Task 2: Gate client demo data

**Files:**
- Modify: src/components/ClientPortalView.tsx
- Modify: src/components/LawyerDashboard.tsx
- Test: scripts/test-ux-ui-quality-contract.cjs

**Interfaces:**
- ClientPortalViewProps.cases?: ClientCase[]
- ClientPortalViewProps.demoMode?: boolean (default false)
- LawyerDashboardProps.demoMode?: boolean (derived from explicit serverContext.demoMode === true)

- [x] Add failing contract checks for explicit demo mode, server cases, and empty state.
- [x] Make mock cases and profile seed values available only in demo mode.
- [x] Pass server-provided client cases to the client portal when present.
- [x] Render an accessible empty state when no authorized case is available.
- [x] Keep localStorage demo account lookup limited to demo mode.
- [x] Run TypeScript and UX contract tests.

### Task 3: Gate mock executive analytics

**Files:**
- Modify: src/components/admin/AttorneyExecutiveDashboard.tsx
- Modify: src/components/LawyerDashboard.tsx
- Test: scripts/test-ux-ui-quality-contract.cjs

**Interfaces:**
- AttorneyExecutiveDashboardProps.demoMode?: boolean
- In production mode, display KPIs derived only from supplied cases; hide mock traffic, reminders, activities and popular-service counts.

- [x] Add a failing contract for demo-mode gating.
- [x] Add a production-safe executive dashboard view with live case-derived KPIs and explicit unavailable-data messaging.
- [x] Keep existing rich sample dashboard behind demoMode=true.
- [x] Run TypeScript and UX contract tests.

### Task 4: Full regression and package validation

**Files:**
- No new runtime files.
- CI: existing productization-quality-gates.yml, build-and-release.yml.

- [x] Run bun run lint.
- [x] Run bun run test:ux-a11y.
- [x] Run bun run test:all.
- [x] Verify clean WordPress + Elementor runtime and package generation.
- [x] Inspect resulting package artifacts and record checksums.

## Verification completed (2026-12-25)

- TypeScript validation: passed.
- PHP syntax and MCP bridge lint/security contract: passed.
- UX/UI design-system contracts: passed.
- Full regression suite: passed.
- Canonical theme/plugin ZIP creation and SHA-256 verification: passed.
- Disposable WordPress + WP-CLI E2E: passed.
- MCP OAuth and WordPress runtime: passed.
- Every ZIP in the production artifact passed archive integrity verification; all entries in checksums.sha256 verified.

Evidence:
- Productization Quality Gates: https://github.com/Aqamirrazavi/Sedrazavi-WPtemplate/actions/runs/51827371266
- Build, Test & Package: https://github.com/Aqamirrazavi/Sedrazavi-WPtemplate/actions/runs/51827371248
- Responsive/Accessibility contracts: https://github.com/Aqamirrazavi/Sedrazavi-WPtemplate/actions/runs/51827371318

## Remaining manual/product integration work

- Visual review on the actual target WordPress site, browser zoom/reflow, keyboard-only flows and screen-reader testing remain for the site owner; static and disposable CI tests do not prove full WCAG conformance.
- Real-world Core Web Vitals require field data after deployment.
- Client portal messaging, evidence upload and client profile persistence are intentionally not simulated in the React view. The UI now reports that these actions are not connected instead of pretending they succeeded. They require a final server endpoint/authorization integration before those controls can be enabled in production.
