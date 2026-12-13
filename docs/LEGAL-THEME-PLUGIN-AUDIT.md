# Legal Theme + Plugin Audit (2026-12-13)

## Scope
Static source review of:
- `standalone-themes/sedrazavi-lawyer-theme/`
- `wordpress-theme/child-themes/sedrazavi-lawyer-child/` and `legal-firm/`
- `sedrazavi-companion/` legal modules
- `sedrazavi-addons/` legal modules

This is a source audit only. No PHP runtime, WordPress admin, Elementor editor, production database, or browser regression test was executed in this review. Do not treat static inspection as production verification.

## Executive assessment
The repository contains meaningful building blocks for a legal practice (confidential case CPT, role/capability service, intake and appointment REST routes, client matter portal, case tracking, OTP endpoints, Elementor integration points). However, the dedicated lawyer theme is currently a thin shell rather than a finished legal-practice theme, and legal capabilities are split across two plugins and several overlapping implementations. The system is not ready to be represented as a complete, production-ready legal case-management product.

## Findings

### P0 — Resolve identity and ownership of the legal theme
- `standalone-themes/sedrazavi-lawyer-theme/style.css` contains only a small token declaration; it has no substantive visual system or responsive layout.
- `header.php` and `footer.php` are mostly inline-styled generic scaffolding.
- `index.php` and `page.php` attempt to render the corporate template slug `template-home-corporate-pro`, not a lawyer/legal-firm template. This can cause the wrong vertical design to appear or no intended legal design to render.
- The similarly named `wordpress-theme/child-themes/sedrazavi-lawyer-child` duplicates the standalone theme header metadata and minimal CSS. `legal-firm` is another minimal theme with nearly identical tokens and no complete page system.
- Define one canonical lawyer theme, clarify whether it is standalone or a child theme, remove misleading duplicate packaging, and point its home/page fallbacks only to verified legal template IDs.

### P0 — Establish one authoritative legal data layer
- `sedrazavi-companion` provides `SedRazavi_Case_Data_Service` and canonical private CPT `sedrazavi_case`.
- `sedrazavi-addons` also registers legal CPTs, booking flows, case tracking, metaboxes and related interfaces. This creates overlapping ownership and migration risk unless all modules use one canonical service/schema.
- Consolidate case, client, appointment, document, and audit data ownership in the companion service; keep Addons as presentation/integration adapters only. Add explicit schema/version migrations and idempotent activation/deactivation.

### P1 — Fix public OTP flow semantics and abuse controls
- `otp/send` and `otp/verify` are public REST routes. OTP send returns an opaque token and stores a hash, which is a good baseline, but the verification endpoint only returns `verified: true`; it does not establish a WordPress session or issue a short-lived authenticated client credential. The shortcode is described as login, so the current behavior is misleading/incomplete.
- Add per-IP and per-phone throttling with atomic storage, resend cooldown, delivery-failure handling, one-time consumption, generic anti-enumeration responses, and audit events. Never create a session until OTP verification and account/identity policy have completed.
- Ensure the rate-limit helper is always present and fail closed if the persistent atomic limiter is unavailable.

### P1 — Legal intake and appointment lifecycle
- Intake and appointment REST routes include honeypot/rate-limit checks, privacy hooks and staff capability checks. Verify rate-limit atomicity, appointment slot locking under concurrency, cancellation/rescheduling, timezone/DST handling, staff assignment, reminders, consent versioning and retention execution in a real WP runtime.
- Confirm activation creates both custom tables using dbDelta and that uninstall does not erase legal records by default.

### P1 — Confidentiality and access control
- The companion case CPT is configured as non-public and hidden from REST, a good baseline.
- Keep all case/document reads behind authenticated object-level authorization; do not expose case identifiers or sensitive fields in public Elementor queries, search, sitemaps, exports or logs.
- The client matter portal currently stores matters/documents/audit data in WordPress options. Assess scale, concurrency, retention and tamper-evidence; move operational records to indexed custom tables with transactional ownership checks.
- Signed document streaming needs path confinement, MIME/content-disposition hardening, token expiry, single-use semantics where required, revocation and authorization re-check.

### P1 — Legal intelligence must not imply legal advice
- `SedRazavi_Legal_Intelligence` uses keyword heuristics for contract clause screening and exposes public AJAX handlers guarded by a nonce. This is not a legal AI engine or authoritative legal analysis.
- Label it as preliminary issue spotting, show jurisdiction and last-reviewed legal-source dates, require human lawyer review, and replace hard-coded rules with versioned, cited legal sources reviewed by qualified counsel. Do not return deterministic safety scores that imply legal certainty.

### P2 — Elementor and theme integration
- `sedrazavi-addons/includes/elementor-widgets.php` does not register a substantive set of legal widgets; it mainly checks for the separate Universal Elementor Addon Suite and shows an admin notice.
- Add a dedicated legal widget pack only after the canonical data services and template schema are stable. Widgets must use capability-aware queries and must never render confidential case data publicly.
- Build legal pages as real Elementor templates with documented dependencies and Free/Pro compatibility, plus native WordPress fallbacks.

### P2 — Accessibility, localization, performance and SEO
- Implement semantic templates, keyboard navigation, visible focus, accessible form errors, skip links, correct heading hierarchy, RTL/LTR logical CSS, responsive breakpoints and reduced-motion support.
- Use translation-ready strings, Persian/English locale support, Persian/Arabic digit normalization only at input boundaries, and timezone-aware dates.
- Enqueue assets only where needed; avoid inline style duplication; provide schema/SEO for public legal services and anonymized educational case studies only.

## Recommended implementation sequence
1. Freeze production changes; create a staging clone and backup.
2. Select canonical theme directory and legal template IDs; implement complete legal visual system and page templates.
3. Consolidate CPTs, roles/capabilities, REST routes and schema under Companion; make Addons backward-compatible adapters.
4. Complete OTP authentication and appointment transaction safety.
5. Move matter/document/audit records to indexed tables; harden document vault and retention.
6. Replace heuristic legal intelligence claims with cited, versioned, lawyer-reviewed rules.
7. Build Elementor legal widgets/templates and responsive/accessibility QA.
8. Run PHP lint, WordPress activation/deactivation, REST authorization, privacy export/erase, concurrency, Elementor Free/Pro and browser viewport tests on staging.

## Acceptance gates
- No public route or query can enumerate confidential cases or documents.
- Cross-client access attempts return 403/404 consistently and create redacted audit events.
- OTP cannot be replayed, brute-forced or used to authenticate a different phone.
- Concurrent booking requests cannot reserve the same slot.
- Theme renders all core legal pages without Elementor and with Elementor Free; Pro-only features degrade gracefully.
- No horizontal overflow at 320, 360, 375, 390, 414, 768, 1024 and 1440px.
- Keyboard-only navigation, screen-reader labels, contrast, focus and reduced motion pass.
- A clean install, upgrade, deactivation and uninstall preserve client legal records unless an explicit, separately confirmed purge is requested.
- Runtime verification is recorded separately from static checks.
