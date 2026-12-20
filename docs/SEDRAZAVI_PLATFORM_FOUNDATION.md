# SedRazavi Platform Foundation — Architecture & Delivery Specification

**Status:** Proposed implementation baseline  
**Branch:** `feature/sedrazavi-platform-foundation`  
**Scope:** Theme + Core Plugin + Elementor + user/admin portals + asset/import/download platform  
**Principle:** Functional first, minimal UI. Reuse existing services; do not create parallel importers, identity systems, registries, or dashboards.

---

## 1. Product definition

SedRazavi is a WordPress/Elementor website production platform. Users must be able to discover, preview, combine, edit, import, export, and manage widgets, templates, website kits, themes, plugins, fonts, icons, and code assets. They must be able to assemble real WordPress/Elementor websites and transfer them as installable packages.

The product has four principal experiences:

1. **Public library:** searchable assets, documentation, previews, ratings, comments, and downloads.
2. **User portal:** identity, projects, personal assets, downloads/import jobs, notifications, support, and security settings.
3. **Admin console:** users/roles, assets/reviews, activity, API and job monitoring, comments/tickets, security audit, and system health.
4. **WordPress administration integration:** theme setup/dependency tabs and native plugin/theme installation workflows.

The existing ecosystem remains the foundation. New modules must integrate with the existing Elementor Template Importer, Package Exporter/Manager, Client Portal, REST authentication, Demo Importer, Asset Manifest, and plugin lifecycle code where appropriate.

## 2. Architectural boundaries

### 2.1 Theme

The theme owns:
- public presentation and responsive layouts;
- theme-specific templates, navigation, and visual settings;
- admin setup screens that explain required/recommended plugins and expose installation actions;
- graceful dependency notices when Core is absent.

The theme must not own identity, asset storage, permission decisions, import processing, download resolution, audit logs, or package compilation. It must not silently install or activate plugins.

### 2.2 Core plugin

The Core plugin owns:
- service registration and API contracts;
- identity integration with WordPress users and sessions;
- role/capability registration and object-level authorization;
- user workspaces and projects;
- asset catalog and metadata;
- import/download job orchestration;
- preview orchestration;
- notifications, comments, moderation, and support;
- activity/audit events and operational telemetry.

### 2.3 Elementor Addon Suite

The Elementor Addon Suite owns Elementor-specific capabilities:
- native widgets and widget registration;
- template parsing and Elementor library insertion;
- Elementor kit compatibility and dependency checks;
- Elementor preview rendering;
- widget/template package metadata and export adapters.

It must not duplicate the global asset catalog or general user identity system.

### 2.4 Processing services

Long-running or risky workloads must not run inside a normal front-end PHP request:
- browser-assisted downloads;
- large archive extraction;
- malware scanning;
- preview screenshot generation;
- package compilation for large projects.

Initially, use WordPress background jobs/Action Scheduler if already available and appropriate. A separate worker service can be introduced behind a stable job contract. The UI must remain functional if the worker is unavailable and clearly report a blocked job.

## 3. Identity, registration, and authentication

### 3.1 Account model

Use WordPress users as the canonical identity store. Do not create a parallel user table. Extend the user with verified-email state, preferences, and security metadata using controlled user meta or dedicated tables where query volume justifies it.

Account states:
- pending_email_verification
- active
- suspended
- deletion_requested
- deleted/anonymized (subject to retention/legal requirements)

### 3.2 Email OTP flow

1. User submits email.
2. Normalize and validate address.
3. Apply rate limits by IP, normalized email, and challenge/session.
4. Create cryptographically secure six-digit OTP.
5. Store only a keyed hash/HMAC of the OTP, expiry, attempt counter, purpose, and challenge identifier.
6. Send through configured mail transport; do not report success if delivery could not be queued.
7. Verify with constant-time comparison.
8. Enforce expiry, one-time use, attempt ceiling, resend cooldown, and invalidation of prior challenge.
9. Create or retrieve WordPress user according to explicit registration policy.
10. Establish a real WordPress session using WordPress authentication APIs and rotate session identifiers.
11. Record a sanitized security event; never log OTP values or session tokens.

Recommended initial policy: 6-digit OTP, 3-minute expiry (configurable), max 5 verification attempts, resend cooldown 60 seconds, and progressive IP/email throttling. These are starting defaults to tune after abuse testing, not universal guarantees.

Unknown-email behavior must be consistent with registration policy while avoiding account enumeration. Separate login, registration, email-change verification, and password-reset purposes; a code issued for one purpose must not authorize another.

