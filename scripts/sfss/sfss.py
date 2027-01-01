#!/usr/bin/env python3
"""Secure, dependency-free JSONL source-master validator and extractor (SFSS v1)."""
from __future__ import annotations
import argparse, base64, binascii, ctypes, errno, hashlib, json, os, re, shutil, stat, sys, tempfile, unicodedata
from pathlib import Path, PurePosixPath
from typing import Any

SCHEMA = "sfss/1"
MAX_MASTER_BYTES = 64 * 1024 * 1024
MAX_LINE_BYTES = 17 * 1024 * 1024
MAX_BLOB_BYTES = 12 * 1024 * 1024
MAX_FILES = 10000
MAX_TOTAL_DECODED = 48 * 1024 * 1024
ALLOWED_MODES = {"0644": 0o644, "0755": 0o755}
KINDS = {"source", "config", "test", "docs", "asset-text", "generated"}
RESERVED_WINDOWS = {"CON", "PRN", "AUX", "NUL", *(f"COM{i}" for i in range(1, 10)), *(f"LPT{i}" for i in range(1, 10))}

class SFSSException(Exception):
    pass

def _pairs_no_duplicates(pairs):
    result = {}
    for key, value in pairs:
        if key in result:
            raise SFSSException(f"duplicate JSON key: {key}")
        result[key] = value
    return result

def _json_line(raw: bytes, line_no: int) -> dict[str, Any]:
    if not raw.endswith(b"\n"):
        raise SFSSException(f"line {line_no}: missing LF terminator (truncated record)")
    if b"\r" in raw:
        raise SFSSException(f"line {line_no}: CR/CRLF is not allowed")
    try:
        value = json.loads(raw[:-1].decode("utf-8", "strict"), object_pairs_hook=_pairs_no_duplicates, parse_constant=lambda token: (_ for _ in ()).throw(SFSSException(f"invalid JSON constant: {token}")))
    except (UnicodeDecodeError, json.JSONDecodeError, RecursionError, ValueError) as exc:
        raise SFSSException(f"line {line_no}: invalid UTF-8/JSON: {exc}") from exc
    if not isinstance(value, dict):
        raise SFSSException(f"line {line_no}: each record must be a JSON object")
    return value

def _exact_keys(obj: dict, expected: set[str], line_no: int):
    missing, extra = expected - set(obj), set(obj) - expected
    if missing or extra:
        raise SFSSException(f"line {line_no}: missing keys={sorted(missing)} extra keys={sorted(extra)}")

def validate_path(value: Any, line_no: int) -> str:
    if not isinstance(value, str) or not value or len(value) > 1024:
        raise SFSSException(f"line {line_no}: path must be a non-empty string up to 1024 chars")
    if unicodedata.normalize("NFC", value) != value:
        raise SFSSException(f"line {line_no}: path must already be Unicode NFC normalized")
    if value.startswith("/") or "\\" in value or "\x00" in value or ":" in value:
        raise SFSSException(f"line {line_no}: absolute, drive, backslash, NUL or colon path rejected")
    if any(ord(ch) < 32 or ord(ch) == 127 for ch in value):
        raise SFSSException(f"line {line_no}: control character in path")
    parts = value.split("/")
    if any(part in ("", ".", "..") for part in parts):
        raise SFSSException(f"line {line_no}: empty, dot or traversal path segment rejected")
    for part in parts:
        if part.endswith((".", " ")):
            raise SFSSException(f"line {line_no}: trailing dot/space in path segment")
        if part.split(".", 1)[0].upper() in RESERVED_WINDOWS:
            raise SFSSException(f"line {line_no}: reserved Windows device name rejected")
    if PurePosixPath(value).is_absolute():
        raise SFSSException(f"line {line_no}: absolute path rejected")
    return value

def _sha256(data: bytes) -> str:
    return hashlib.sha256(data).hexdigest()

