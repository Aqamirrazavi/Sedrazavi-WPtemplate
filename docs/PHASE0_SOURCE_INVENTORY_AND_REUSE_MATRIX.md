# SedRazavi Phase 0 — Source Inventory & Reuse / Extend / New Matrix

**Branch:** `feature/sedrazavi-platform-foundation`  
**Baseline inspected:** `main` at repository commit `c345ac4da38484fe481e76cfeb3199e8e559eb2e`  
**Purpose:** Record verified source locations and initial code-level findings before implementation.  
**Status vocabulary:** `FOUND` means the source file/class exists; it does not mean production behavior is verified.

---

## 1. Executive result

The repository already contains substantial functionality that overlaps the proposed platform:
- a WordPress theme with REST endpoints, OTP routes, a client portal, dashboard, security helpers, setup wizard, and theme-side demo importer;
- a Designer Core plugin with auth guard, auto-provisioning, CPT registration, database installer, local fonts, settings sync, and Theme Builder bridge;
- Elementor Addon Suite with a capability registry, widget registry, template importer, package manager, package installer/exporter, dependency resolver, manifest validator, and archive validator;
- Companion modules for admin dashboard, audit logging, diagnostics, email, modern comments, notifications, library catalog/install/rollback, and a frontend cockpit.

Therefore the correct strategy is **integrate and harden**, not create new parallel systems. This inventory is an initial source-level pass; bootstrap order, every route, every capability, database migrations, and runtime behavior still require full review.

## 2. Verified source inventory

### 2.1 WordPress theme

Directory: `wordpress-theme/inc/`

| File | Verified responsibility / initial classification |
|---|---|
| `rest-api.php` | Existing REST routes, including email OTP send/verify and legal-domain endpoints. **EXTEND/REFACTOR**; do not create a second OTP route family. |
| `wp-rest-auth.php` | REST authentication helpers. **REUSE/REFACTOR**; check compatibility with general member identity and legal portal separation. |
| `class-sedrazavi-client-portal.php` | Existing legal/client portal. **PRESERVE DOMAIN BOUNDARY**; do not turn it into the general member portal without separating data and policies. |
| `class-sedrazavi-dashboard.php`, `dashboard.php` | Existing dashboard surfaces. **AUDIT/REUSE** only for theme/legal-specific workflows. |
| `class-sedrazavi-security.php`, `security.php` | Existing security helpers. **AUDIT/REUSE**; consolidate overlapping checks after call-site inventory. |
| `class-setup-wizard.php`, `setup.php` | Existing theme setup flow. **EXTEND** for dependency status and explicit plugin/theme installation actions after checking current implementation. |
| `class-demo-importer.php` | Theme-side demo import path. **RECONCILE** with Companion demo importer; select one canonical service and keep adapters only. |
| `class-realtime-notifications.php` | Existing theme notification implementation. **RECONCILE** with Companion notification router. |
| `class-cloud-catalog.php` | Existing cloud catalog. **COMPARE** with Companion library engine and Elementor package registry before deciding canonical catalog. |
| `class-sedrazavi-elementor.php`, `elementor-widgets.php` | Elementor integration and widget glue. **REUSE** where still canonical. |
| `user-roles.php` | Existing role registration. **AUDIT** for role collisions and legal-domain role scope. |
| `class-sedrazavi-updater.php` | Theme updater. **KEEP SEPARATE** from plugin installer; do not conflate update and package import. |

### 2.2 Designer Core plugin

Verified directory: `sedrazavi-designer-core/inc/`

| File | Initial classification |
|---|---|
| `auth-guard.php` | **REUSE/AUDIT** as an existing guard; map all call sites and avoid duplicate auth logic. |
| `auto-provisioning.php` | **AUDIT** for account creation/provisioning overlap with OTP and registration. |
| `custom-post-types.php` | **REUSE/EXTEND** after enumerating all CPT slugs and comparing with theme/Companion CPTs. |
| `database-installer.php` | **REUSE/EXTEND** for versioned schema migrations; avoid tables being created on every request. |
| `local-font-loader.php` | **REUSE** for local font loading; later connect to Font Studio/catalog. |
| `settings-sync.php` | **REUSE** for Elementor/theme settings synchronization. |
| `theme-builder-bridge.php` | **REUSE** for Theme Builder compatibility. |
| `lead-manager.php` | **KEEP DOMAIN-SCOPED** unless a general CRM module is explicitly specified. |

