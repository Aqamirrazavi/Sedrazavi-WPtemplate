# SFSS Prototype Status — 2027-01-01

## Current state

**Status:** JSONL v1 engine and real small-slice pilot verified. Full-project master and migration are not yet authorized.

### Implemented
- JSONL v1 schema: 'docs/SFSS_SCHEMA.md'.
- Schema v2 design ADR: 'docs/SFSS_SCHEMA_V2_ADR.md'.
- Validator, explicit-manifest packer and safe extractor: 'scripts/sfss/sfss.py'.
- Content-aware redacted inventory and high-confidence secret-pattern scan: 'scripts/sfss/inventory.py'.
- 25 parser, security, inventory and round-trip tests.
- Dedicated CI: '.github/workflows/sfss-quality.yml'.
- Explicit 10-file pilot allowlist: 'scripts/sfss/pilot-manifest.json'.
- Content-aware audit: 'docs/SFSS_CONTENT_AWARE_AUDIT_2027-01-01.md'.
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
- Binary/non-UTF-8 content is excluded from text master v1 and must use the v2 asset registry.
- Extract defaults to dry-run; target must not exist; no overwrite/delete.
- Fresh staging directory, exclusive file creation, O_NOFOLLOW where available, post-write hash checks and Linux renameat2(RENAME_NOREPLACE) promotion.
- Drift check detects changed/missing/extra files and symlink ancestors.
- If atomic no-replace promotion is unavailable, extraction fails closed.

## Verified CI evidence

### SFSS workflow — run '53187423954'
- Workflow: **SUCCESS**.
- Python compile and CLI contract: PASS.
- **25 unit/security/inventory tests: PASS**.
- Real repository pilot: 10 files, 10 unique blobs, 80,376 decoded bytes.
- Pilot JSONL: 113,036 bytes; SHA-256 '019cdcb4809743a71026ade29e60fcf95c0a46dab9a515e96b95b251addd2e66'.
- validate: 10 files/10 blobs; extract: PASS; drift: clean with no issues.
- Content-aware inventory: 1,514 tracked files, 0 scan errors, 0 high-confidence secret-pattern findings (not proof of secret absence).

### WordPress / Productization
- Productization Quality Gates — run '53187424245': **SUCCESS**, both jobs.
- Static/TypeScript/PHP checks, generated-mirror reproducibility, React/WordPress build, standalone theme generation, package ZIPs, regression suite, private artifact checksums: PASS.
- Clean WordPress + Elementor runtime: PASS.
- All eight standalone theme ZIP packages installed and activated.
- Standalone Legal Core ACL runtime: PASS.
- Authenticated private document upload/download/deletion over HTTP: PASS.
- 31 Elementor widgets rendered in independence harness; template fixtures imported: PASS.
- Live Elementor widgets, Gutenberg blocks and template catalog: PASS.
- MCP OAuth, PKCE, tools and token revocation: PASS.
- Email OTP authentication and abuse protections: PASS.
- Elementor React widget asset enqueue: PASS.
- Updater callback and WordPress HTTP runtime: PASS.
- PHP Quality — run '53187423945': SUCCESS.
- Standalone Legal Core runtime — run '53187423948': SUCCESS.

PR #21 remains Open + Draft + Unmerged.

## Latest content-aware inventory snapshot

PR head '6df1e8f9c6bb02c698bbf57fa0b5061974a8cffb', merge worktree revision '307a0eb22615d60a948c232c88029472c42bf088':
- 1,514 tracked files.
- 929 text/source candidates: 11,794,697 bytes.
- 50 documentation/evidence files: 5,215,775 bytes.
- 492 generated/package candidates: 91,849,317 bytes.
- 43 binary/unknown assets: 10,425,679 bytes.
- 272 duplicate Git blob groups.
- 891 unique blobs across text and docs: 16,565,248 bytes; estimated Base64 payload about 21.06 MiB before metadata.
- 0 scan errors; 0 high-confidence secret-pattern findings.
- Public original images are treated as binary assets, not generated bundles.

Generated outputs identified:
- 'src/data/wordPressPluginFiles.ts' from 'scripts/sync-plugin-to-ts.cjs'.
- 'src/data/wordPressThemeFiles.ts' from 'scripts/sync-theme-to-ts.cjs'.
- 'standalone-themes/' from 'scripts/convert-to-standalone-themes.cjs'.

Package dev/build scripts run 'bun run sync:all' before Vite. Productization CI verifies two consecutive sync runs produce identical hashes.

## Schema v2 requirement before full master

The v1 pilot is text-only. It is not sufficient for complete repository coverage. ADR 'docs/SFSS_SCHEMA_V2_ADR.md' defines binary asset records with MIME/license/provenance and generated-output records with generator/input/toolchain/hash contracts. Schema v2 must be implemented before a full-project master or complete path reconciliation can be claimed.

## Known limitations and open gates

1. No full-project 'SINGLE_SOURCE_OF_TRUTH.jsonl' has been created. The 10-file pilot master exists only in ephemeral CI storage.
2. Content classification is heuristic and not an owner-approved source/generated/binary/docs/test allowlist.
3. Secret scanning covers selected high-confidence patterns only. Zero findings is not proof of secret absence; independent secret scanning and human review remain mandatory.
4. The parser reads JSONL incrementally by line but retains decoded blobs in memory. Limits: master 64 MiB, line 17 MiB, blob 12 MiB, aggregate decoded payload 48 MiB.
5. Atomic no-replace promotion is Linux-specific; other platforms intentionally fail closed.
6. Symlinks and special files are unsupported in v1.
7. No crash-injection, disk-full, concurrent-writer, fuzz/property-based or independent security review yet.
8. No full source migration, production file deletion, replacement or runtime layout change has occurred.

## Next gates

1. Implement and test schema v2 for binary assets and generated-output lifecycle records.
2. Review every source/generated/binary/docs/test path and assign canonical owners.
3. Expand tests with fuzz/property-based, interruption, disk-full, symlink and concurrency scenarios.
4. Complete independent secret/security review.
5. Build the full owner-approved path disposition manifest; no path may be silently omitted.
6. Run a larger pilot covering Elementor widget/template, Gutenberg block, PHP theme/plugin, binary assets and generated-source rebuild.
7. Reconcile every tracked path, file count, decoded bytes, mode and SHA-256 against the Git tree.
8. Only after human approval create the full master and begin staged migration; preserve original Git files and rollback.