def load_master(master_path: Path) -> dict[str, Any]:
    if master_path.stat().st_size > MAX_MASTER_BYTES:
        raise SFSSException(f"master exceeds {MAX_MASTER_BYTES} byte limit")
    blobs, blob_order, files, tombstones = {}, [], [], []
    phase, records_digest, decoded_total = 0, hashlib.sha256(), 0
    with master_path.open("rb") as stream:
        first = stream.readline(MAX_LINE_BYTES + 1)
        if len(first) > MAX_LINE_BYTES:
            raise SFSSException("manifest line exceeds line size limit")
        if first.startswith(b"\xef\xbb\xbf"):
            raise SFSSException("UTF-8 BOM is not allowed")
        manifest = _json_line(first, 1)
        _exact_keys(manifest, {"record", "schema", "project_id", "revision", "file_count", "blob_count", "tombstone_count", "records_sha256"}, 1)
        if manifest.get("record") != "manifest" or manifest.get("schema") != SCHEMA:
            raise SFSSException("line 1: expected sfss/1 manifest")
        if not isinstance(manifest["project_id"], str) or not manifest["project_id"]:
            raise SFSSException("manifest project_id must be non-empty")
        if not isinstance(manifest["revision"], str) or not manifest["revision"]:
            raise SFSSException("manifest revision must be non-empty")
        for key in ("file_count", "blob_count", "tombstone_count"):
            if type(manifest[key]) is not int or manifest[key] < 0:
                raise SFSSException(f"manifest {key} must be a non-negative integer")
        if not re.fullmatch(r"[0-9a-f]{64}", str(manifest["records_sha256"])):
            raise SFSSException("manifest records_sha256 must be lowercase SHA-256")
        for line_no, raw in enumerate(stream, 2):
            if len(raw) > MAX_LINE_BYTES:
                raise SFSSException(f"line {line_no}: record exceeds line size limit")
            records_digest.update(raw)
            obj = _json_line(raw, line_no)
            kind = obj.get("record")
            if kind == "blob":
                if phase > 0:
                    raise SFSSException(f"line {line_no}: blobs must precede file/tombstone records")
                _exact_keys(obj, {"record", "blob_id", "encoding", "bytes", "sha256", "data"}, line_no)
                digest = obj["sha256"]
                if not isinstance(digest, str) or not re.fullmatch(r"[0-9a-f]{64}", digest):
                    raise SFSSException(f"line {line_no}: invalid blob sha256")
                blob_id = "sha256:" + digest
                if obj["blob_id"] != blob_id or blob_id in blobs:
                    raise SFSSException(f"line {line_no}: invalid or duplicate blob_id")
                if obj["encoding"] != "base64" or not isinstance(obj["data"], str):
                    raise SFSSException(f"line {line_no}: blob encoding must be base64")
                try:
                    data = base64.b64decode(obj["data"], validate=True)
                except (binascii.Error, ValueError) as exc:
                    raise SFSSException(f"line {line_no}: invalid Base64 payload") from exc
                if type(obj["bytes"]) is not int or obj["bytes"] != len(data):
                    raise SFSSException(f"line {line_no}: decoded byte length mismatch")
                if len(data) > MAX_BLOB_BYTES or _sha256(data) != digest:
                    raise SFSSException(f"line {line_no}: blob size limit or SHA-256 mismatch")
                decoded_total += len(data)
                if decoded_total > MAX_TOTAL_DECODED:
                    raise SFSSException("total decoded payload exceeds limit")
                blobs[blob_id] = data
                blob_order.append(blob_id)
            elif kind == "file":
                phase = max(phase, 1)
                _exact_keys(obj, {"record", "path", "kind", "language", "mode", "owner", "generated", "blob_id", "bytes", "sha256", "depends"}, line_no)
                obj["path"] = validate_path(obj["path"], line_no)
                if not isinstance(obj["kind"], str) or obj["kind"] not in KINDS:
                    raise SFSSException(f"line {line_no}: invalid file kind")
                if not isinstance(obj["language"], str) or not obj["language"] or len(obj["language"]) > 32:
                    raise SFSSException(f"line {line_no}: invalid language")
                if not isinstance(obj["mode"], str) or obj["mode"] not in ALLOWED_MODES:
                    raise SFSSException(f"line {line_no}: mode is not allowlisted")
                if not isinstance(obj["owner"], str) or not obj["owner"] or len(obj["owner"]) > 128:
                    raise SFSSException(f"line {line_no}: invalid owner")
                if type(obj["generated"]) is not bool:
                    raise SFSSException(f"line {line_no}: generated must be boolean")
                if not isinstance(obj["blob_id"], str) or not re.fullmatch(r"sha256:[0-9a-f]{64}", obj["blob_id"]):
                    raise SFSSException(f"line {line_no}: invalid blob reference")
                if type(obj["bytes"]) is not int or obj["bytes"] < 0:
                    raise SFSSException(f"line {line_no}: invalid byte length")
                if not isinstance(obj["sha256"], str) or not re.fullmatch(r"[0-9a-f]{64}", obj["sha256"]):
                    raise SFSSException(f"line {line_no}: invalid file sha256")
                if not isinstance(obj["depends"], list) or any(not isinstance(x, str) for x in obj["depends"]):
                    raise SFSSException(f"line {line_no}: depends must be an array of paths")
                obj["depends"] = [validate_path(x, line_no) for x in obj["depends"]]
                if obj["depends"] != sorted(set(obj["depends"])):
                    raise SFSSException(f"line {line_no}: dependencies must be sorted and unique")
                files.append(obj)
                if len(files) > MAX_FILES:
                    raise SFSSException("file count exceeds limit")
            elif kind == "tombstone":
                phase = 2
                _exact_keys(obj, {"record", "path", "last_known_sha256", "reason", "revision"}, line_no)
                obj["path"] = validate_path(obj["path"], line_no)
                if not re.fullmatch(r"[0-9a-f]{64}", str(obj["last_known_sha256"])):
                    raise SFSSException(f"line {line_no}: invalid tombstone hash")
                if not isinstance(obj["reason"], str) or not obj["reason"].strip():
                    raise SFSSException(f"line {line_no}: tombstone reason required")
                if not isinstance(obj["revision"], str) or not obj["revision"]:
                    raise SFSSException(f"line {line_no}: tombstone revision required")
                tombstones.append(obj)
            else:
                raise SFSSException(f"line {line_no}: unknown record type")
    if records_digest.hexdigest() != manifest["records_sha256"]:
        raise SFSSException("manifest records_sha256 mismatch")
    if (len(files), len(blobs), len(tombstones)) != (manifest["file_count"], manifest["blob_count"], manifest["tombstone_count"]):
        raise SFSSException("manifest record counts do not match actual records")
    if blob_order != sorted(blob_order):
        raise SFSSException("blob records must be sorted by blob_id")
    paths = [f["path"] for f in files]
    folded = [p.casefold() for p in paths]
    if len(paths) != len(set(paths)) or len(folded) != len(set(folded)):
        raise SFSSException("duplicate path or case-fold collision")
    tomb_paths = [t["path"] for t in tombstones]
    if len(tomb_paths) != len(set(tomb_paths)) or len({p.casefold() for p in tomb_paths}) != len(tomb_paths):
        raise SFSSException("duplicate tombstone path or case-fold collision")
    if set(tomb_paths).intersection(paths):
        raise SFSSException("a path cannot be live and tombstoned")
    path_set, folded_set = set(paths), set(folded)
    for path in paths:
        parts = path.split("/")
        for i in range(1, len(parts)):
            prefix = "/".join(parts[:i])
            if prefix in path_set or prefix.casefold() in folded_set:
                raise SFSSException(f"file/directory prefix collision at {path}")
    referenced = set()
    for f in files:
        blob_id = f["blob_id"]
        if blob_id not in blobs:
            raise SFSSException(f"missing blob for {f['path']}")
        data = blobs[blob_id]
        if len(data) != f["bytes"] or _sha256(data) != f["sha256"]:
            raise SFSSException(f"file metadata does not match blob: {f['path']}")
        referenced.add(blob_id)
        missing = set(f["depends"]) - path_set
        if missing:
            raise SFSSException(f"unresolved dependencies for {f['path']}: {sorted(missing)}")
    if referenced != set(blobs):
        raise SFSSException("unreferenced blob record(s) found")
    if files != sorted(files, key=lambda x: x["path"]):
        raise SFSSException("file records must be sorted by path")
    if tombstones != sorted(tombstones, key=lambda x: x["path"]):
        raise SFSSException("tombstone records must be sorted by path")
    return {"manifest": manifest, "files": files, "blobs": blobs, "tombstones": tombstones}