Admin, technical, and privileged accounts must require a stronger second factor (TOTP or passkey) in addition to email verification. Email OTP alone is not sufficient for high-privilege access.

### 3.3 Existing code integration

Audit and refactor the existing email/SMS OTP routes rather than adding a second OTP implementation. In particular:
- ensure successful email verification results in a real authenticated WordPress session;
- do not return a success-shaped response for an unknown user without a defined registration flow;
- check mail queue/send failure;
- disable mock-header authentication in production builds/configuration;
- do not expose OTPs, auth tokens, cookies, or raw secrets in logs;
- separate legal-client portal authentication from general SedRazavi member authentication.

## 4. Authorization: RBAC + capabilities + ownership

Use WordPress capabilities as the enforcement substrate, with a SedRazavi capability registry and object-level policy checks. Roles are bundles of capabilities, not the security boundary by themselves.

Suggested starter roles:
- super_admin (network/site governance; not an ordinary assignable role);
- administrator;
- technical_admin;
- asset_manager;
- moderator;
- support_agent;
- developer;
- contributor;
- member;
- guest (unauthenticated public access only).

Capabilities (initial namespace):
- sr_dashboard_view
- sr_users_view, sr_users_manage, sr_roles_manage
- sr_assets_view, sr_assets_upload, sr_assets_edit_own, sr_assets_edit_any, sr_assets_approve, sr_assets_publish, sr_assets_delete_own, sr_assets_delete_any
- sr_projects_create, sr_projects_manage_own, sr_projects_manage_any, sr_projects_export
- sr_import_create, sr_import_manage_own, sr_import_manage_any
- sr_download_create, sr_download_manage
- sr_comments_create, sr_comments_moderate
- sr_tickets_create, sr_tickets_manage_own, sr_tickets_manage_all, sr_tickets_assign
- sr_activity_view_own, sr_activity_view_all
- sr_technical_logs_view, sr_technical_logs_export
- sr_system_settings_manage
- sr_plugins_install, sr_plugins_activate, sr_themes_install, sr_themes_activate

Every REST route and mutation must check authentication, capability, nonce/CSRF where applicable, and object ownership. Hiding a control in the UI is not authorization. Deny by default. Never accept role, user ID, ownership, or capability claims from request headers or client-controlled payloads.

Provide a role editor for authorized administrators. Prevent self-escalation, privilege escalation by lower roles, and removal/demotion of the last active administrator. Role changes require an audit event.

## 5. Admin Console

Minimal, file-explorer-like navigation; avoid decorative dashboard clutter. Main modules:

1. Overview / system health
2. Users & Roles
3. Assets & Review Queue
4. Projects & Kits
5. Activity Monitor
6. API & Request Monitor
7. Database/Performance Diagnostics
8. Import & Download Jobs
9. Comments & Moderation
10. Support Tickets
11. Security & Audit
12. Notifications
13. Integrations & Dependencies
14. System Settings

### Overview metrics

Show only measured data: users, active users, projects, assets awaiting review, import/download success/failure, job queue depth, storage use, mail transport status, worker status, REST error rates, and recent critical events. Every metric must drill into a filtered list.

### User detail

A user profile should show account status, verified email state, roles/capabilities, projects, assets, imports, downloads, comments, tickets, active sessions, and sanitized security events. Never show passwords, OTPs, session cookies, API secrets, or private content without an explicit permission and purpose.

### Activity monitor

Record meaningful events rather than every click. Events include registration/login/logout, asset view/save/upload/publish, project create/update/export, import/download lifecycle, comment/ticket actions, role changes, plugin installation, permission denials, and security events.

Each event should contain:
- event_id, event_type, occurred_at;
- actor_user_id (nullable for guests/system);
- object_type/object_id;
- request_id/correlation_id;
- outcome and safe reason code;
- minimal context JSON with schema/version;
- privacy classification and retention class.

Do not store full request/response bodies by default. Redact email where not needed, IP according to privacy policy, authorization headers, cookies, OTPs, tokens, passwords, payment data, and private content. Provide retention controls and authorized export.

### API monitor

Capture route, method, request ID, actor, response status, duration, payload byte counts, authz outcome, and safe error code. Do not log secrets or full bodies by default. Sample successful high-volume endpoints if necessary; always capture security failures and server errors subject to privacy controls.

### Database diagnostics

