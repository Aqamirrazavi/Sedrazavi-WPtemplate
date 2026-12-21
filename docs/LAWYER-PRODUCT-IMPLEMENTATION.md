# Lawyer product implementation — phase 1

Branch: `feature/lawyer-productization`

## Delivered in this increment
- Rebuilt the standalone lawyer theme's visual foundation with responsive RTL/LTR layout tokens, semantic navigation, keyboard-accessible mobile menu, skip link, reduced-motion support, cards, CTA, page headers, content and archive layouts.
- Replaced corporate Elementor fallback with the legal-specific template slug `template-home-lawyer`.
- Added an accessible native homepage with legal service areas and editable page content; Elementor-authored pages continue to render through the normal WordPress content pipeline.
- Added dedicated single, page and archive templates, theme supports, navigation locations, custom logo and asset enqueueing.

## Important limitations
- This is a source-code implementation increment, not a verified customer-ready release.
- The legal data model, OTP session issuance, object-level document authorization, transactional booking, migration safety and legal intelligence evidence model require separate implementation and runtime tests.
- Existing companion modules are not silently replaced. The next increment must consolidate legal data ownership and run compatibility tests before retiring duplicate Addons behavior.
- Elementor Pro theme builder locations remain optional; the native theme works as a fallback. The homepage's Elementor library fallback is opt-in and only resolves the legal slug.

## Release checklist
1. PHP lint on all theme and plugin PHP files.
2. Install/activate on a clean WordPress staging site with Elementor Free; repeat with Pro.
3. Verify the theme's front page, page, single, archive, menus, custom logo, 404 and search.
4. Verify RTL and LTR, keyboard-only navigation, screen reader landmarks, reduced motion and all target viewport widths.
5. Verify no private legal record is queried or rendered by public templates.
6. Complete companion security/data migrations and run REST authorization, OTP replay/brute-force, cross-client access, document download, booking concurrency, privacy export/erase and backup/restore tests.
7. Do not deploy to production until all acceptance checks pass.


## Phase 2 — scoped case retrieval hardening
- Centralized front-end case-list query construction through `SedRazavi_Case_Data_Service::build_scoped_case_query_args()`.
- Non-privileged query constraints now include canonical and legacy client identifiers, assigned lawyer identifiers, and the client portal identifier.
- Caller-supplied query arguments can no longer replace the non-privileged ownership predicate; the existing per-record `can_user_access_case()` check remains mandatory as defense in depth.
- This is a targeted authorization improvement, not a complete security certification. The OTP flow still does not establish a WordPress authenticated session, and booking storage/locking and document-vault controls remain release blockers.


## Phase 3 — document-vault fail-closed hardening
- Disabled download-token issuance and the secure-file endpoint with HTTP 501 until a real private-storage adapter and byte-streaming implementation are installed. The previous endpoint could report successful authorization without actually delivering a file; that behavior is no longer presented as a working download.
- An empty document manifest is no longer treated as proof that an arbitrary document identifier belongs to a matter. A document must have an explicit binding (or a verified attachment-parent relationship).
- This is a security containment measure, not delivery of a completed document vault. Production acceptance still requires private storage outside public uploads, MIME and path validation, reauthorization, expiry/revocation, one-time token consumption, streaming headers, audit events and cross-client tests.


## Phase 4 — durable legal intake and abuse controls
- Added a dedicated indexed `wp_sedrazavi_legal_intake` table for consultation intake records, with unique reference codes and indexes for client phone, workflow status, creation date and retention expiry.
- Added a database-backed atomic rate-limit ledger. Public intake and appointment writes now use an atomic upsert counter instead of race-prone transient read/modify/write sequences. Public writes fail closed if the rate-limit schema is unavailable.
- Added an idempotent migration from the legacy `sedrazavi_legal_intake_records` option. The legacy option is retained during this implementation phase as a migration fallback; it must be reviewed and purged after staging reconciliation and backup verification.
- Switched intake submission, staff triage listing and status/assignment updates to indexed SQL operations rather than rewriting a serialized options array.
- Moved WordPress privacy export/erasure and the retention purge to the new intake/appointment tables. The privacy callbacks resolve the user's verified `_sedrazavi_phone` meta; an email address is never compared directly to a phone number.
- Remaining acceptance work: staging migration rehearsal with duplicate and malformed legacy rows, DB failure injection, simultaneous rate-limit requests, privacy export/erasure checks, and confirmation of the applicable legal retention schedule before production.