def _rename_noreplace(source: Path, target: Path):
    libc = ctypes.CDLL(None, use_errno=True)
    fn = getattr(libc, "renameat2", None)
    if fn is None:
        raise SFSSException("atomic no-replace rename unavailable; extraction blocked")
    fn.argtypes = [ctypes.c_int, ctypes.c_char_p, ctypes.c_int, ctypes.c_char_p, ctypes.c_uint]
    fn.restype = ctypes.c_int
    if fn(-100, os.fsencode(source), -100, os.fsencode(target), 1) != 0:
        err = ctypes.get_errno()
        raise OSError(err, os.strerror(err), str(target))

def extract(validated: dict, target: Path, apply: bool = False) -> dict:
    files, blobs = validated["files"], validated["blobs"]
    if target.name in ("", ".", "..") or target.exists() or target.is_symlink():
        raise SFSSException("target must be a new named directory; overwrite is never supported")
    parent = target.parent.resolve(strict=True)
    target = parent / target.name
    if not apply:
        return {"dry_run": True, "files": len(files), "bytes": sum(f["bytes"] for f in files), "target": str(target)}
    stage = Path(tempfile.mkdtemp(prefix=f".{target.name}.sfss-", dir=parent))
    os.chmod(stage, 0o700)
    try:
        for record in files:
            parts, current = record["path"].split("/"), stage
            for segment in parts[:-1]:
                current = current / segment
                if current.is_symlink():
                    raise SFSSException(f"symlink in staging path: {record['path']}")
                current.mkdir(mode=0o700, exist_ok=True)
            destination = current / parts[-1]
            flags = os.O_WRONLY | os.O_CREAT | os.O_EXCL | getattr(os, "O_NOFOLLOW", 0)
            fd = os.open(destination, flags, 0o600)
            with os.fdopen(fd, "wb") as out:
                data = blobs[record["blob_id"]]
                out.write(data)
                out.flush()
                os.fsync(out.fileno())
            if destination.stat().st_size != record["bytes"] or _sha256(destination.read_bytes()) != record["sha256"]:
                raise SFSSException(f"post-write verification failed: {record['path']}")
            os.chmod(destination, ALLOWED_MODES[record["mode"]], follow_symlinks=False)
        for directory in sorted((p for p in stage.rglob("*") if p.is_dir()), key=lambda p: len(p.parts), reverse=True):
            os.chmod(directory, 0o755)
        os.chmod(stage, 0o755)
        _rename_noreplace(stage, target)
        try:
            parent_fd = os.open(parent, os.O_RDONLY | getattr(os, "O_DIRECTORY", 0))
            try:
                os.fsync(parent_fd)
            finally:
                os.close(parent_fd)
        except OSError:
            pass
        return {"dry_run": False, "files": len(files), "bytes": sum(f["bytes"] for f in files), "target": str(target)}
    except Exception:
        if stage.exists():
            shutil.rmtree(stage)
        raise

