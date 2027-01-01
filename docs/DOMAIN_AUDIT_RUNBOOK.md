# Case-domain inventory runbook

## Purpose

Run a redacted, read-only inventory before selecting a canonical case CPT or migrating records. The command does not update posts, postmeta, options, users, attachments, or files.

## Prerequisites

- Run on a secured staging clone, not a public/shared production shell.
- Use an authorized WordPress administrator account.
- Take and verify database and uploads/private-vault backups before any later migration work.
- Restrict shell output and report retention; counts can still reveal operational volume.

## Command

```bash
wp srlc domain audit --limit=10000
```

The JSON report includes:
- case record counts grouped by CPT and post status;
- a bounded index of numeric post IDs, post type/status, author ID, creation timestamp, metadata-key presence and parented-attachment counts (never titles or raw metadata values);
- a SHA-256 checksum of the exact redacted snapshot and an explicit completeness flag; use `--limit` up to 10000 and repeat the audit if the index is truncated;
- presence counts for known client, attorney, assistant, portal and case-number metadata aliases (values are never emitted);
- count of public Media Library attachments parented to known case CPTs;
- counts of option-backed Matter Portal records/documents/access-audit entries;
- registration/exposure/capability contracts for known case CPTs and the legacy service's declared canonical CPT, where loaded;
- presence/absence of the Legal Core ACL, private Vault and legacy theme service classes.

The report deliberately excludes case titles, body content, names, phone numbers, emails, raw metadata values, file paths and document contents.

## Related legacy media audit

```bash
wp srlc media audit --limit=500
```

This separate read-only command also checks known attachment relationship metadata and reports file integrity/hash information for bounded file sizes. Treat every listed Media Library association as potentially public until the host's actual web-server rules are verified.

## Safety and limitations

- Neither command chooses a canonical CPT or merges duplicate records.
- Neither command proves that backup restoration works.
- Neither command scans for malware, checks all third-party/custom-table references, inspects CDN caches, or validates Nginx/Apache/LiteSpeed deny rules.
- Option-backed records are counted, not emitted or modified.
- Run the inventory on each source site and retain a checksummed, access-controlled report for mapping review.
- Do not use the report alone as authorization to migrate, delete, detach or move files.
- Resolve duplicates only with firm/tenant scope and human review; never merge by case number alone.

## Next gate

Build a consumer/reference map and activation-permutation tests for Theme-only, Companion-only, Legal-Core-only and combined activation. Only after these pass should a versioned dry-run migration manifest be designed. Initial migration must be copy-first, idempotent, resumable and reversible, with source records retained.