## Phase 5 — OTP role boundary and runtime regression coverage
- Restricted the public phone OTP login path to client-oriented WordPress roles (`sr_client`, `subscriber`, `customer`). Existing administrator, lawyer, editor and other staff/privileged identities are denied before a WordPress session is established; the existing one-time challenge consumption remains in force.
- Added a disposable WordPress E2E regression case that creates a privileged test identity, verifies that its phone OTP cannot establish a client session, and deletes the test identity afterward.
- Added live WordPress checks for the legal intake schema, durable submission, staff triage retrieval, status/assignment persistence, atomic rate-limit exhaustion, available slot retrieval, booking persistence and duplicate-slot rejection.
- Corrected the Elementor test harness to mock WordPress transient functions and to compare imported template counts against the actual package manifest rather than stale hard-coded counts.
- Corrected the package-installer harness to mock the full plugin activation API; its partial mock previously collided with WordPress's real `plugin.php` declarations.
- Updated the WordPress runtime suite to activate and request the actual `sedrazavi-lawyer-theme` directory, instead of a retired theme folder name.
- PHP syntax/package integrity checks have passed on recent runs. The latest runtime suite must pass after the harness corrections before this increment can be accepted.


## Phase 6 — native Elementor authoring adapters
- Added a dedicated Companion-owned Elementor category, `اجزای حقوقی SedRazavi`.
- Added native `sedrazavi_legal_services` widget controls for section title and service cards, delegating the final output to the same escaped canonical services shortcode.
- Added native `sedrazavi_case_portal` widget with an editable heading; case data still flows through the canonical per-object authorization service.
- Added PHP lint coverage and a WordPress runtime assertion for both widget registrations.
- Elementor remains optional: the secured shortcodes continue to work in Gutenberg, the classic editor and Elementor's Shortcode widget when Elementor is absent or disabled.

## Phase 7 — Digits role-escalation boundary
- Removed the blanket rule that added the legal-client role to every non-administrator who authenticated through Digits. That behavior could grant client capabilities to lawyers, editors and other staff identities.
- Digits now preserves existing client roles, rejects accounts carrying any non-client role, and grants a dedicated client role only to subscriber/customer/client-only identities.
- Added a disposable WordPress runtime regression check for both sides of the boundary: administrator remains staff-only, while a subscriber can receive the dedicated client role.
- This change narrows role assignment; it does not certify the entire OTP/SMS subsystem. Phone/IP throttling, atomic challenge-attempt updates, provider delivery confirmation, generic anti-enumeration responses and concurrent replay tests remain required before production.

## Phase 8 — explicit case ownership and Elementor namespace safety
- Removed WordPress post authorship as a standalone authorization grant for confidential legal cases. Access now requires privileged legal staff or an explicit client binding / assigned-lawyer relationship; this avoids treating a content author as a legal case participant.
- Added live regression coverage proving author-only access is denied while explicit assigned-lawyer and client bindings are accepted.
- Qualified WordPress global translation, escaping and URL helpers explicitly in the namespaced Before/After Elementor widget to avoid namespace-resolution failures in isolated runtime checks.
- Added the modified widget to PHP syntax validation. Full runtime acceptance remains pending; the test must be rerun against this commit before the release gate can be marked green.