def check_drift(validated: dict, root: Path) -> list[str]:
    if root.is_symlink() or not root.is_dir():
        raise SFSSException("drift root must be an existing real directory")
    expected = {f["path"]: f for f in validated["files"]}
    issues = []
    for path, record in expected.items():
        candidate = root
        unsafe_parent = False
        for segment in path.split("/"):
            candidate = candidate / segment
            if candidate.is_symlink():
                issues.append(f"unsafe-symlink-ancestor: {path}")
                unsafe_parent = True
                break
        if unsafe_parent:
            continue
        if not candidate.exists():
            issues.append(f"missing: {path}")
        elif candidate.is_symlink() or not candidate.is_file():
            issues.append(f"unsafe-type: {path}")
        else:
            data = candidate.read_bytes()
            if len(data) != record["bytes"] or _sha256(data) != record["sha256"]:
                issues.append(f"changed: {path}")
            elif stat.S_IMODE(candidate.stat().st_mode) != ALLOWED_MODES[record["mode"]]:
                issues.append(f"mode-mismatch: {path}")
    for candidate in root.rglob("*"):
        rel = candidate.relative_to(root).as_posix()
        if candidate.is_symlink():
            issues.append(f"unexpected-symlink: {rel}")
        elif candidate.is_file() and rel not in expected:
            issues.append(f"extra: {rel}")
    return sorted(set(issues))


