# v25 Prompt-to-Code Traceability Audit
**Scope:** `SedRazavi_Master_AI_Studio_Prompt_Spec_v25.md` against repository branch `feat/legal-firm-maximal-design-system` and its source files.  
**Audit type:** source/static review plus the legal PHP GitHub Actions workflow. This is not a live WordPress, browser, Elementor editor, database, hosting, or penetration test.

## Executive result

The repository contains many earlier legal and general-purpose modules, but the v25 product is not yet a unified, releasable Legal OS. The current PR #21 builds a separate, clean legal theme/plugin foundation. It must not be confused with legacy capabilities in `wordpress-theme`, `sedrazavi-addons`, or `sedrazavi-companion`, which have overlapping ownership and in places still depend on shortcodes or React.

### Evidence-backed inventory

| Area | Repository evidence | What can safely be claimed |
|---|---|---|
| Dedicated legal theme | `standalone-themes/sedrazavi-legal-theme/` | Initial responsive legal theme exists; no browser/device QA yet. |
| Dedicated legal core | `sedrazavi-legal-core/` | Private case and consultation CPTs, public service CPT, expertise taxonomy, Gutenberg form block exist. |
| Elementor | `elementor-addon-suite/includes/widgets/` | 31 generic suite widget classes exist; separate legal core adds 1 legal services widget. They are not yet one 36-widget legal pack. |
| Elementor templates | `elementor-addon-suite/templates/` | 33 JSON artifacts exist (including popups); template QA CSV marks import/editor/save/frontend/responsive as NOT_RUN. |
| Existing legal operations | `sedrazavi-companion/includes/class-legal-matter-portal.php`, `class-legal-intake-appointments.php`, `class-payment-engine.php` | Partial legacy implementations exist; they are not yet unified with the new legal-core CPT and access model. |
| React removal | `wordpress-theme/functions.php`, `wordpress-theme/assets/js/sedrazavi-react-mount.js`, `src/components/`, `public/app-dist/` | Repository-wide zero-React requirement is not met. The new standalone legal theme/core do not load this React runtime; package only those canonical legal deliverables until migration is complete. |
| Automated checks | `.github/workflows/legal-firm-quality.yml` | PHP lint and no-shortcode-API gate pass for the new legal theme/core on the checked commit. No live WordPress/Elementor runtime test is implied. |

## Requirement status matrix

Status meanings:
- **Implemented:** source code is present in the canonical legal package; runtime behavior still needs its stated tests.
- **Partial:** some relevant source exists, but required workflow, security, integration, coverage, or evidence is incomplete.
- **Missing:** no sufficient implementation was found in the canonical legal package or audited repository paths.
- **Not verified:** a code artifact exists, but its actual behavior cannot be confirmed from static inspection.

