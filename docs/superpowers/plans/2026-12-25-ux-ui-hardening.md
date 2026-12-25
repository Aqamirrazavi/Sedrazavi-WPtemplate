# UX/UI Hardening Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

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

- [ ] Add failing assertions for canonical palette values and spacing/fluid type presets.
- [ ] Confirm the UX contract fails before implementation.
- [ ] Map primary, secondary, accessible text/status, dark background/surface/accent colors to canonical token values.
- [ ] Add a six-step spacing scale and enable fluid typography.
- [ ] Run node scripts/test-ux-ui-quality-contract.cjs and node scripts/test-phase4-design-system.cjs.

### Task 2: Gate client demo data

**Files:**
- Modify: src/components/ClientPortalView.tsx
- Modify: src/components/LawyerDashboard.tsx
- Test: scripts/test-ux-ui-quality-contract.cjs

**Interfaces:**
- ClientPortalViewProps.cases?: ClientCase[]
- ClientPortalViewProps.demoMode?: boolean (default false)
- LawyerDashboardProps.demoMode?: boolean (derived from explicit serverContext.demoMode === true)

- [ ] Add failing contract checks for explicit demo mode, server cases, and empty state.
- [ ] Make mock cases and profile seed values available only in demo mode.
- [ ] Pass server-provided client cases to the client portal when present.
- [ ] Render an accessible empty state when no authorized case is available.
- [ ] Keep localStorage demo account lookup limited to demo mode.
- [ ] Run TypeScript and UX contract tests.

### Task 3: Gate mock executive analytics

**Files:**
- Modify: src/components/admin/AttorneyExecutiveDashboard.tsx
- Modify: src/components/LawyerDashboard.tsx
- Test: scripts/test-ux-ui-quality-contract.cjs

**Interfaces:**
- AttorneyExecutiveDashboardProps.demoMode?: boolean
- In production mode, display KPIs derived only from supplied cases; hide mock traffic, reminders, activities and popular-service counts.

- [ ] Add a failing contract for demo-mode gating.
- [ ] Add a production-safe executive dashboard view with live case-derived KPIs and explicit unavailable-data messaging.
- [ ] Keep existing rich sample dashboard behind demoMode=true.
- [ ] Run TypeScript and UX contract tests.

### Task 4: Full regression and package validation

**Files:**
- No new runtime files.
- CI: existing productization-quality-gates.yml, build-and-release.yml.

- [ ] Run bun run lint.
- [ ] Run bun run test:ux-a11y.
- [ ] Run bun run test:all.
- [ ] Verify clean WordPress + Elementor runtime and package generation.
- [ ] Inspect resulting package artifacts and record checksums.