SECRET_PATTERNS = [
    ("private-key", re.compile(r"-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----")),
    ("github-token", re.compile(r"\bgh[pousr]_[A-Za-z0-9]{30,}\b")),
    ("github-pat", re.compile(r"\bgithub_pat_[A-Za-z0-9_]{30,}\b")),
    ("aws-access-key", re.compile(r"\bAKIA[0-9A-Z]{16}\b")),
    ("embedded-api-secret", re.compile(r"""(?i)\b(?:api[_-]?key|client[_-]?secret|access[_-]?token)\b\s*[:=]\s*['"][A-Za-z0-9/+_=.-]{24,}['"]""")),
]


def secret_findings(text: str) -> list[str]:
    """Return high-confidence finding categories; ignore obvious repeated-character placeholders."""
    findings = set()
    for name, pattern in SECRET_PATTERNS:
        for match in pattern.finditer(text):
            value = match.group(0)
            if name in {"github-token", "github-pat"}:
                suffix = value.split("_", 1)[1]
                if len(set(suffix)) <= 1:
                    continue
            findings.add(name)
            break
    return sorted(findings)

def _read_regular_file_no_follow(root: Path, rel: str) -> bytes:
    if not hasattr(os, "O_NOFOLLOW") or not hasattr(os, "O_DIRECTORY"):
        raise SFSSException("secure no-follow source reads are unavailable on this platform")
    parts = rel.split("/")
    root_fd = os.open(root, os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW)
    current_fd = root_fd
    opened_dirs = []
    try:
        for segment in parts[:-1]:
            next_fd = os.open(segment, os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW, dir_fd=current_fd)
            opened_dirs.append(next_fd)
            current_fd = next_fd
        file_fd = os.open(parts[-1], os.O_RDONLY | os.O_NOFOLLOW | getattr(os, "O_NONBLOCK", 0), dir_fd=current_fd)
        try:
            st = os.fstat(file_fd)
            if not stat.S_ISREG(st.st_mode):
                raise SFSSException(f"pack source is not a regular file: {rel}")
            if st.st_size > MAX_BLOB_BYTES:
                raise SFSSException(f"pack source exceeds per-file byte limit: {rel}")
            chunks, total = [], 0
            while True:
                chunk = os.read(file_fd, min(1024 * 1024, MAX_BLOB_BYTES + 1 - total))
                if not chunk:
                    break
                chunks.append(chunk)
                total += len(chunk)
                if total > MAX_BLOB_BYTES:
                    raise SFSSException(f"pack source exceeds per-file byte limit: {rel}")
            return b"".join(chunks)
        finally:
            os.close(file_fd)
    except OSError as exc:
        if exc.errno in (errno.ELOOP, errno.ENOTDIR):
            raise SFSSException(f"symlink or non-directory source path rejected: {rel}") from exc
        raise
    finally:
        for fd in reversed(opened_dirs):
            os.close(fd)
        os.close(root_fd)