The plugin also has its own `templates/`, `widgets/`, and `assets/` directories. Template/widget counts and overlaps with Addon Suite must be reconciled from actual manifests; do not assume the two libraries are identical.

### 2.3 Elementor Addon Suite

Verified directory: `elementor-addon-suite/includes/`

| File | Initial classification |
|---|---|
| `class-capability-registry.php` | Existing capability registry for Elementor/ecosystem features. **REUSE**, but distinguish feature entitlements from user authorization capabilities. |
| `class-sovereign-widgets-registry.php` | Existing widget/CPT/block catalog. **REUSE** as a source adapter for Asset Catalog. |
| `class-template-importer.php` | Existing packaged Elementor JSON importer, widget dependency validation, Pro fallback, media relinking. **EXTEND** for external/user JSON only after input validation and ownership controls. |
| `class-package-manager.php` | Existing REST package manager for list/export/preflight/import/rollback. **EXTEND**; current routes use `manage_options`, so this is administrator-only, not a member-facing import API. |
| `class-admin-settings.php` | Existing settings UI. **AUDIT** before adding admin screens. |
| `class-asset-manifest.php` | Existing asset enqueue manifest. **REUSE** for admin/editor/frontend assets. |

Verified packaging directory: `elementor-addon-suite/includes/packaging/`

- `class-package-exporter.php`: standalone/custom package export and checksums. **REUSE/EXTEND**.
- `class-package-installer.php`: package preflight, ZIP archive import, dependency checks, template/widget integration, rollback support. **REUSE/EXTEND**.
- `class-archive-security-validator.php`: ZIP security validation. **REUSE**, then add adversarial archive tests and ensure all import paths call it.
- `class-package-manifest-validator.php`: manifest validation. **REUSE/EXTEND**.
- `class-dependency-resolver.php`: dependency resolution. **REUSE**.
- `class-package-registry.php`: package catalog. **REUSE** and reconcile with other catalogs.

### 2.4 Companion plugin

Verified directory: `sedrazavi-companion/includes/`

| File | Verified responsibility / initial classification |
|---|---|
| `class-admin-dashboard.php` | Existing admin dashboard/settings surface. **REUSE/AUDIT**; avoid second admin console shell. |
| `class-audit-logger.php` | Existing `sr_audit_logs` table, audit writer and admin REST route. **REUSE/HARDEN**; not yet a complete activity/API telemetry system. |
| `class-diagnostic.php` | Existing health diagnostics/autofix routes. **REUSE/EXTEND**; protect destructive fixes with confirmation and audit. |
| `class-email-engine.php` | Existing branded transactional email wrapper. **REUSE** as mail transport adapter after delivery/error handling review. |
| `class-modern-comments.php` | Existing public comments/reviews REST and AJAX endpoints. **HARDEN**; review moderation, spam, authorization and vote integrity. |
| `class-notification-router.php` | Existing notification table, admin routes and outgoing webhook. **REFACTOR** for per-user delivery/read state and webhook safety. |
| `class-sedrazavi-library-engine.php` | **Canonical existing library engine location** (not a root-level Elementor class). Provides public catalog, admin-only preview/install/rollback, checksum verification and audit hook. **REUSE/EXTEND**; reconcile catalog with cloud catalog and package registry. |
| `class-demo-importer.php` | Existing Companion demo import. **RECONCILE** with theme-side importer and package installer. |
| `class-frontend-cockpit.php` | Existing frontend management cockpit. **AUDIT/REUSE** for user portal foundations, but do not assume it already implements a general member workspace. |
| `class-dynamic-client-dashboard.php`, `class-legal-matter-portal.php` | Existing domain/client portal modules. **PRESERVE LEGAL SCOPE**. |
| `class-sedrazavi-diagnostics-doctor.php` | Existing diagnostics. **RECONCILE** with `class-diagnostic.php` to avoid duplicate health systems. |
| `class-soft98-download-box.php` | Existing download-box integration. **AUDIT** as a possible source adapter, not a universal URL resolver. |
| `class-snapelement-catalog.php` | Existing catalog integration. **RECONCILE** with canonical catalog and licensing/provenance model. |

## 3. Concrete code-level findings requiring remediation

These are observations from inspected source, not runtime exploit claims. Confirm with focused tests before changing behavior.

