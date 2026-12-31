# Private Artifact Storage — SEC-02 implementation note

Date: 2026-12-31

Implemented a standalone private artifact storage primitive. It requires a resolvable DOCUMENT_ROOT and rejects any storage root inside it or a symlink. The default root is a sibling of DOCUMENT_ROOT; UAS_PRIVATE_ARTIFACT_DIR may override it only when the same outside-webroot check passes. Artifact IDs use 24 cryptographically random bytes. Files and metadata use restrictive permissions and atomic rename. Metadata binds owner, site scope, expiry, filename, size and SHA-256. Resolution enforces owner/site/expiry/path containment and checksum integrity.

A standalone PHP regression test covers successful storage, opaque IDs, outside-webroot placement, directory permissions, owner isolation, tamper detection and fail-closed behavior inside the webroot.

IMPORTANT: this is the SEC-02 storage primitive only. Exporter output remains in public uploads until SEC-03 is wired; download handlers remain to be migrated to opaque IDs in SEC-04. P-001 is NOT closed and this branch is NOT release-ready.

Next: integrate both exporters, replace path/URL/slug contracts with artifact IDs, add authorized download controller and HTTP negative tests, then private backup/rollback and retention cleanup.
