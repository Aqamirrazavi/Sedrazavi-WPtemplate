# SFSS Prototype Status — 2027-01-01

## Current state

**Status:** Prototype implemented; not production-ready; full source migration not authorized.

### Implemented
- Formal JSONL v1 contract: 'docs/SFSS_SCHEMA.md'.
- Validator, deterministic packer and safe extractor: 'scripts/sfss/sfss.py'.
- Regression tests: 'scripts/sfss/test_sfss.py'.
- Dedicated CI: '.github/workflows/sfss-quality.yml'.
- Baseline Git tree inventory: 'artifacts/sfss/baseline-inventory.json'.
- Human-readable baseline report: 'docs/SFSS_BASELINE_INVENTORY.md'.
- Content-aware redacted audit: 'docs/SFSS_CONTENT_AWARE_AUDIT_2027-01-01.md'.
- Explicit small pilot allowlist: 'scripts/sfss/pilot-manifest.json'.

### CLI
- 'python scripts/sfss/sfss.py pack --root /repo --manifest /repo/sfss-pack-manifest.json --output /repo/SINGLE_SOURCE_OF_TRUTH.jsonl'
- 'python scripts/sfss/sfss.py validate MASTER.jsonl'
- 'python scripts/sfss/sfss.py extract MASTER.jsonl --root /path/to/new-target' — dry-run by default.
- 'python scripts/sfss/sfss.py extract MASTER.jsonl --root /path/to/new-target --apply' — writes only to a new target directory.
- 'python scripts/sfss/sfss.py check-drift MASTER.jsonl --root /path/to/extracted-tree'

### Security behavior
- Strict UTF-8 JSONL, BOM/CRLF/blank or malformed record rejection.
- Duplicate JSON key rejection and exact key allowlists.
- Manifest stream digest, record counts, Base64 validation, decoded byte counts and SHA-256 verification.
- Path traversal, absolute path, drive, backslash, control character, Unicode normalization, reserved Windows name and case-fold collision checks.
- Duplicate path, file/directory prefix collision, missing/unreferenced blob, unresolved dependency and live/tombstone conflict checks.
- Only regular files and modes 0644/0755.
- Dry-run default; target must not exist; no overwrite/delete.
- Fresh staging directory, exclusive file creation, O_NOFOLLOW where available, post-write hash checks and Linux renameat2(RENAME_NOREPLACE) promotion.
- Drift check detects changed/missing/extra files and symlink ancestors.
- If atomic no-replace promotion is unavailable, extraction fails closed.

## Verification evidence

On PR run '53185709913' for the SFSS workflow:
- SFSS Source Master Quality: **SUCCESS**.
- Python compile and CLI help: PASS.
- **24 unit/security tests: PASS**.
- Real repository pilot: 9 files, 9 unique blobs, 72,735 decoded bytes; JSONL output 102,297 bytes; SHA-256 '83ed7c9682af64a02e492143ba1057239f12b96866cca36c47637413070c05ef'.
- validate: 9 files/9 blobs; extract: PASS; drift: clean with no issues.
- Content-aware inventory: 1,473 tracked files, 0 scan errors, 0 high-confidence secret-pattern findings (not proof of absence).
- PHP Quality run '53185709888': SUCCESS.
- Legal Core runtime run '53185709909' and Productization run '53185709998' were cancelled by later commits; newer head runs must be checked separately.

This is a full pack → validate → extract → drift round-trip for a small real repository slice. It does **not** prove a complete repository migration or establish the final source allowlist.

## Known limitations and open gates

1. No pack/encoder command; no 'SINGLE_SOURCE_OF_TRUTH.jsonl' containing project source has been created.
2. A content-aware scan now covers the 1,473 tracked files in the audited revision. It remains a heuristic classifier and is not an owner-approved source/generated allowlist.
3. A redacted high-confidence secret-pattern scanner exists; zero findings were observed in that run. This is not a guarantee of secret absence. Independent scanning and owner review remain mandatory.
4. The parser reads JSONL incrementally by line but retains decoded blobs in memory; limits currently cap master at 64 MiB, each line at 17 MiB, each blob at 12 MiB and aggregate decoded payload at 48 MiB.
5. Atomic no-replace promotion is Linux-specific in this prototype; other platforms intentionally fail closed.
6. Symlinks and special files are unsupported in v1.
7. No crash-injection, disk-full, concurrent-writer, fuzz/property-based or independent security review yet.
8. No production migration, file deletion, replacement or runtime layout changes have occurred.

## Next gates

1. Add content-aware inventory and redacted secret-pattern scan.
2. Review source/generated/binary/doc/test classification and ownership.
3. Design deterministic pack command using the same canonical record ordering and digest rules.
4. Generate a tiny synthetic master fixture in CI.
5. Verify full pack → validate → extract → drift-clean and exact byte/hash/mode reconciliation.
6. Add fuzz, interruption, disk-full, symlink and concurrency tests.
7. Run the pilot on a small real source slice after human review.
8. Only then estimate and approve staged repository migration.
