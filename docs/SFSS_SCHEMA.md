# SFSS Schema v1 — JSON Lines Single-Document Source Format

**Status:** Draft contract for prototype implementation  
**Owner:** SFSS tooling  
**Canonical prompt:** \`docs/SINGLE_SOURCE_OF_TRUTH_MEGA_PROMPT.md\`

## 1. Format decision

The executable source master uses **UTF-8 JSON Lines (\`.jsonl\`)** rather than Markdown or DOCX.

Reasons:
- one physical text file;
- streaming record processing;
- deterministic machine parsing using the Python standard library;
- no Markdown fence/sentinel ambiguity;
- line-level metadata and strict record validation;
- no runtime dependency on Word, a browser, or third-party parser packages.

The JSONL master is not intended to be the WordPress runtime file. It is the canonical source container from which standard directory trees and installable packages are generated.

Payload bytes are Base64 encoded and deduplicated by SHA-256. This keeps arbitrary source bytes representable in UTF-8 text and prevents a payload from escaping its record boundary. The trade-off is approximately 4/3 encoding overhead for unique payload bytes; duplicate content is stored once.

## 2. Record stream

The file is UTF-8 without BOM. Each physical line is one complete JSON object followed by LF. CRLF is rejected in v1 to keep the byte stream deterministic. Blank lines, comments, trailing commas, duplicate keys and unknown record types are rejected.

Record order is deterministic:
1. exactly one manifest record, first;
2. blob records sorted by blob_id;
3. file records sorted by normalized path;
4. tombstone records sorted by path.

Every record must fit within the configured maximum line size. The prototype default is 17 MiB per JSONL line and 64 MiB total master size; these are configurable only through explicit CLI options and cannot exceed hard safety ceilings.

## 3. Manifest record

Example:

    {"record":"manifest","schema":"sfss/1","project_id":"sedrazavi-wptemplate","revision":"<git-commit>","file_count":2,"blob_count":1,"tombstone_count":0,"records_sha256":"<sha256-of-exact-bytes-after-first-lf>"}

Rules:
- manifest is first and appears once;
- schema must equal \`sfss/1\`;
- project_id is stable and non-empty;
- revision identifies the source Git commit or approved master revision;
- counts must match actual records;
- records_sha256 is SHA-256 of every exact byte after the manifest LF through EOF;
- no unrecognized keys.

## 4. Blob record

Example:

    {"record":"blob","blob_id":"sha256:<64-lowercase-hex>","encoding":"base64","bytes":12,"sha256":"<64-lowercase-hex>","data":"aGVsbG8gd29ybGQ="}

Rules:
- blob_id is exactly \`sha256:\` plus sha256;
- encoding is exactly base64 in v1;
- decode with strict validation;
- bytes is decoded byte length, not character count;
- sha256 is calculated over decoded bytes;
- duplicate blob_id is rejected;
- a blob must be referenced by at least one file record;
- unreferenced blobs are rejected;
- content deduplication is by byte identity only.

## 5. File record

Example:

    {"record":"file","path":"src/example.php","kind":"source","language":"php","mode":"0644","owner":"canonical-module","generated":false,"blob_id":"sha256:<digest>","bytes":12,"sha256":"<digest>","depends":[]}

Required keys: record, path, kind, language, mode, owner, generated, blob_id, bytes, sha256, depends.

Rules:
- path is repository-relative POSIX path;
- path must already be Unicode NFC normalized;
- reject absolute paths, drive prefixes, backslashes, NUL/control characters, empty segments, \`.\`, \`..\`, colon, trailing dot/space, reserved Windows device names and case-fold collisions;
- reject duplicate paths and file/directory prefix collisions;
- only regular files are supported in v1; symlinks, sockets, devices and FIFOs are not extracted;
- mode allowlist is \`0644\` and \`0755\`; executable status must be justified by source inventory;
- generated is boolean;
- kind is one of source, config, test, docs, asset-text, generated;
- language is a declared identifier, not executable input;
- owner is a stable module identifier;
- blob_id must resolve to an existing blob;
- file bytes and sha256 must exactly match the referenced blob;
- dependencies are sorted, unique, relative file paths and must resolve unless explicitly declared external in the manifest's dependency registry;
- all file records are sorted by normalized path.

## 6. Tombstone record

Example:

    {"record":"tombstone","path":"old/file.php","last_known_sha256":"<digest>","reason":"superseded by canonical module","revision":"<git-commit>"}

Rules:
- tombstone never causes deletion during normal extraction;
- it documents a proposed removal only;
- real deletion requires a separate explicit allowlist, dry-run, backup and approval;
- a tombstone path cannot also have a live file record in the same revision;
- last_known_sha256 must match the prior approved revision's file record.

## 7. Strict parser contract

The parser must:
- use duplicate-key detection (Python \`object_pairs_hook\` or equivalent);
- reject unknown and missing keys;
- reject invalid UTF-8, BOM, blank lines, comments and CRLF;
- validate the manifest digest before filesystem writes;
- validate all blobs, counts, paths, collisions, dependencies and hashes before filesystem writes;
- cap total file count, per-record bytes, per-line bytes and total decoded bytes;
- avoid unbounded decompression or implicit decoding;
- never evaluate code or invoke shell commands from record contents;
- report line number, path and violated rule without printing payload bytes;
- use exit codes documented by CLI.

## 8. Safe extraction contract

The v1 extractor:
- defaults to dry-run;
- only extracts into a target directory that does not already exist;
- creates a fresh staging directory adjacent to the target with restrictive permissions;
- rejects symlink ancestors and refuses symlink following;
- creates only validated regular files and directories;
- writes each file with exclusive creation, flushes and fsyncs where supported;
- verifies decoded size and hash again after write;
- applies only allowlisted modes;
- writes an extraction journal containing paths and hashes, never payloads or secrets;
- atomically renames staging to target only after every file passes;
- cleans only its own staging directory after failure;
- never deletes or overwrites existing target files;
- if atomic rename or no-follow protections cannot be guaranteed on a platform, extraction is BLOCKED on that platform.

## 9. Drift contract

Drift check compares expected paths and hashes to the extracted tree:
- missing file;
- changed file;
- unexpected extra file;
- mode mismatch;
- symlink or special-file presence.

It never repairs automatically. It never deletes extras. A repair must be an explicit new extraction into a clean target or a reviewed patch.

## 10. Versioning and compatibility

- schema v1 is immutable once the first production master is approved;
- schema changes require a new schema identifier and migration tool;
- older parser must reject unknown major schema versions;
- a master is never partially accepted;
- schema validation and extraction are separate commands;
- source files are never considered migrated until round-trip hashes and file counts reconcile.

## 11. Required prototype tests

1. Valid manifest + shared blob referenced by two paths.
2. Exact byte preservation including CRLF inside payload bytes.
3. Invalid Base64 and incorrect decoded byte length.
4. Incorrect blob hash and manifest records hash.
5. Duplicate JSON key.
6. Duplicate path, case-fold collision and path prefix collision.
7. Absolute path, traversal, backslash, drive prefix and reserved filename.
8. Missing blob, unreferenced blob and missing dependency.
9. Tombstone/live-path conflict.
10. Oversized line, oversized blob, truncated final line and invalid UTF-8.
11. Existing target refusal and dry-run no-write behavior.
12. Symlink ancestor and symlink target rejection.
13. Mid-write failure cleanup and atomic promotion.
14. Round-trip file count, bytes, mode and SHA-256.
15. Drift detection for modified, missing and extra files.

## 12. Explicit non-goals

The master does not:
- execute PHP/JS/Python;
- replace Git history, pull requests or code review;
- replace Composer/npm/Bun lockfiles;
- replace WordPress runtime directory layout;
- contain production secrets, private keys, user data or legal case content;
- embed generated ZIP packages or ordinary build output;
- authorize deletion or live deployment.


## 13. Pack manifest and deterministic encoder

The pack command accepts an explicit allowlist manifest. It never scans a repository and silently decides which files belong in the master.

Example:

    {
      "schema": "sfss-pack/1",
      "project_id": "sedrazavi-wptemplate",
      "revision": "<git-commit>",
      "files": [
        {
          "path": "src/example.php",
          "kind": "source",
          "language": "php",
          "mode": "0644",
          "owner": "canonical-module",
          "generated": false,
          "depends": []
        }
      ]
    }

The pack manifest is JSON UTF-8, has exact keys and rejects duplicate JSON keys. Each listed source must:
- exist beneath the selected root;
- be a regular file, not a symlink or special file;
- be read through no-follow directory/file descriptors where supported;
- be valid UTF-8 and contain no NUL byte in v1;
- fit the per-blob size limit;
- pass the high-confidence secret-pattern scan.

The secret scan reports only path and finding category; it never prints the suspected value. A match blocks packing and requires human review. False positives are possible; there is no automatic ignore list in v1.

The encoder sorts paths and unique blobs deterministically, deduplicates byte-identical content, computes per-blob SHA-256, computes the digest of the exact record stream, creates the manifest and then re-validates the completed output using the same parser.

Output must be a new path. Replacement/update of an existing master is intentionally unsupported in pack v1; revision replacement requires a future compare-and-swap command based on the expected current master hash.

CLI:

    python scripts/sfss/sfss.py pack --root /repo --manifest /repo/sfss-pack-manifest.json --output /repo/SINGLE_SOURCE_OF_TRUTH.jsonl

The pack command does not include binaries, ZIP packages, generated bundles or unlisted files. Those require explicit source/generated policy and the external asset registry.
