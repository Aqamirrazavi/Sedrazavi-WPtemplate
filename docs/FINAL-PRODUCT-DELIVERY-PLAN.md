# SedRazavi Lawyer Product — Delivery Plan & Acceptance Gates

**Target:** a client-installable Persian RTL-first WordPress legal practice product with an Elementor-editable marketing layer and a secure, Companion-owned legal operations core.

**Current delivery state:** implementation in progress on `feature/lawyer-productization`. PR #8 is intentionally draft. No production deployment or customer handoff is approved.

## Architecture rules

1. `sedrazavi-companion` is the single source of truth for cases, appointments, client identity, document metadata, permissions and audit events.
2. `sedrazavi-addons` and `elementor-addon-suite` are presentation/integration layers. They must not create competing legal records or bypass Companion authorization.
3. All client-facing REST routes enforce authentication and object-level authorization server-side. A nonce is CSRF protection, never authentication.
4. Confidential case CPTs remain non-public and excluded from search, feeds, archives and generic Elementor queries.
5. Document downloads remain disabled (HTTP 501) until private storage and actual file streaming are implemented and tested. Never expose private files from public uploads.
6. The product must fail closed when a required integration, schema or authorization service is unavailable.

## Delivery sequence

### Gate 0 — Build integrity and integration stability
- Fix PHP syntax, bootstrap order, missing dependencies and widget rendering failures.
- Separate real WordPress integration tests from isolated widget harnesses; add explicit WordPress function stubs only where the test is intentionally isolated.
- Verify activation/deactivation, clean install, plugin-without-Elementor behavior and theme-without-Elementor behavior.
- Exit: all PHP lint, package checks and WordPress runtime smoke tests pass on the same commit.

### Gate 1 — Canonical legal data and roles
- Companion owns canonical case and appointment schemas.
- Map legacy CPTs/meta keys into the canonical schema through an idempotent, dry-run-first migration with backups and rollback evidence.
- Audit roles/capabilities for lawyer, legal staff, client and administrator; remove broad generic capability grants from legal data paths.
- Exit: two-client IDOR tests, staff-scope tests, migration dry-run and repeat-run tests pass.

### Gate 2 — Authentication and client identity
- OTP challenge issuance, per-IP and per-phone throttling, resend cooldown, expiry, bounded attempts, hashed codes, atomic one-time consumption.
- Only after successful verification: create or resolve a single phone-bound account, issue a real WordPress session and REST nonce, and audit the event without logging the OTP.
- SMS delivery must report provider configuration/delivery failures honestly; no fake “sent” success.
- Exit: replay, race, brute-force, phone mismatch, duplicate identity, account-enumeration and session tests pass.

### Gate 3 — Intake and appointment lifecycle
- Replace option-array persistence and transient-only locking with indexed database tables and unique active-slot constraints.
- Validate slots against server-generated availability, timezone, office hours, holidays, buffers and staff assignment.
- Add staff status changes, cancellation, rescheduling, reminders and audit history.
- Exit: concurrent booking test proves exactly one active reservation per slot; cancelled slots can be safely reopened.

### Gate 4 — Matter portal and private document vault
- Complete client/lawyer portal with scoped queries, timelines, deadlines, messages and document metadata.
- Implement private storage outside public web root (or a verified private object-storage adapter), MIME/size validation, random storage keys, path confinement, authorization on every request, expiring single-use tokens and actual streamed bytes.
- Add document revocation, retention and audit trails.
- Exit: cross-client access, traversal, token replay, expiry, revocation and file-content tests pass. Until then downloads remain disabled.

### Gate 5 — Elementor-native experience and design system
- Add legal widgets for services, lawyer/team profiles, consultation booking, case portal, case timeline, secure document list and CTA.
- Widgets only call Companion APIs/shortcodes and never own legal data.
- All controls include responsive styling, RTL/LTR, keyboard/focus states, semantic markup and empty/error/loading states.
- Marketing pages remain fully editable with Elementor; critical portal flows retain server-side WordPress fallback.

### Gate 6 — Admin operations and customer setup
- Unified dashboard for intake triage, appointments, matters, assignments, audit, retention and system health.
- Setup wizard for office identity, timezone, practice areas, lawyers, notification/SMS provider and legal/privacy copy.
- No secrets committed to source; use WordPress options with capability checks and masked values.
- Exit: administrator and staff role walkthroughs pass on a clean install.

### Gate 7 — Release engineering and customer handoff
- Produce separately installable ZIPs for the lawyer theme, Companion and optional Elementor Addons, with dependency/version checks and rollback instructions.
- Include sample content only as clearly labeled demo data; no seeded real client data.
- Run clean WordPress installation, upgrade, rollback, multisite smoke tests, mobile/RTL browser QA, accessibility, performance and security regression suite.
- Publish checksums, changelog, setup guide, backup/restore guide and known limitations.
- Exit: all release gates pass and customer staging sign-off is recorded.

## Release-blocking defects already observed

- The Elementor news ticker widget depended on WordPress `absint()` in an isolated render harness; changed to bounded integer casting.
- The client portal widget used a login URL helper unavailable in the isolated harness and displayed fabricated sample metrics. It now has a safe login fallback, preserves the Universal Addon Suite CSS namespace and derives the visible case count from the scoped case query instead of hard-coded demo values.
- Appointment booking has moved from option-array storage and transient-only slot locks to a dedicated indexed table with a unique active-slot constraint, server-side slot allow-list validation, staff queue/status endpoints and a one-time legacy import. The database uniqueness constraint, rather than a transient, is the final concurrency guard.
- OTP verification previously only returned `verified: true`; it now consumes the challenge once using a unique WordPress option marker, resolves/creates a phone-bound client account and issues a WordPress session plus REST nonce. This is an implementation increment, not yet security-certified; a dedicated challenge table with atomic attempts/expiry, per-phone cooldown and full adversarial tests remain release gates.
- Matter document endpoints intentionally return HTTP 501 until private storage and actual streaming are available.

## Definition of done

The product is deliverable only when every release gate above has reproducible passing evidence on a clean staging installation, the installable packages are versioned and checksummed, no critical/high security issue remains open, and the customer has approved the staging walkthrough. A green PHP lint alone is not acceptance.
