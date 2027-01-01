# Case Domain Unification & Reversible Migration Plan

**Status:** Discovery findings recorded; migration is blocked pending a production-safe inventory.

## Confirmed finding

Two confidential case models coexist:

- Theme: `SedRazavi_Case_Data_Service`, CPT `sedrazavi_case`.
- Standalone Legal Core: CPT `sr_legal_case`, protected by `SRLC_Access_Control`.

They have separate CPT registration owners, capability namespaces, access/query enforcement and partially overlapping metadata contracts. The theme compatibility lists do not make `sr_legal_case` part of its canonical service. Core ACL is explicitly scoped to `sr_legal_case`.

## Current contract differences

| Domain | Theme | Legal Core |
|---|---|---|
| CPT | `sedrazavi_case` | `sr_legal_case` |
| Staff capabilities | `sedrazavi_manage_cases`, `sedrazavi_view_cases`, `sedrazavi_*cases` | `sr_legal_manage_all_cases`, `edit_sr_legal_cases` |
| Client identity | `_sedrazavi_client_user_id`, `_client_user_id`, portal ID | `_srlc_client_user_id` plus legacy fallback |
| Attorney identity | `_sedrazavi_assigned_lawyer_id` | `_srlc_assigned_attorney_id` plus legacy fallback |
| Assistant identity | No canonical field confirmed | `_srlc_assistant_user_id` |
| Authorization | Theme service helpers | Core map_meta_cap, query filters and object checks |

## Mandatory read-only inventory

Before deciding canonical storage or migrating any customer data, inventory on a secured staging clone:

1. Counts by CPT/status for `sedrazavi_case`, `sr_legal_case`, `case`, `arbitration_case`, `sedrazavi_dashboard`.
2. IDs, author, timestamps and status; never log sensitive titles or body content.
3. Presence counts for all client, attorney, assistant, case-number and portal metadata aliases.
4. Duplicate candidates using case number plus firm/tenant scope; never merge by case number alone.
5. Attachment and vault relations, file presence, size, SHA-256 and public exposure risk.
6. Role slugs and capabilities across theme/plugin activation permutations.
7. References in options, usermeta, custom tables, REST, cron jobs and external integrations.
8. Orphaned user references, malformed IDs and conflicting ownership assignments.

Inventory must be access-controlled, redacted, timestamped and checksummed.

## Canonicalization gate

Do not choose a CPT solely by age or slug. Compare standalone operation, theme graceful degradation, existing customer data, API consumers, capability semantics, vault linkage, portability and backwards compatibility.

Preferred architecture: one portable domain service contract and one ownership/capability policy. Legacy CPTs remain behind explicit adapters during a bounded migration window. The exact canonical storage CPT remains undecided until the inventory and consumer-reference map are complete.

## Reversible migration protocol

1. Verify restorable database, uploads and private-vault backups with checksums.
2. Generate dry-run inventory and checksummed mapping manifest.
3. Manually resolve duplicates/conflicts.
4. Create versioned migration ledger (source/destination IDs and types, version, timestamps, outcome).
5. Copy/transform in bounded batches; preserve source identifiers.
6. Normalize metadata using an allowlist; never infer access from post_author alone.
7. Rebuild and verify least-privilege capabilities.
8. Rebind vault records only after case mapping; verify hashes before/after.
9. Run full authorization matrix and cross-tenant negative tests.
10. Switch reads via feature flag; retain reversible legacy adapters.
11. Verify counts, metadata, access outcomes, file hashes and workflows.
12. Roll back by disabling the read switch and restoring mappings; do not delete source records in initial migration.
13. Retire legacy writes only after a measured observation period.
14. Delete legacy records/files only in a separate approved maintenance window.

## Required acceptance tests

- Theme only, Core only, both active, and activation/deactivation permutations.
- No duplicate CPT owner or conflicting rewrite/query behavior.
- Anonymous, unrelated/assigned client, attorney, assistant, secretary, paralegal, senior attorney and administrator matrix.
- Explicit, mixed, `any`, empty post_type, admin list, REST and export query isolation.
- Deny generic `edit_posts`, nonce-only, forged metadata, stale IDs and `suppress_filters` bypasses.
- Idempotent dry-run/re-run, failure injection, resume and rollback.
- Vault reference/hash stability.
- Site A → Site B identity preservation and default-deny access.


## Security update — signed portal document delivery

The legacy Matter Portal's signed-download route is now constrained to the canonical private Legal Core vault:

- Numeric document IDs must resolve to a private `sr_legal_document` record.
- The document's `_srlc_case_id` must equal the exact case post ID resolved for the matter.
- The user identity embedded in the HMAC token is re-authorized through the Legal Core case ACL at download time.
- The portal route hands the response to the vault's integrity-checked stream handler; it does not return a success message in place of file bytes.
- Public Media Library attachment IDs and unlisted document identifiers are rejected.
- The vault still validates stored filename, size and SHA-256 before streaming, with private/no-store and nosniff headers.

Regression coverage is included in `tests/test-legal-access-control.php` and `scripts/test-legal-core-runtime.php`. These checks do not migrate legacy public attachments; the read-only media audit and a separately approved migration remain mandatory.


## Evidence boundary

Current CI validates selected standalone Core behavior on WordPress 6.8, PHP 8.2, MySQL 8.0 and Elementor Free. It does not validate customer-site inventories, all theme consumers, third-party plugins, real host rules, malware scanning, backup restoration or full cross-site migration.

**Safe next action:** continue read-only discovery and contract tests. No production data migration or file movement until every gate above is satisfied.

## Discovery update — 2026-12-28

### Confirmed implementation-level conflicts

The following were verified directly against the current branch source:

1. Both copies of `SedRazavi_Case_Data_Service` declare `CANONICAL_CPT = 'sedrazavi_case'`; the class is duplicated in the theme and Companion plugin.
2. Legal Core independently registers `sr_legal_case` and its `SRLC_Access_Control` maps object capabilities and query isolation specifically for that slug.
3. The theme case-management bootstrap calls `register_canonical_case_cpt()` when the service class is loaded; its fallback path separately registers `sedrazavi_case`. This is not a single CPT ownership model.
4. The legacy service includes `sr_legal_case` in compatibility/read lists and recognizes Legal Core assignment metadata, but that adapter does not change the declared canonical CPT and is not proof that all consumers use the same policy.
5. The Matter Portal exposes additional matter/document/audit storage through option-backed records (`sedrazavi_legal_matters_records`, `sedrazavi_legal_matter_documents`, `sedrazavi_matter_access_audit`). These records and their consumers must be included in the domain inventory; CPT-only migration would be incomplete.
6. Existing Legal Core runtime tests verify its own `sr_legal_case` boundary. They do not yet establish equivalent end-to-end isolation for every legacy CPT, option-backed matter, theme-only activation, Companion-only activation or mixed activation order.

### Decision

No canonical CPT is selected in this update. In particular, changing the legacy service constant or moving records now would risk splitting writes from reads and bypassing an incomplete consumer map. The next engineering slice is a read-only ownership/consumer registry and an activation-permutation test matrix, followed by a versioned dry-run inventory command. Production migration remains prohibited until backup/restore and rollback are proven.

### CI evidence refreshed

On commit `e95ff63cfb311f191e526fb2fa334c15c14bf5a0`, the following GitHub Actions runs completed successfully:

- WordPress Runtime: https://github.com/Aqamirrazavi/Sedrazavi-WPtemplate/actions/runs/52305390548
- Productization: https://github.com/Aqamirrazavi/Sedrazavi-WPtemplate/actions/runs/52305390558
- Build & Package: https://github.com/Aqamirrazavi/Sedrazavi-WPtemplate/actions/runs/52305390503
- PHP Quality: successful run `52305379377`

The Productization clean WordPress + Elementor job also completed its widget/template runtime, OAuth/PKCE, OTP, updater and package-install checks. These are CI-environment results, not evidence of a customer-site migration or production host validation.


## Migration ledger foundation — 2027-01-01

The standalone Legal Core now provisions three site-scoped bookkeeping tables on plugin activation:

- `srlc_migration_batches`: batch identity, source/destination site fingerprints, dry-run flag, manifest checksum, status and resumable cursor token.
- `srlc_migration_ledger`: idempotent source-to-destination entity mapping, source/destination checksums, bounded status/attempt tracking and machine-readable error codes.
- `srlc_migration_events`: append-only status/event history with actor ID and an optional checksum of separately retained redacted details.

The schema deliberately excludes case titles, body content, contact details, raw metadata and file paths. Its current public interface is limited to:

```bash
wp srlc migration ledger init
wp srlc migration ledger status
```

**Safety boundary:** this is schema groundwork only. There is no command or API to copy, update, delete, detach or move a case or file. A real migration executor remains disabled until source inventory, consumer mapping, verified database/uploads/private-vault backup restoration, per-entity checksums, authorization parity, and rollback rehearsals pass. The initial migration must be copy-first, idempotent, resumable and preserve source records.
