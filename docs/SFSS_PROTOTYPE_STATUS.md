# SFSS Prototype Status — 2027-01-01

## Current state

**Status:** Prototype implemented and real small-slice pilot verified. Full-project source migration is not authorized.

### Implemented
- JSONL v1 contract: 'docs/SFSS_SCHEMA.md'.
- Validator, explicit-manifest packer and safe extractor: 'scripts/sfss/sfss.py'.
- Content-aware redacted inventory: 'scripts/sfss/inventory.py'.
- 24 parser, security, inventory and round-trip tests across 'scripts/sfss/test_sfss.py' and 'scripts/sfss/test_inventory.py'.
- Dedicated CI: '.github/workflows/sfss-quality.yml'.
- Explicit nine-file pilot allowlist: 'scripts/sfss/pilot-manifest.json'.
- Content-aware audit report: 'docs/SFSS_CONTENT_AWARE_AUDIT_2027-01-01.md'.
- Redacted summary: 'artifacts/sfss/content-aware-summary.json'.

### CLI
- 'python scripts/sfss/sfss.py pack --root /repo --manifest /repo/sfss-pack-manifest.json --output /repo/SINGLE_SOURCE_OF_TRUTH.jsonl'
- 'python scripts/sfss/sfss.py validate MASTER.jsonl'
- 'python scripts/sfss/sfss.py extract MASTER.jsonl --root /path/to/new-target' — dry-run by default.
- 'python scripts/sfss/sfss.py extract MASTER.jsonl --root /path/to/new-target --apply' — writes only to a new target directory.
- 'python scripts/sfss/sfss.py check-drift MASTER.jsonl --root /path/to/extracted-tree'
- 'python scripts/sfss/inventory.py --root /repo --output /tmp/inventory.json'

### Security behavior
- Strict UTF-8 JSONL, BOM/CRLF/malformed-record rejection, duplicate JSON key rejection and exact key allowlists.
- Manifest stream digest, record counts, Base64 validation, decoded byte counts and SHA-256 verification.
- Path traversal, absolute/drive/backslash, control character, Unicode normalization, reserved Windows name, case-fold collision and file/directory prefix checks.
- Missing/unreferenced blobs, unresolved dependencies and live/tombstone conflicts rejected.
- Pack uses an explicit allowlist and no-follow directory/file reads; symlink and special files are rejected.
- High-confidence secret-pattern scan reports category/path only and suppresses matched values.
- Binary/non-UTF-8 content is excluded from text master v1 and must use an external asset registry.
- Extract defaults to dry-run; target must not exist; no overwrite/delete.
- Fresh staging directory, exclusive file creation, O_NOFOLLOW where available, post-write hash checks and Linux renameat2(RENAME_NOREPLACE) promotion.
- Drift check detects changed/missing/extra files and symlink ancestors.
- If atomic no-replace promotion is unavailable, extraction fails closed.

## Verification evidence

On PR workflow run '53185709913':
- SFSS Source Master Quality: **SUCCESS**.
- Python compile and CLI help: PASS.
- **24 unit/security/inventory tests: PASS**.
- Real repository pilot: 9 files, 9 unique blobs, 72,735 decoded bytes.
- Pilot JSONL output: 102,297 bytes; SHA-256 '83ed7c9682af64a02e492143ba1057239f12b96866cca36c47637413070c05ef'.
- validate: 9 files/9 blobs; extract: PASS; drift: clean with no issues.
- Content-aware inventory: 1,473 tracked files, zero scan errors, zero high-confidence secret-pattern findings (not proof of secret absence).
- PHP Quality run '53185709888': SUCCESS.
- Legal Core runtime run '53185709909' and Productization run '53185709998' were cancelled by later commits; the newer head's runs must be checked separately.
- Latest-head Productization run '53186106839': **Static/build/package job SUCCESS**. The deterministic generated-mirror check, React/WordPress build, standalone theme generation, ZIP packaging, full regression suite, private artifact checks, checksums and package existence all passed.
- Its Clean WordPress and Elementor runtime job was still in progress at the last check; therefore the entire Productization workflow is not yet VERIFIED.
- Latest-head Legal Core runtime run '53186106983' was also still in progress at the last check.