Production monitoring should prioritize aggregate query count, slow-query duration, request correlation, and sanitized query fingerprints. Raw SQL with interpolated values must not be exposed in the ordinary admin UI. A restricted technical mode may show normalized SQL templates with parameters redacted. Avoid enabling expensive global query collection on every production request.

### Background job monitor

Track job ID/type, state, progress, attempts, created/started/finished timestamps, safe error, retry/cancel controls, and associated user/object. Never expose server paths or stack traces to ordinary members.

## 6. User Portal

Do not force members into wp-admin. Provide a front-end portal with:
- overview;
- profile and verified email;
- projects and project versions;
- personal assets and publication status;
- saved/favorite assets;
- import/download history and job status;
- notifications;
- comments and replies;
- support tickets;
- active sessions and security settings;
- data export and account deletion request.

Asset visibility states:
- private;
- unlisted (access-controlled share token, revocable and expiring);
- public;
- pending_review;
- rejected (with reason);
- archived.

Private/unlisted assets must be served through authorization-checked download endpoints, not guessable public upload URLs.

## 7. Comments, moderation, and support

Keep four separate concepts:
1. public asset/article comments;
2. moderation reports;
3. private support tickets;
4. optional private message threads.

Comment states: pending, approved, spam, rejected, trash. Support ticket fields: ticket ID, category, priority, status, assigned agent, requester, messages, internal notes, attachments, and immutable status history.

Do not use public WordPress comments for confidential support conversations. Attachments require file-type/size checks, private storage, and authorization on every read. Moderators must not automatically receive access to private projects or tickets unrelated to their duties.

## 8. Asset Catalog and preview

The global catalog is the canonical index for templates, widgets, kits, themes, plugins, fonts, icons, code snippets, and media. Reuse existing CPTs and registries after a complete inventory; do not create duplicate post types if equivalents exist.

Each asset record should support:
- stable asset UUID and type;
- title, slug, description, author/owner;
- visibility and review status;
- source format and storage reference;
- version and compatibility range;
- dependencies and optional dependencies;
- checksum and provenance;
- preview references;
- categories/tags;
- created/updated/published timestamps;
- license/source attribution metadata;
- moderation state.

Preview tiers:
1. static thumbnail/screenshot for fast browsing;
2. responsive full-page preview for templates and kits;
3. live Elementor render for trusted, validated assets;
4. isolated/quarantined preview for untrusted third-party code (do not execute untrusted PHP or arbitrary plugin code on the production site).

For widgets, provide a sample page with controlled demo data and desktop/tablet/mobile viewport switching. For kits, preview all included pages and global settings. Preview must use the same source asset/version and dependency resolution as import.

## 9. Import Center and package type detection

Supported inputs:
- raw Elementor JSON;
- Elementor Kit ZIP;
- generic ZIP containing multiple JSON files;
- WordPress plugin ZIP;
- WordPress theme ZIP;
- widget plugin ZIP;
- CSS/JS/HTML code assets (quarantine and review);
- SVG and font files;
- RAR/RAR5 only when a supported server-side extractor is installed, otherwise report unsupported and request ZIP conversion.

A package detector must classify before execution. Never install a plugin/theme ZIP as a template, and never insert arbitrary JSON as a plugin.

Import pipeline:
1. create job and bind actor/ownership;
2. receive upload or authorized source URL;
3. validate size/type and compute hash;
4. quarantine original;
5. inspect archive metadata without execution;
6. enforce entry count, path, expanded-size, compression-ratio, symlink and nesting limits;
7. safely extract to a non-public temporary directory;
8. detect JSON, Elementor kit manifest, plugin/theme package structure, fonts, SVG, and media;
9. parse metadata and dependency manifest;
10. run security scanning and policy checks;
11. create preview;
12. show selectable import plan and conflicts;
13. import transactionally where possible;
14. record result and provide rollback/recovery instructions;
15. delete temporary data according to retention policy.

For JSON, validate schema and Elementor structure before insertion. For nested ZIPs, impose recursion depth and total expanded-size limits.

## 10. Download Resolver and browser-assisted acquisition

Implement a resolver with explicit modes:

- direct HTTP(S) download;
- bounded redirect following;
- official provider adapters (using documented APIs/authorized share mechanisms);
- user-assisted browser handoff for pages requiring interaction.

### SSRF protections