## Phase 9 — OTP delivery, abuse controls and appointment lifecycle
- Added a dedicated indexed Addons rate-limit table with atomic upsert counters. OTP send is limited by caller IP and normalized phone; verification is limited by caller IP and token hash. Missing limiter schema/database errors fail closed.
- The OTP send endpoint now requires an explicit SMS delivery result. The Companion SMS adapter checks provider credentials, transport errors and HTTP 2xx responses; unknown providers and unconfirmed Digits delegation are rejected instead of being reported as successful delivery.
- The legacy `/sms/send-otp` and `/sms/verify-otp` compatibility routes now delegate to the canonical client OTP/session flow rather than maintaining a weaker parallel five-digit OTP store that did not authenticate the user.
- Added staff-controlled appointment rescheduling. Cancelled appointments can be reactivated at a valid future slot; the unique active-slot database constraint remains the concurrency guard.
- Added disposable runtime regression coverage for rate-limit thresholds, missing SMS credentials, mocked 2xx provider acceptance, appointment cancellation/rescheduling and duplicate active-slot rejection.
- This increment does not constitute SMS provider certification: live credentials, real provider account configuration, delivery receipts, resend UX, phone ownership review and concurrent stress tests remain staging acceptance items.
## Phase 10 — Elementor runtime namespace hardening
- Audited the legal-facing Elementor widgets loaded by the runtime verifier: news ticker, client portal, SpotPlayer course, Before/After and floating CTA.
- Qualified WordPress global escaping, URL, current-user, shortcode, permalink and title helpers so PHP namespace resolution cannot accidentally look for them inside the Elementor widget namespace.
- Added the SpotPlayer course and floating CTA widgets to the PHP integrity workflow; all five audited widgets are now covered.
- The previous runtime failures identified namespace-resolution fatals in SpotPlayer, Before/After and floating CTA widgets. Their call sites are now corrected, but the runtime gate must be rerun on the current head before this fix can be accepted.
- The private document vault remains intentionally unavailable (HTTP 501). No claim of a working private file backend or production readiness is made.
## Phase 11 — private document vault adapter
- Added a Companion-owned private-storage service with indexed document metadata and one-time download-token tables.
- The adapter accepts only verified PDF/JPEG/PNG uploads up to 20 MiB, generates opaque storage keys, stores file bytes outside the public WordPress root, applies restrictive file/directory permissions, and records a SHA-256 digest.
- Vault setup is explicit: define `SEDRAZAVI_PRIVATE_VAULT_DIR` in `wp-config.php` as an absolute writable directory outside `ABSPATH` (for example `/var/lib/sedrazavi-private-vault`). The adapter fails closed if the path is absent, inside the web root, or not writable. Do not point it at `wp-content/uploads`.
- Added staff-only REST routes: `POST /wp-json/sedrazavi/v1/matters/upload-document` with `matter_id` and multipart `file`, and `POST /wp-json/sedrazavi/v1/matters/revoke-document` to revoke a document and invalidate outstanding tokens.
- Download-token issuance now requires an authenticated user with access to the matter. Tokens are random, stored hashed, bound to the issuing user, expire after five minutes, are atomically consumed once, and the generated browser URL includes the WordPress REST nonce. The stream endpoint rechecks matter authorization, file existence, MIME and SHA-256 before sending bytes.
- Only documents present in the private vault are exposed in the client portal. Legacy attachment metadata and potentially public uploads URLs are intentionally hidden until the underlying bytes are migrated into the off-webroot vault.
- Added runtime coverage for schema creation, missing-path fail-closed behavior, explicit off-webroot path validation, path-traversal rejection, user binding, one-time consumption, replay rejection and revocation of outstanding tokens. File upload/stream acceptance still requires staging tests with a real off-webroot directory and browser session.
- Before production: provision the private directory with ownership for the PHP worker and mode 0700; back it up separately from public media; define the constant in protected configuration; test restore, disk exhaustion, upload size/MIME rejection, cross-client IDOR, revocation and streaming headers.
## Phase 12 — matter portal ownership and private-post retrieval
- Removed the legacy fallback that inferred a matter's client identity from `post_author`. Missing explicit client/assigned-lawyer bindings now fail closed instead of silently exposing a private case to its author.
- Changed the internal matter loader to retrieve eligible confidential CPT IDs with a prepared SQL query, then load each post and apply the canonical per-object authorization check before returning any matter data. This avoids WordPress's current-user private-post query filtering from hiding legitimately assigned matters while preserving the object-level access boundary.
- Added WordPress runtime regression checks against the actual matter portal endpoint: author-only access is denied, explicit assigned-lawyer access succeeds, and explicit client binding succeeds.
- No public endpoint returns the unfiltered matter collection; every response path continues to apply the matter-level authorization check.
## Phase 13 — E2E environment compatibility
- The runtime suite successfully passed the offline Phase 1, Phase 6 and Phase 2 harnesses, including instantiation, controls and render smoke checks for all 31 Elementor widgets.
- The subsequent live WordPress bootstrap exposed an environment mismatch: the test image was WordPress 6.7.2 while the current Elementor package requires WordPress 6.8 or newer. This was a test-stack compatibility failure, not an application PHP fatal.
- Updated the isolated Docker test image to WordPress 6.8 (PHP 8.2), aligned with Elementor's published minimum, and moved the WP-CLI cache to a writable `/tmp` directory.
- The runtime suite must complete again on this updated stack. This does not authorize upgrading any customer production WordPress site automatically.
## Phase 14 — Companion duplicate class-load guard
- The WordPress runtime verifier exposed a fatal duplicate declaration of `SedRazavi_Demo_Importer` during Companion activation.
- Wrapped the importer class declaration in a non-autoloading `class_exists` guard so an alternate/legacy include path cannot redeclare the class.
- Added a disposable runtime regression that deliberately includes the importer file again and asserts the class remains available without a fatal error.
- Added the importer file to targeted PHP lint coverage. The next full runtime run must pass beyond plugin activation before the guard is accepted.
## Phase 15 — canonical OTP send path regression
- The live OTP E2E run exposed a real ordering bug: the per-phone rate-limit key referenced `$phone` before request parameters were normalized.
- The send handler now parses and normalizes the phone first, consumes the source/IP bucket, validates the Iranian number, and then consumes the per-phone bucket using the normalized value.
- Updated the OTP E2E fixture to simulate provider-confirmed delivery through the canonical `sedrazavi_send_sms_result` filter. The fixture captures the test code without sending a real SMS or returning the code in the REST response.
- The full runtime suite must be rerun to verify challenge issuance, successful session creation, replay rejection and privileged-account denial.
## Phase 16 — E2E kit build command hardening
- The previous full runtime reached the custom Elementor kit build after successful OTP integration checks, then failed parsing an inline `wp eval` namespace with an extra backslash.
- Corrected the namespace and extracted the build operation to `scripts/build-e2e-custom-kit.php`, invoked with `wp eval-file` instead of shell-embedded PHP.
- Added the new PHP script to the PHP syntax/integrity gate. This makes future namespace and syntax errors fail in the fast lint job before the WordPress stack boots.
- The updated full WordPress runtime must still pass the custom-kit build, package hydration, REST confidentiality checks and the final legal intake/booking regression step.