This is a full pack → validate → extract → drift round-trip for a small real repository slice. It does **not** prove a complete repository migration or establish the final source allowlist.

## Content-aware inventory snapshot

Latest refined revision '6dcca943db4c6263cdcd9ae3372b37227ab8a23e', workflow '53186480368':
- 1,513 tracked files.
- 929 text/source candidates: 11,794,492 bytes.
- 49 documentation/evidence files: 5,203,622 bytes.
- 492 generated/package candidates: 91,849,316 bytes.
- 43 binary/unknown candidates: 10,425,679 bytes.
- 272 duplicate Git blob groups.
- 890 unique blobs across text and docs: 16,552,890 bytes; estimated Base64 payload about 21.05 MiB before metadata.
- 0 scan errors; 0 high-confidence secret-pattern findings (not proof of secret absence).
- Public media 'public/logo.png' and 'public/screenshot.png' are correctly classified as binary assets, not generated bundles.

Generated outputs identified:
- 'src/data/wordPressPluginFiles.ts' from 'scripts/sync-plugin-to-ts.cjs'.
- 'src/data/wordPressThemeFiles.ts' from 'scripts/sync-theme-to-ts.cjs'.
- 'standalone-themes/' from 'scripts/convert-to-standalone-themes.cjs'.

The package dev/build scripts run 'bun run sync:all' before Vite. Productization CI checks two consecutive sync runs produce identical hashes. Latest Productization run '53186106839' had a successful static/build/package job; its clean WP/Elementor runtime job was cancelled by a later commit. A newer-head Productization run is in progress and must be checked separately.

## Known limitations and open gates

1. No full-project 'SINGLE_SOURCE_OF_TRUTH.jsonl' has been created. The nine-file pilot master exists only in ephemeral CI storage.
2. Content classification is still heuristic and not an owner-approved source/generated/binary/docs/test allowlist.
3. Secret scanning covers selected high-confidence patterns only. Zero findings is not proof of secret absence; independent secret scanning and human review remain mandatory.
4. The parser reads JSONL incrementally by line but retains decoded blobs in memory. Limits: master 64 MiB, line 17 MiB, blob 12 MiB, aggregate decoded payload 48 MiB.
5. Atomic no-replace promotion is Linux-specific; other platforms intentionally fail closed.
6. Symlinks and special files are unsupported in v1.
7. No crash-injection, disk-full, concurrent-writer, fuzz/property-based or independent security review yet.
8. No full source migration, production file deletion, replacement or runtime layout change has occurred.

## Next gates

1. Implement and test schema v2 for binary assets and generated-output lifecycle records.
2. Verify the latest Productization workflow, especially deterministic generated-mirror check and build/package steps.
3. Review source/generated/binary/docs/test classification and assign canonical owners.
4. Expand tests with fuzz/property-based, interruption, disk-full, symlink and concurrency scenarios.
5. Complete independent secret/security review.
6. Build the full owner-approved path disposition manifest.
7. Run a larger pilot covering Elementor widget/template, Gutenberg block, PHP theme/plugin, binary assets and generated-source rebuild.
8. Reconcile every tracked path, file count, decoded bytes, mode and SHA-256 against the Git tree.
9. Only after human approval create the full master and begin staged migration; preserve original Git files and rollback.


## Schema v2 requirement before full master

The v1 pilot is text-only. It is not sufficient for complete repository coverage. ADR 'docs/SFSS_SCHEMA_V2_ADR.md' defines binary asset records with MIME/license/provenance and generated-output records with generator/input/toolchain/hash contracts. Schema v2 must be implemented before a full-project master or complete path reconciliation can be claimed.