For every URL and every redirect:
- allow only HTTP/HTTPS;
- resolve DNS and reject loopback, private, link-local, multicast, reserved, and cloud metadata ranges;
- revalidate every redirect target and DNS resolution;
- defend against DNS rebinding and IPv4/IPv6 bypasses;
- block nonstandard ports unless explicitly allowlisted;
- cap redirects, response size, duration, and concurrency;
- validate final content type and file signature;
- never forward WordPress cookies, admin authorization, or internal headers to external hosts.

Do not bypass CAPTCHA, paywalls, DRM, authentication, provider rate limits, or access controls. If a source requires a login, the user must authenticate directly in an approved browser session or upload a file they are authorized to use. Do not collect third-party account passwords in WordPress.

### Browser worker

A browser worker is a separate, restricted service, not a PHP page with unrestricted browser access. It must use ephemeral isolated sessions, explicit domain allowlists or user-approved destinations, no access to internal networks, no shared cookies across users, download size/time limits, and audit records. User confirmation is required before a consequential download or account-authenticated action. If no safe provider adapter or browser worker exists, mark the job as requiring manual download/upload rather than pretending it completed.

### Job states

queued, resolving, awaiting_user, downloading, validating, extracting, analyzing, ready_for_review, importing, completed, failed, cancelled, expired.

Provide retry/cancel, bounded retry count, exponential backoff, progress, safe error messages, and cleanup of temporary files.

## 11. WordPress theme/plugin installation and Elementor integration

The theme may expose a setup/dependencies tab in wp-admin. It can:
- show required/recommended plugins and versions;
- detect installed/active state;
- show Install and Activate actions to authorized administrators;
- show compatibility and failure messages;
- link to documentation and retry safely.

Use WordPress Plugin/Theme Installer APIs and filesystem credentials/permissions. Require appropriate capabilities (e.g. install_plugins, activate_plugins, install_themes, switch_themes) and nonce checks. Never auto-install/activate silently. Theme must remain operational when Core is missing; dependent features should show a clear notice.

Separate workflows:
- Elementor Asset Importer: JSON, Elementor kits, widgets and assets;
- WordPress Plugin/Theme Installer: install plugin/theme packages;
- Site Package Installer: orchestrate a declared site manifest and selected components.

Site package manifest must declare plugin/theme requirements, Elementor/Pro requirements, assets, templates, global settings, CPT definitions, and migration steps. Show a preflight plan and backup/rollback warning before applying. Never silently overwrite an existing active theme or plugin.

## 12. Data storage

Use CPTs for user-facing, searchable, publishable entities when appropriate. Use dedicated tables for high-volume operational data. Do not force event logs, queue rows, OTP challenges, or API metrics into postmeta.

Candidate tables (subject to schema audit):
- sr_activity_events
- sr_api_request_metrics
- sr_job_queue
- sr_job_logs
- sr_otp_challenges
- sr_user_notifications
- sr_asset_versions
- sr_asset_dependencies
- sr_support_tickets
- sr_ticket_messages
- sr_permission_audit

Use WordPress users as canonical identity. Use existing asset/project CPTs where present. Every table needs indexes, schema versioning, uninstall/retention policy, multisite decision, and migration tests. Avoid storing duplicate data that can be derived from canonical WordPress records.

## 13. Existing repository reuse map

Initial file-level evidence (must be revalidated before code changes):
- `wordpress-theme/inc/rest-api.php`: existing REST endpoints and OTP-related routes; audit and refactor rather than duplicate.
- `wordpress-theme/inc/wp-rest-auth.php`: existing REST auth helpers; unify general member and legal portal boundaries.
- `wordpress-theme/inc/class-sedrazavi-client-portal.php`: existing client portal; preserve legal-domain separation while adding general member portal.
- `sedrazavi-companion/includes/class-demo-importer.php`: existing demo import orchestration; reuse compatible preflight/import services.
- `elementor-addon-suite/includes/class-template-importer.php`: packaged Elementor template import, widget dependency checks, Pro fallback, media relinking.
- `elementor-addon-suite/includes/packaging/class-package-exporter.php`: existing standalone/custom package export and checksums.
- `elementor-addon-suite/includes/class-asset-manifest.php`: asset enqueue/manifest infrastructure.
- `elementor-addon-suite/includes/class-plugin.php`: widget and plugin lifecycle integration.

Do not assume unverified paths/classes exist. The repository audit found that some previously guessed paths (e.g. a root-level class-library-engine.php or generic class-package-manager.php) do not exist at those exact locations. Locate canonical classes through actual includes/bootstrap files before editing.