def _manifest_json(path: Path) -> dict:
    if path.is_symlink() or not path.is_file():
        raise SFSSException("pack manifest must be a regular non-symlink file")
    raw = path.read_bytes()
    if len(raw) > 4 * 1024 * 1024 or raw.startswith(b"\xef\xbb\xbf"):
        raise SFSSException("pack manifest exceeds 4 MiB or contains UTF-8 BOM")
    try:
        value = json.loads(raw.decode("utf-8", "strict"), object_pairs_hook=_pairs_no_duplicates,
                           parse_constant=lambda token: (_ for _ in ()).throw(SFSSException(f"invalid JSON constant: {token}")))
    except (UnicodeDecodeError, json.JSONDecodeError, RecursionError, ValueError) as exc:
        raise SFSSException(f"invalid pack manifest JSON: {exc}") from exc
    if not isinstance(value, dict):
        raise SFSSException("pack manifest must be a JSON object")
    return value

def pack_master(root: Path, manifest_path: Path, output: Path) -> dict:
    spec = _manifest_json(manifest_path)
    _exact_keys(spec, {"schema", "project_id", "revision", "files"}, 1)
    if spec["schema"] != "sfss-pack/1":
        raise SFSSException("unsupported pack manifest schema")
    if not isinstance(spec["project_id"], str) or not spec["project_id"]:
        raise SFSSException("pack project_id must be non-empty")
    if not isinstance(spec["revision"], str) or not spec["revision"]:
        raise SFSSException("pack revision must be non-empty")
    if not isinstance(spec["files"], list) or not spec["files"] or len(spec["files"]) > MAX_FILES:
        raise SFSSException("pack manifest files must be a non-empty bounded array")

    root = root.resolve(strict=True)
    files, blobs = [], {}
    for index, item in enumerate(spec["files"], 1):
        if not isinstance(item, dict):
            raise SFSSException(f"pack entry {index}: expected object")
        _exact_keys(item, {"path", "kind", "language", "mode", "owner", "generated", "depends"}, index)
        rel = validate_path(item["path"], index)
        if not isinstance(item["kind"], str) or item["kind"] not in KINDS:
            raise SFSSException(f"pack entry {rel}: invalid kind")
        if not isinstance(item["language"], str) or not item["language"] or len(item["language"]) > 32:
            raise SFSSException(f"pack entry {rel}: invalid language")
        if not isinstance(item["mode"], str) or item["mode"] not in ALLOWED_MODES:
            raise SFSSException(f"pack entry {rel}: mode is not allowlisted")
        if not isinstance(item["owner"], str) or not item["owner"] or len(item["owner"]) > 128:
            raise SFSSException(f"pack entry {rel}: invalid owner")
        if type(item["generated"]) is not bool:
            raise SFSSException(f"pack entry {rel}: generated must be boolean")
        if not isinstance(item["depends"], list) or any(not isinstance(x, str) for x in item["depends"]):
            raise SFSSException(f"pack entry {rel}: depends must be an array")
        depends = [validate_path(x, index) for x in item["depends"]]
        if depends != sorted(set(depends)):
            raise SFSSException(f"pack entry {rel}: dependencies must be sorted and unique")

        data = _read_regular_file_no_follow(root, rel)
        try:
            text = data.decode("utf-8", "strict")
        except UnicodeDecodeError as exc:
            raise SFSSException(f"binary/non-UTF-8 source must use the external asset registry: {rel}") from exc
        if "\x00" in text:
            raise SFSSException(f"NUL byte rejected in text source: {rel}")
        findings = secret_findings(text)
        if findings:
            raise SFSSException(f"suspected secret in {rel}; categories={findings}; value suppressed")
        digest = _sha256(data)
        blob_id = "sha256:" + digest
        blobs[blob_id] = data
        files.append({"record":"file","path":rel,"kind":item["kind"],"language":item["language"],
                      "mode":item["mode"],"owner":item["owner"],"generated":item["generated"],
                      "blob_id":blob_id,"bytes":len(data),"sha256":digest,"depends":depends})

    paths = [item["path"] for item in files]
    if paths != sorted(paths) or len(paths) != len(set(paths)) or len({p.casefold() for p in paths}) != len(paths):
        raise SFSSException("pack manifest file paths must be sorted, unique and case-fold collision-free")
    path_set, folded = set(paths), {p.casefold() for p in paths}
    for rel in paths:
        parts = rel.split("/")
        for i in range(1, len(parts)):
            prefix = "/".join(parts[:i])
            if prefix in path_set or prefix.casefold() in folded:
                raise SFSSException(f"file/directory prefix collision at {rel}")
    for item in files:
        missing = set(item["depends"]) - path_set
        if missing:
            raise SFSSException(f"unresolved dependencies for {item['path']}: {sorted(missing)}")

    records = []
    for blob_id, data in sorted(blobs.items()):
        digest = blob_id.split(":", 1)[1]
        records.append({"record":"blob","blob_id":blob_id,"encoding":"base64","bytes":len(data),
                        "sha256":digest,"data":base64.b64encode(data).decode("ascii")})
    records.extend(files)
    record_bytes = b"".join(json.dumps(item, ensure_ascii=False, sort_keys=True, separators=(",", ":")).encode("utf-8") + b"\n" for item in records)
    if any(len(line) > MAX_LINE_BYTES for line in record_bytes.splitlines(keepends=True)):
        raise SFSSException("a generated JSONL record exceeds the line limit")
    manifest = {"record":"manifest","schema":SCHEMA,"project_id":spec["project_id"],
                "revision":spec["revision"],"file_count":len(files),"blob_count":len(blobs),
                "tombstone_count":0,"records_sha256":_sha256(record_bytes)}
    output_bytes = json.dumps(manifest, sort_keys=True, separators=(",", ":")).encode("utf-8") + b"\n" + record_bytes
    if len(output_bytes) > MAX_MASTER_BYTES:
        raise SFSSException("generated master exceeds total byte limit")

    if output.name in ("", ".", "..") or output.exists() or output.is_symlink():
        raise SFSSException("output must be a new named file; replacement is not supported by pack v1")
    parent = output.parent.resolve(strict=True)
    output = parent / output.name
    fd, temp_name = tempfile.mkstemp(prefix=f".{output.name}.sfss-", dir=parent)
    temp_path = Path(temp_name)
    try:
        with os.fdopen(fd, "wb") as stream:
            stream.write(output_bytes)
            stream.flush()
            os.fsync(stream.fileno())
        os.chmod(temp_path, 0o644)
        _rename_noreplace(temp_path, output)
        verified = load_master(output)
        return {"output":str(output),"files":len(verified["files"]),"blobs":len(verified["blobs"]),
                "bytes":len(output_bytes),"sha256":_sha256(output_bytes)}
    except Exception:
        if temp_path.exists():
            temp_path.unlink()
        raise