### F0-01 — Email OTP can return success without authenticating an unknown user
File: `wordpress-theme/inc/rest-api.php`, `handle_email_otp_verify()`.

The code verifies the OTP, deletes its transient, then looks up the user by email. If no WordPress user exists, it sets a client-shaped response but does not create a WordPress user and does not call `wp_set_auth_cookie()`. The endpoint can therefore return `success=true` without a corresponding authenticated WordPress session.

**Required decision/fix:** define explicit login-vs-registration behavior. For registration, create a user only after policy checks and verification, then establish a real WP session. For login-only, unknown accounts must not receive an authenticated-looking success. Keep response behavior resistant to account enumeration.

### F0-02 — OTP send ignores mail delivery failure and uses a fallback salt
File: `wordpress-theme/inc/rest-api.php`, `handle_email_otp_send()`.

Observed:
- OTP is generated with `wp_rand()`;
- hash salt falls back to a hard-coded string if `AUTH_SALT` is unavailable;
- `wp_mail()` return value is suppressed/ignored;
- OTP lifetime is currently 120 seconds;
- transient keys are based on normalized email.

**Required fix:** use cryptographically secure randomness (`random_int` with safe fallback policy), fail closed if secure secret configuration is unavailable, use a purpose-bound challenge ID and HMAC/hash, verify mail queue/send outcome, prevent resend/replay races, and apply rate limits by IP/email/challenge. Do not expose whether an account exists.

### F0-03 — Public REST comments are auto-approved
File: `sedrazavi-companion/includes/class-modern-comments.php`.

Observed:
- public GET and POST comment routes use `__return_true`;
- POST inserts with `comment_approved => 1`;
- no visible route-level rate limiting in this class;
- input checks are minimal and rating range is not constrained here.

**Required fix:** use WordPress discussion/moderation policy or an explicit moderation queue, validate public post eligibility and field bounds, add anti-spam/rate limiting, and audit moderation. Do not require authentication for public comments unless product policy says so, but do not auto-publish untrusted comments by default.

### F0-04 — Helpful vote endpoint lacks visible request integrity and abuse controls
File: `sedrazavi-companion/includes/class-modern-comments.php`, `ajax_vote_helpful()`.

Observed: the handler increments a comment meta counter from a submitted comment ID without a visible nonce check, authentication, per-user deduplication, or rate limit.

**Required fix:** validate comment existence/status, enforce nonce/CSRF protection, rate limit, deduplicate votes (user or privacy-preserving visitor key), and prevent counter races using atomic updates.

### F0-05 — Notification routes are admin-global, not user-scoped
File: `sedrazavi-companion/includes/class-notification-router.php`.

Observed:
- list/mark-read REST routes require `manage_options`;
- retrieval selects notifications globally;
- unread count is global;
- dispatch stores `get_current_user_id() ?: 0`.

**Required fix:** implement actor/recipient targeting, separate system/admin announcements from user notifications, and scope list/count/mark-read to current user or explicit privileged filters. Audit admin access to other users' notifications.

### F0-06 — Audit logger stores raw details and IP, with narrow coverage
File: `sedrazavi-companion/includes/class-audit-logger.php`.

Observed:
- table stores IP and arbitrary JSON details;
- logger accepts details without a central redaction/allowlist layer;
- automatic coverage shown is critical option updates;
- REST log access is `manage_options` only.

**Required fix:** introduce event schema, field allowlist/redaction, privacy classification, retention/cleanup, request correlation ID, actor/object/outcome fields, pagination/filtering, and export permissions. Never log OTPs, passwords, cookies, authorization headers, or full request bodies.

### F0-07 — Library and package operations are administrator-only
Files:
- `sedrazavi-companion/includes/class-sedrazavi-library-engine.php`
- `elementor-addon-suite/includes/class-package-manager.php`

Observed: catalog discovery is public; preview/install/rollback and package manager routes use `manage_options`.

**Required fix:** keep privileged system package installation administrator-only. Add separate member-scoped endpoints for user asset upload/import/export with `sr_*` capabilities and object ownership. Do not weaken existing admin routes to make them user-facing.