| v25 requirement | Status | Evidence / gap |
|---|---|---|
| Separate lightweight theme and legal core plugin | Partial | PR #21 creates both. Older legal functionality remains split across Companion, Addons and the original theme. |
| PHP 8.2+ and no React runtime in shipped legal product | Partial | New legal package requires PHP 8.2 and is PHP/Vanilla JS. The wider repository still has React source, bundles, shortcode adapters and conditional enqueue logic. |
| Elementor native widgets | Partial | 31 generic native widget classes plus 5 native legal widgets (36 total when both plugins are active). The legal widgets are grouped in their own Elementor category; no editor runtime proof yet. |
| Native Gutenberg support | Partial | Consultation block is native; a full Gutenberg block library for all legal workflows is absent. |
| Six roles | Partial | PR #21 now provisions administrator plus senior_attorney, associate_attorney, paralegal, legal_client and legal_secretary, with per-case capability mapping. Legacy role manager uses a different role vocabulary. Role matrix runtime tests remain outstanding. |
| Object-level case access / anti-IDOR | Partial | New legal core has object-level case capability mapping and assigned client/attorney/assistant IDs. Legacy matter portal also has ownership checks. No independent adversarial runtime test has been run. |
| Five portals / Command Center | Partial | Legacy admin/client dashboards and matter portal exist. Associate, secretariat and trainee workspaces are not complete as a unified product. |
| Firm / Solo mode | Partial | New theme now exposes a Solo/Firm setting and identity fields. Full behavioral switching of teams, commissions, departments, routing and UI is not implemented. |
| Lawyer identity and licence information | Partial | Theme Customizer stores attorney name, licence number and bar association and renders the data. Live licence verification/QR validation is not implemented; data is not certified. |
| Attorney HUD and court calculators | Partial | Existing calculator module exists, but source includes a fixed historical index table. Current-year official datasets, versioning, calculation audit and acceptance tests are absent. Do not treat outputs as current legal/financial advice. |
| 57 legal specialty pages | Partial | Expertise taxonomy and service CPT exist. 57 unique, reviewed, structured pages with internal links and unique editorial content are not present. Avoid generating 57 thin duplicate pages. |
| Conflict-of-interest registry and blocking workflow | Missing | No canonical registry, fuzzy matching, partner review queue or audited decision workflow was found. |
| Partnership fee ledger and monthly settlement | Missing | Payment engine exists, but no verified partner split ledger and settlement workflow. |
| Trust / escrow accounting | Missing | No separate matter trust ledger with immutable receipts, reconciliation and withdrawal controls. Do not route client funds through the existing generic payment engine as escrow. |
| Milestone retainers and tax invoices | Partial | Payment gateway adapters exist; milestone billing, tax invoice compliance and case-stage holds are not complete. |
| Private document vault outside web root | Partial | Legacy portal describes signed streaming and private document handling. The new legal core has no document vault/upload subsystem. Web-server-specific path confinement and direct URL denial are not proven. |
| Signed document URLs | Partial | Legacy matter portal implements expiring HMAC download tokens. New legal core has no matching document binding/revocation/audit integration. |
| Metadata stripping | Missing / requires redesign | No complete canonical pipeline was verified. Preserve original evidence immutably; generate a separately sanitized derivative instead of destructively altering evidentiary originals. |
| Cryptographic audit chain | Partial | Legacy audit logger records events, but a verified append-only hash chain with external timestamp anchoring is not established. SHA-256 alone does not prove legal non-repudiation or trusted time. |
| Cache-safe nonce handshake | Implemented (initial) | PR #21 adds a no-store REST refresh endpoint and one-time IP-bound form token for consultation submissions. Needs cached-page, proxy and no-JS runtime tests. |
| No-JS form fallback | Partial | The consultation form remains a normal POST form with server validation and an initial token; fallback under long-lived full-page cache has not been tested. |
| SMS OTP and failover | Partial | Legacy SMS/OTP adapters exist. A verified multi-provider retry queue with delivery receipts and operational alerting is not established. |
| Conflict/lead triage and assignment | Partial | Intake/appointment module exists; deterministic specialty/availability-based attorney routing is not complete. |
| E-signature with OTP | Missing | No verified contract signing workflow with consent evidence, document hash, signer identity, OTP proof and legal review. |
| ODR, virtual hearing and petition builder | Partial | Legacy ODR module and React components exist; the old addon uses shortcodes and AJAX. Not migrated into the canonical native legal core. |
| Legal intelligence / contract review | Partial | Existing keyword heuristics and React tools exist. Not an authoritative legal AI engine; must show source citations, jurisdiction, review date and human-review warning. |
| 36 legal Elementor widgets | Partial | 31 generic UAS widgets and 5 native legal widgets are present in separate packages. The 36-widget availability target is met at source level when both are installed; a single consolidated legal-only pack and runtime/editor QA remain open. |
| 29 editable templates / 3 popups | Partial | 33 JSON files exist in the generic suite; the CSV marks import, editor open, save, frontend render and responsive checks NOT_RUN. Not all are legal templates. |
| Five dynamic Elementor tags | Missing / not verified | No canonical legal dynamic-tag provider and runtime registration evidence was confirmed. Pro-only tags must degrade safely when Pro is absent. |
| Elementor Site Settings / global tokens | Partial | Generic design tokens and theme CSS exist; legal brand settings are now configurable. Complete token sync with Elementor Kit and Free/Pro parity is unverified. |
| Prestige landing page | Partial | Legal landing page, service cards, process, trust copy and CTA exist. Glass header, media wall, filterable media carousel, 70/30 legal content layout and full Elementor-editable section system remain incomplete. |
| Persian typography and local font package | Partial | Vazirmatn WOFF2 assets exist in other theme folders, but the canonical standalone legal theme does not yet package and load them with verified licence file, preload and editor parity. |
| Responsive breakpoints / mobile UX | Partial | Responsive CSS and mobile layouts exist; no device/browser visual regression or 48px target audit has run. |
| Panic / quick-exit action | Missing | Not implemented. Design it as a clearly labelled, privacy-aware navigation affordance; do not claim it clears browser history or server sessions (web pages cannot reliably do that). |
| Legal SEO / structured data | Partial | Generic SEO engine exists; legal-specific Attorney/LawFirm/LegalService schema, multi-office validation and duplicate-schema coordination are not proven. |
| Cold archive / encrypted export | Missing / not verified | No verified legal case cold-archive export, key lifecycle or restore test. |
| MPCA portability and selective mini-plugin builder | Partial | Generic package manager/exporter exists. A legal-specific dependency manifest, secure package generation and clean-install acceptance evidence are missing. |
| Standalone no-DB showcase | Missing | No verified flat-file showcase and mini-plugin builder satisfying the v25 acceptance criteria. |
| Zero-data-loss migration | Partial | Snapshot/import utilities exist elsewhere; a legal-data migration plan with checksums, dry-run, rollback and reconciled record counts is not evidenced. |
| Legal media studio / broadcast alerts | Partial | Generic video/podcast templates and notification router exist; a complete legal media content model and self-service studio are not integrated. |
| QA, accessibility, security and performance | Partial | PHP lint passes for the new legal package. Elementor editor/frontend, keyboard/screen-reader, WCAG contrast, Core Web Vitals, penetration, cache, database concurrency and restore tests remain open. |