## Phase 17 — legal theme completion and repository discoverability
- Removed the unrelated corporate-template lookup from the generic index fallback. The legal front page remains owned by `front-page.php`, while index now renders a standard paginated WordPress loop.
- Added native 404 and search-result templates, plus a dedicated public `service` detail template. Private case records are intentionally not given public single/archive templates.
- Added Elementor Theme Builder location fallbacks for single and archive views; native templates remain available when Elementor Pro locations are absent.
- Added a non-blocking administrator readiness notice for the Companion and Addons plugins. It reports missing/inactive dependencies and offers activation links for already-installed plugins; it never downloads or activates code automatically.
- Added the standalone theme installation/acceptance guide and linked the legal theme, Companion, Addons and implementation audit from the repository root README.
- Extended the legal product CI PHP lint list to cover the new fallback templates.
- Acceptance remains conditional on the new CI run and external staging gates: real SMS delivery, off-webroot private storage, backups/restores, visual browser QA, accessibility and cross-client authorization testing. No production-ready claim is made by this source increment.


## Phase 18 — CMS-managed legal services on the homepage
- The native homepage now loads up to six published public `service` entries from the legal plugin, including featured images, excerpts and detail links.
- When the legal service post type is unavailable or has no published entries, the homepage retains a safe, escaped native fallback so the presentation theme remains usable without plugins.
- Public service pages remain separate from confidential case records; no private case post type is queried by the homepage.
- The homepage PHP template is included in the PHP syntax gate. Runtime and visual acceptance for populated service content remains part of the next CI/staging run.


## Phase 20 — legal portal token and audit hardening
- Legacy HMAC client-session tokens now require a numeric WordPress user identity, a well-formed 10–12 digit issue timestamp, and an age window that rejects future-issued tokens (allowing only 60 seconds of clock skew) and tokens older than 24 hours.
- Matter access audit records now use keyed HMAC-SHA256 for the IP digest rather than an unkeyed MD5 digest.
- Private document ownership remains fail-closed: a document must be present in the private-vault ledger, an explicit matter document manifest, or an attachment whose parent matches the matter. An empty manifest is not proof of ownership.
- Added regression assertions for the HMAC time window, fail-closed document binding and keyed audit digest. The checks are run in the legal product workflow.
- Current evidence: [run 50906572233](https://github.com/Aqamirrazavi/Sedrazavi-WPtemplate/actions/runs/50906572233) passed PHP lint, platform security static checks, clean WordPress runtime, legal intake/triage/booking tests, Elementor catalog checks and package artifact creation.