### F0-08 — Multiple catalogs/importers/notification systems overlap
Observed sources:
- Theme: `class-cloud-catalog.php`, `class-demo-importer.php`, `class-realtime-notifications.php`;
- Companion: `class-sedrazavi-library-engine.php`, `class-demo-importer.php`, `class-notification-router.php`, `class-snapelement-catalog.php`;
- Elementor: package registry/manager/installer/exporter and template importer.

**Required fix:** choose canonical services and implement thin adapters. Do not delete old implementations until all call sites, data migrations, and compatibility paths are mapped.

### F0-09 — Archive validator coverage must be traced across all ingestion paths
Existing ZIP validator and installer are present. Verify every route, AJAX handler, admin form, and import path invokes the same validator before extraction. Add adversarial tests for ZIP Slip, symlinks, nested archives, Zip Bomb, excessive file count, oversized expansion, duplicate paths, malformed ZIP and cleanup on failure.

### F0-10 — Browser-assisted downloader is not established by the inspected sources
Existing download box and cloud catalog do not establish a secure, general browser automation worker. Treat browser-assisted downloads as a new separately deployed service behind an explicit job contract. Do not attempt to bypass authentication, CAPTCHA, paywalls, DRM or access controls.

## 4. Reuse / extend / new decision matrix

| Capability | Decision | Canonical candidate |
|---|---|---|
| General identity | EXTEND | WordPress users + refactored OTP/auth service |
| Legal client identity/portal | PRESERVE | existing legal portal modules |
| Capability/feature registry | REUSE WITH SEPARATION | Elementor Capability Registry + new user authorization policy |
| Admin dashboard shell | REUSE/CONSOLIDATE | Companion Admin Dashboard + existing cockpit components |
| User portal | EXTEND/NEW GENERAL MEMBER SURFACE | Companion Frontend Cockpit after scope audit; keep legal portal separate |
| Asset catalog | CONSOLIDATE | Companion Library Engine + package/widget registries via adapters |
| Elementor JSON importer | EXTEND | Template Importer |
| WordPress ZIP installer | REUSE/EXTEND | Package Manager + Package Installer + Archive Validator |
| Site package export | REUSE/EXTEND | Package Exporter |
| Demo import | CONSOLIDATE | select one canonical importer; adapters for legacy paths |
| Audit events | EXTEND | Companion Audit Logger |
| API/query performance monitor | NEW MODULE | privacy-aware telemetry, opt-in sampling |
| Notifications | REFACTOR | Companion Notification Router; reconcile theme real-time notifications |
| Public comments | HARDEN | Companion Modern Comments |
| Ticketing/support | NEW MODULE unless another canonical implementation is found | dedicated ticket tables/service |
| Direct URL resolver | NEW MODULE | isolated download service with SSRF defenses |
| Provider adapters | NEW MODULE | documented provider APIs/authorized links |
| Browser worker | NEW SEPARATE SERVICE | isolated ephemeral browser sessions |
| RAR extraction | OPTIONAL CAPABILITY | server extractor or isolated processing service |
| Theme dependency setup tab | EXTEND | Theme Setup Wizard |
| Live preview | EXTEND/NEW ADAPTER | Elementor render service + isolated preview surface |

## 5. Required next audit tasks

1. Read plugin bootstrap files and enumerate exactly which classes are instantiated, load order, and duplicate hooks.
2. Enumerate every REST route with HTTP method, permission callback, nonce policy, owner check, and data sensitivity.
3. Enumerate CPTs/taxonomies across theme, Designer Core, Companion and Addon Suite; identify duplicate slugs and ownership.
4. Compare theme-side and Companion-side demo importers and notification services method-by-method.
5. Audit the complete OTP route registration, SMS OTP, user provisioning, cookie/session behavior, and mail engine.
6. Audit all comment and review handlers, including AJAX vote handlers and public/private visibility.
7. Trace archive validation from every upload/URL/import endpoint to extraction.
8. Trace all package installation and theme setup screens, including filesystem credentials and capability checks.
9. Inspect existing test scripts and add regression tests for F0-01 through F0-09.
10. Record unavailable PHP/WordPress/Elementor runtime tests as BLOCKED, not VERIFIED.

## 6. Implementation gate

No new production PHP module should be added until tasks 1–8 establish canonical bootstrap and service ownership. The first code implementation should address identity/session correctness and authorization boundaries, then harden comments/notifications/audit, then add user-facing import and download jobs.

This inventory is intentionally conservative. A class or file being present does not prove that it is instantiated, complete, secure, or runtime-verified.