def main(argv=None) -> int:
    parser = argparse.ArgumentParser(description="Validate and safely extract an SFSS JSONL source master")
    sub = parser.add_subparsers(dest="command", required=True)
    pack = sub.add_parser("pack")
    pack.add_argument("--root", type=Path, required=True)
    pack.add_argument("--manifest", type=Path, required=True)
    pack.add_argument("--output", type=Path, required=True)
    for name in ("validate", "extract", "check-drift"):
        p = sub.add_parser(name)
        p.add_argument("master", type=Path)
        if name == "extract":
            p.add_argument("--root", type=Path, required=True)
            p.add_argument("--apply", action="store_true", help="perform extraction; default is dry-run")
        elif name == "check-drift":
            p.add_argument("--root", type=Path, required=True)
    args = parser.parse_args(argv)
    try:
        if args.command == "pack":
            print(json.dumps(pack_master(args.root, args.manifest, args.output), ensure_ascii=False))
            return 0
        data = load_master(args.master)
        if args.command == "validate":
            print(json.dumps({"valid": True, "files": len(data["files"]), "blobs": len(data["blobs"]), "tombstones": len(data["tombstones"])}))
        elif args.command == "extract":
            print(json.dumps(extract(data, args.root, apply=args.apply)))
        else:
            issues = check_drift(data, args.root)
            print(json.dumps({"clean": not issues, "issues": issues}, ensure_ascii=False))
            return 4 if issues else 0
        return 0
    except (SFSSException, OSError) as exc:
        print(f"SFSS ERROR: {exc}", file=sys.stderr)
        return 2

if __name__ == "__main__":
    raise SystemExit(main())
