# SFSS Baseline Inventory — Preliminary Forensic Snapshot

- Repository: `Aqamirrazavi/Sedrazavi-WPtemplate`
- Branch: `feat/legal-firm-maximal-design-system`
- Snapshot commit: `4c437b42d15dbb0263f09ac28460eed40047e4ea`
- Tree SHA: `4c437b42d15dbb0263f09ac28460eed40047e4ea`
- Date: 2027-01-01
- Git tree complete: **true**
- File count: **1464**
- Total tracked file payload: **118,282,047 bytes (112.80 MiB)**

## Preliminary classifications

| Class | Files | Bytes | MiB |
| text_candidate | 966 | 16485247 | 15.72 |
| documentation_or_evidence | 55 | 5205442 | 4.96 |
| binary_or_unknown_candidate | 49 | 9615597 | 9.17 |
| generated_or_package_candidate | 394 | 86975761 | 82.95 |

These classifications are deliberately conservative and based on path/extension heuristics. They are **not** an approved migration allowlist. A content-aware scanner, package/build provenance review, secret scan, and owner sign-off are still required.

## Largest path groups

| Root | Files | Bytes | MiB |
| `public` | 206 | 54551162 | 52.02 |
| `wordpress-theme` | 431 | 36828201 | 35.12 |
| `src` | 212 | 12900534 | 12.30 |
| `docs` | 40 | 5128358 | 4.89 |
| `elementor-addon-suite` | 158 | 1725968 | 1.65 |
| `standalone-themes` | 86 | 1547984 | 1.48 |
| `sedrazavi-companion` | 51 | 1144096 | 1.09 |
| `sedrazavi-designer-theme` | 72 | 939419 | 0.90 |
| `screenshot.jpg` | 1 | 822643 | 0.78 |
| `scripts` | 72 | 673490 | 0.64 |
| `sedrazavi-designer-core` | 53 | 568940 | 0.54 |
| `sedrazavi-addons` | 18 | 464041 | 0.44 |
| `screenshot.png` | 1 | 446951 | 0.43 |
| `sedrazavi-legal-core` | 14 | 137455 | 0.13 |
| `screenshot.webp` | 1 | 75236 | 0.07 |
| `sedrazavi-mcp-bridge` | 2 | 48423 | 0.05 |
| `artifacts` | 10 | 43463 | 0.04 |
| `.github` | 4 | 24809 | 0.02 |
| `qa` | 3 | 23537 | 0.02 |
| `IMPLEMENTATION_STATUS.md` | 1 | 17389 | 0.02 |
| `manifest.json` | 1 | 15149 | 0.01 |
| `CODE_LEVEL_REMEDIATION_PLAN.md` | 1 | 15143 | 0.01 |
| `architecture-decisions.md` | 1 | 14019 | 0.01 |
| `README.md` | 1 | 12925 | 0.01 |
| `ROADMAP-EXECUTION-PLAN.md` | 1 | 12795 | 0.01 |

## Duplicate Git blobs

- Duplicate blob groups: **272**
- Repeated paths are byte-identical according to Git blob SHA and are candidates for reference/deduplication in the master format, but each logical path must still remain represented.

## Immediate conclusions

1. A single readable Markdown master containing all currently tracked bytes would be approximately 112.80 MiB before record framing and metadata. This exceeds the proposed 80 MiB soft/hard planning threshold in the current prompt.
2. The current tree includes large generated bundles, ZIP packages, screenshots, and duplicated build outputs. These must be classified and regenerated from canonical source rather than blindly embedded.
3. Preliminary text-extension bytes are not equal to canonical source bytes. Only a content-aware inventory can establish the true source payload.
4. No repository files were deleted or moved during this inventory.
5. The baseline is a snapshot of commit `4c437b42d15dbb0263f09ac28460eed40047e4ea`; future branch changes require a fresh inventory.

## Gate before SFSS pilot

- [ ] Content-based MIME and encoding scan
- [ ] Explicit source/generated/binary/docs/test classification by path and owner
- [ ] Detect and explain all repeated blob groups
- [ ] Secret scanning and sensitive-data exclusion
- [ ] Build graph and package provenance
- [ ] Select one bounded, representative source slice
- [ ] Prove byte-exact round trip and deterministic extraction


---

## Superseding content-aware audit

The initial path/extension-only snapshot above is preliminary and is superseded for classification by 'docs/SFSS_CONTENT_AWARE_AUDIT_2027-01-01.md'.

The later no-follow content scan covered 1,473 tracked files at revision '8e9c0c264db29d66bca857c02fe8806bb0ff06e3':
- 891 text/source candidates;
- 48 documentation/evidence files;
- 493 generated/package candidates;
- 41 binary/unknown files;
- 272 duplicate Git blob groups;
- zero scan errors;
- zero high-confidence secret-pattern findings (not proof of secret absence).

The content-aware scan also recognized 'src/data/wordPressPluginFiles.ts', 'src/data/wordPressThemeFiles.ts' and 'standalone-themes/' as reproducible generated outputs, not canonical source files. Their generator scripts must be part of the source manifest and build lifecycle.