## 7. Remediation work now committed on this feature branch

The following source changes have been committed after the initial inventory. They are **code changes awaiting CI and runtime verification**, not a claim of production verification.

| Area | File | Change |
|---|---|---|
| Email OTP | `wordpress-theme/inc/rest-api.php` | `random_int`, purpose-bound HMAC, fail-closed secret requirement, checked `wp_mail` result, no authenticated success for unknown accounts, privileged capability guard, development-only mock header. |
| Comments | `sedrazavi-companion/includes/class-modern-comments.php` | WordPress moderation-aware comment insertion, public/published post checks, rating/content validation, request throttling, nonce and duplicate-vote controls, public comment listing restricted to published posts. |
| Notifications | `sedrazavi-companion/includes/class-notification-router.php` | Authenticated routes, owner-scoped list/read operations for non-admins, HTTPS-only webhook with configured secret and safe HTTP API, reduced personal data in booking/link notifications. |
| Audit | `sedrazavi-companion/includes/class-audit-logger.php` | Recursive removal of credential-like keys from event details and no new raw client IP persistence. |
| Regression tests | `scripts/test-platform-security-hardening.cjs`, `package.json` | Static source invariants added as `test:platform-security` and appended to `test:all`. |

### Remaining caveats after these changes

1. The OTP route remains a legal-site login endpoint. A separate, explicit registration/provisioning flow and a general SedRazavi member identity surface are still required; this change intentionally does not create new WordPress users from an OTP login.
2. The OTP implementation still uses transients keyed by normalized email. Atomic challenge storage and race-safe one-time consumption should be introduced before high-volume use.
3. The existing rate limiter is transient-based and may not be atomic under concurrent requests. Production abuse resistance needs a persistent/atomic limiter or edge protection.
4. Helpful-vote deduplication uses a privacy-preserving hash of IP plus comment ID. A stronger signed visitor identity or authenticated per-user unique vote table is preferable.
5. Notification recipient semantics are not yet a complete user-notification model. Existing dispatch records the current actor as `user_id`; explicit recipient IDs, event audiences, and system/admin notification types remain to be designed.
6. Existing audit rows are not retroactively scrubbed by the code change. Retention and migration/cleanup policy must be decided before enabling broader audit collection.
7. Static regression checks do not prove PHP syntax/runtime correctness or WordPress behavior. The latest GitHub Actions run must complete, and live WP/Elementor E2E tests remain mandatory.


## 8. Latest CI evidence

- Workflow run: `47709136940`
- Tested head: `8b108d3a25c62f2d8a66ce2afa7f43a7aedcc912`
- Result: **success**
- Passed: TypeScript check, React/web build, theme/plugin integrity, standalone theme conversion/cockpit sync, ZIP packaging, complete test suite including `test-platform-security-hardening.cjs`.
- The PR-only checksum comparison is intentionally deferred because the committed v31 checksum manifest describes the published release, while this job rebuilds candidate packages. Published checksum verification remains a protected-branch/release gate.
- Live WordPress + WP-CLI E2E was not executed; it requires a separate workflow dispatch with `run_live_e2e=true`.

**Interpretation:** static/build/test suite passed for this branch head. This does not prove live WordPress authentication cookies, mail delivery, database migrations, REST permissions, or Elementor editor behavior in a running installation.


## 9. Runtime verification promoted into pull-request CI

The live WordPress + MariaDB + WP-CLI E2E job now runs automatically on every pull request, rather than relying only on a manually dispatched workflow. Manual opt-in remains available for other refs through `workflow_dispatch.run_live_e2e`.

A new `scripts/test-email-otp-live.php` integration test is invoked inside the disposable WordPress E2E stack. It exercises the actual theme REST handler and WordPress user/session APIs, with the mail transport intercepted only inside the isolated test process. Assertions cover:
- Existing subscriber: successful mail dispatch, six-digit challenge, successful authentication and correct current user.
- Replay: the same challenge cannot authenticate twice.
- Unknown account: a delivered challenge must not provision or authenticate a missing account.
- Administrator: email OTP alone must not authenticate a privileged account.
- Mail transport failure: no successful challenge is issued when `wp_mail` reports failure.

The integration script is not a production mail test; it verifies application behavior while replacing only the external mail transport in the disposable test environment. CI must pass this job before runtime behavior is considered verified.