Known technical concerns to verify:
- email OTP success path must create/authenticate a real WordPress user/session under explicit registration policy;
- mock-header auth must be impossible in production;
- package exporter currently derives a widget PHP filename from the widget slug in one path; use the authoritative widget map to avoid filename drift;
- template importer currently reads packaged template directories; arbitrary user ZIP ingestion is a distinct feature;
- do not label PHP/WordPress/Elementor runtime behavior VERIFIED without executing it in a real supported environment.

## 14. Delivery phases

### Phase 0 — Repository inventory and safety baseline
- inventory actual CPTs, REST routes, auth flows, capabilities, admin pages, importer/exporter classes, plugin install helpers, dependencies, and test scripts;
- produce a reuse/extend/new matrix with exact file paths;
- identify overlapping/duplicate implementations;
- establish branch and rollback plan.

### Phase 1 — Identity and authorization
- refactor OTP lifecycle and session establishment;
- establish capability registry and object-level policies;
- separate legal portal identities/data boundaries from general members;
- add tests for enumeration, brute force, replay, expiry, privilege escalation, IDOR, and session invalidation.

### Phase 2 — Admin and user portal foundation
- admin navigation and overview;
- user directory and role editor;
- member portal shell;
- notifications and session management;
- accessible responsive RTL/LTR UI.

### Phase 3 — Asset catalog and preview
- canonical asset schema and adapters;
- asset browser and permissions;
- static and live Elementor preview;
- moderation/review states.

### Phase 4 — Import and download pipeline
- raw JSON and ZIP first;
- safe archive extraction and package detection;
- import job queue and progress;
- plugin/theme installer integration;
- provider adapters;
- RAR only when extractor is available;
- browser worker as separately deployed optional service.

### Phase 5 — Site Builder and package orchestration
- create project from kit/blank;
- select pages/components;
- resolve dependencies;
- preview and apply to WordPress;
- export portable site package.

### Phase 6 — Monitoring, community, and support
- activity/audit center;
- API and job monitoring;
- privacy-aware database diagnostics;
- comments, reports, ticketing and moderation.

### Phase 7 — Advanced services
- browser-assisted worker;
- Font/Icon/Code Studio;
- Website Scanner;
- advanced team/workspace capabilities.

## 15. Acceptance tests

Release gates must include:
1. new user registration and email verification create a valid WordPress session;
2. OTP expires, is one-time, is rate-limited, and cannot be replayed;
3. unknown account behavior does not leak account existence;
4. a member cannot read or mutate another member's private project/asset;
5. role changes are audited and cannot grant self-escalation;
6. moderator cannot access unrelated private tickets/projects;
7. admin can filter activity by actor, event, object, date, and outcome;
8. API monitor redacts credentials and private payloads;
9. slow-query diagnostics do not expose interpolated secrets;
10. ZIP traversal, symlink escape, zip bomb, oversized and nested archives are rejected safely;
11. a ZIP with multiple valid Elementor JSON files yields separate selectable assets;
12. plugin/theme ZIPs are classified and routed to the correct installer;
13. SSRF tests reject private/internal/metadata targets and unsafe redirects;
14. a browser job cannot reach internal networks or reuse another user's cookies;
15. failed import jobs preserve source files in quarantine according to retention policy and do not partially publish assets;
16. site package preflight identifies missing/incompatible dependencies before changes;
17. plugin/theme installation requires proper WordPress capabilities and explicit user action;
18. legal client portal records remain inaccessible to general members;
19. all key flows work in RTL/LTR and mobile/desktop layouts;
20. live PHP/WordPress/Elementor E2E tests pass before any module is marked VERIFIED.

## 16. Non-goals and safety boundaries

- No bypass of CAPTCHA, paywall, DRM, provider authentication, or access controls.
- No scraping or download of content the user is not authorized to access.
- No execution of arbitrary PHP/JS from imported archives on the production site.
- No silent plugin/theme installation or activation.
- No storage/logging of passwords, OTPs, session cookies, or API secrets.
- No claims of live runtime verification based only on static tests.
- No duplicate identity, asset catalog, template importer, or package manager where an existing canonical service can be extended.

## 17. Definition of done

A module is complete only when:
- code is integrated into the canonical source tree;
- permissions and ownership checks are enforced server-side;
- migrations and uninstall/retention behavior are defined;
- automated tests cover success, failure, abuse, and rollback paths;
- UI supports RTL/LTR and responsive layouts;
- documentation and operational recovery steps are updated;
- relevant live WordPress/Elementor tests pass, or the remaining runtime block is explicitly recorded.