## Improvements applied in PR #21 during this audit

1. Added `includes/class-access-control.php` with six-role identity (administrator plus five legal roles), explicit capabilities and object-level authorization for private cases.
2. Replaced blanket `manage_options` case access with per-case client, assigned-attorney, assistant and author checks. The case CPT remains non-public and excluded from public REST.
3. Added case assignment fields for client, responsible attorney and assistant.
4. Added list-query filtering so private case lists are restricted to assigned client/staff records as well as singular capability checks.
5. Added four additional native Elementor widgets: attorney profile, expertise grid, legal FAQ and consultation CTA; the legal category now contains five widgets total.
6. Added native single-service, service-archive and expertise-taxonomy templates, enabling structured dynamic specialty landing pages rather than publishing thin duplicate pages.
4. Updated the client dashboard to use the canonical `_srlc_*` metadata and the access-control service where available.
5. Added a cache-safe nonce refresh REST endpoint with `Cache-Control: no-store`, plus a one-time IP-bound anti-replay token for the public consultation form.
6. Added an accessible live status region and client-side refresh with graceful failure. The server-side POST flow remains available without JavaScript when the initial page token is fresh.
7. Added Solo/Firm identity settings and configurable attorney name, licence number, bar association and office address; exposed the information consistently in the theme header, homepage and footer.
8. Added bidi isolation for phone/licence values, visible keyboard focus, touch target minimums, reduced-motion handling and disabled backdrop blur on small screens.

## Important architectural corrections to the source prompt

These changes are recommended before implementing the remaining phases:

- **One canonical data owner:** make Legal Core the owner of legal cases, client links, appointments, documents and audit events. Treat Companion/Addons as adapters until a safe migration is complete; do not create a second competing case CPT.
- **Do not destructively strip evidence metadata:** preserve the original file and hash; store a sanitized copy for sharing. Record transformation details and tool versions.
- **Do not claim non-repudiation from SHA-256 alone:** use append-only audit events, key-managed signatures and a trusted timestamp or external anchoring where legally appropriate.
- **Trust funds are not ordinary payments:** escrow/trust accounting needs jurisdictional review, segregation, reconciliation, maker-checker approvals and no automatic transfer into operating income.
- **Conflict matching is a review gate, not an automatic legal verdict:** exact identifiers can trigger a high-priority review; fuzzy name matches should be explainable, access-controlled and confirmed by a responsible lawyer.
- **OTP is authentication only after identity/account binding:** public OTP verification must not silently create a privileged session. Apply atomic phone/IP limits, resend cooldown, one-time consumption and anti-enumeration.
- **57 specialty pages must have editorial value:** generate page structures from taxonomy, but publish only after unique lawyer-reviewed copy, citations, jurisdiction and internal-link review.
- **Elementor Pro must remain optional:** core pages, forms and workflows must function without Pro. Pro tags/templates should be optional enhancements with explicit fallback.
- **Do not expose private case data in Elementor dynamic queries:** every query must enforce object-level authorization on the server, not just hide controls in the editor.

## Next implementation order

### P0 — Release blockers
- Add runtime tests for six roles and cross-client IDOR attempts.
- Add a canonical legal data migration/adapter plan for `sedrazavi_case` and the new `sr_legal_case` CPT; do not run both as independent sources of truth.
- Build a secure vault outside the web root with path confinement, upload validation, download authorization, token revocation and audit events.
- Verify consultation nonce/token behavior under page cache, reverse proxy and no-JS.
- Test activation/deactivation and capability upgrades on a clean WordPress install.

### P1 — Core legal operations
- Conflict registry and partner-review workflow.
- Matter timeline, deadlines, reminders and appointment lifecycle.
- Associate, secretary and trainee workspaces.
- Append-only audit chain and privacy/retention controls.
- Trust/escrow ledger only after legal/accounting review.

### P2 — Presentation and portability
- Complete 36-widget legal pack and 29/33 template decision with a single catalog.
- Dynamic tags and Site Settings.
- 57 content architecture pages with unique reviewed content.
- Vazirmatn package and Elementor/Gutenberg typography parity.
- Legal SEO schema, media studio and self-service workbench.
- Signed release packages and clean-install + Site A→Site B portability tests.

## Verified CI evidence

For commit `3ecadb4c35ec87e2ca6006d58b59e89a0bfae26e`, GitHub Actions run `51973589797` completed successfully. Newer access-control, template and widget changes have a fresh CI run pending; do not extend this earlier result to later commits:
- PHP lint: success.
- No `do_shortcode` / `add_shortcode` dependency in `sedrazavi-legal-core`: success.

This is static PHP quality evidence only. It is not proof of live WordPress, Elementor, accessibility, security or production readiness.
