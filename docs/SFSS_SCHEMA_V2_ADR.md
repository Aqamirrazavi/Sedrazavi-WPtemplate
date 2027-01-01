# ADR SFSS-002 — Complete Repository Coverage with Binary Assets and Generated Outputs

**Status:** Accepted design direction; schema v2 and implementation not yet built  
**Date:** 2027-01-01  
**Depends on:** SFSS JSONL v1 pilot, content-aware inventory

## Context

SFSS v1 has a working JSONL parser/packer/extractor and a successful nine-file pilot. However, v1 currently packs UTF-8 text files only. It cannot yet represent every tracked repository path in a complete, auditable way:
- binary images, fonts and media are excluded from v1 text packing;
- generated bundles and standalone theme mirrors are excluded from payload;
- the current inventory reports these classes, but does not yet encode their lifecycle in the master.

A full-project master must not silently omit any tracked path. It must account for every path exactly once, even when its bytes are generated or stored externally.

## Decision

Design **SFSS schema v2** with five explicit path-bearing record classes:

1. **file** — canonical UTF-8 source/config/docs/tests; bytes embedded in a deduplicated blob.
2. **asset** — approved binary/media/font asset; bytes embedded as a deduplicated blob when within limits, otherwise a signed external-asset reference with immutable object key, size, SHA-256, MIME, license, provenance and storage policy.
3. **generated** — generated output path; no duplicate payload. Record generator ID, generator script path, input paths and hashes, toolchain/lockfile reference, output mode, expected size and expected SHA-256.
4. **excluded** — tracked path intentionally omitted from payload, with an explicit policy ID, reason, owner and review evidence. It is not silently ignored.
5. **tombstone** — proposed removal only; never deletes during ordinary extraction.

Every tracked Git path must have exactly one disposition. Manifest totals must reconcile:
- tracked path count;
- canonical text file count;
- binary asset count;
- generated output count;
- external asset count;
- tombstone count;
- explicitly ignored paths with a reason and owner.

A path cannot appear in multiple classes.

### Excluded record contract
- repository-relative path;
- stable exclusion policy ID;
- reason and owning module;
- source revision and review evidence;
- optional size/hash metadata only when safe and useful.

Exclusions must be explicit, reviewed and time-bounded where possible. Secrets, credentials, customer data, licensed content without rights, unsupported special files and out-of-scope generated artifacts may be excluded only with a recorded reason. A blanket wildcard exclusion without a bounded owner-reviewed policy is prohibited.

## Asset record contract

Required:
- repository-relative path;
- MIME type validated against content sniffing and extension;
- byte length and SHA-256 of decoded bytes;
- owner;
- license identifier/status;
- provenance (original, project-created, licensed third-party, customer-provided, generated);
- storage mode (embedded or private-external);
- blob reference or immutable external asset ID.

Rules:
- no remote mutable URL as the sole asset locator;
- no unknown license silently accepted;
- customer/user-uploaded confidential data is prohibited from the source master;
- embedded assets obey per-blob and total master caps;
- external assets require immutable object IDs, private ACL, checksum verification and retention policy;
- SVG and HTML-like assets receive active-content review and sanitization policy;
- font license and attribution are recorded.

## Generated output record contract

Required:
- output path and owner;
- stable generator ID;
- generator script path, which must be a canonical file record;
- declared input paths and their hashes;
- lockfile/toolchain versions;
- output mode, expected size and expected SHA-256;
- deterministic-build flag and evidence reference.

Rules:
- the parser never executes generator commands;
- generator IDs resolve through a reviewed registry, not arbitrary shell strings;
- inputs must resolve to file or asset records;
- generated output paths are unique and cannot collide with canonical file or asset paths;
- after build, check-drift with include-generated compares output bytes/hash/mode;
- before build, missing generated output is reported as generated-pending, not silently treated as source loss;
- output hashes may change only when inputs, generator or toolchain revision changes and the manifest is regenerated/reviewed.

## Extraction and build lifecycle

1. Validate the entire v2 master and every record before writes.
2. Extract canonical files and embedded assets into a fresh staging tree.
3. Promote atomically using no-replace semantics.
4. Resolve external assets only through a trusted asset provider and verified immutable IDs; otherwise extraction is BLOCKED.
5. Run the approved build graph separately.
6. Generate declared outputs.
7. Run drift check with generated verification enabled.
8. Reconcile all path dispositions against the Git inventory.
9. Preserve the original Git checkout and rollback until the new tree is accepted.

## Security and size controls

- Strict path normalization, no traversal, no symlink following, no overwrite.
- Content hash and signed manifest authenticity remain distinct controls.
- HMAC/signature key management applies to external asset manifests and package artifacts.
- Asset provenance and license are data, not executable commands.
- Secrets, credentials, private keys, personal data and legal case content are never embedded.
- All caps are measured before allocation and enforced while streaming.
- External asset provider unavailable or hash mismatch means fail closed.

## Migration gates

Schema v2 must not be implemented by simply widening the v1 parser. It needs:
1. versioned JSONL schema and exact record-key allowlists;
2. path-disposition reconciliation tests;
3. binary content/MIME sniffing and asset-license registry;
4. generated-output graph and deterministic build verification;
5. external asset security contract;
6. pack → validate → extract → build → generated drift pilot;
7. fuzz, crash, disk-full, symlink and concurrency tests;
8. independent security review.

## Non-goals

- replacing Git history or code review;
- running arbitrary generator commands from the master;
- silently excluding files that are difficult to classify;
- embedding production secrets or customer/legal data;
- deleting generated files or legacy files during migration.

## Acceptance

Schema v2 is accepted only when every tracked path has exactly one reviewed disposition and a representative pilot proves byte/hash reconciliation for text and binary assets plus deterministic regeneration of generated outputs.
