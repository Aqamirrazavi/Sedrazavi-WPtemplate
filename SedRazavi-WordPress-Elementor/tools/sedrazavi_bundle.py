#!/usr/bin/env python3
"""Validate and atomically extract a SEDRAZAVI_BUNDLE/1 archive.

Python 3.9+, standard library only. Extraction refuses an existing destination.
"""
import argparse
import base64
import hashlib
import json
import os
import re
import shutil
import sys
import tempfile
from pathlib import Path, PurePosixPath

MAGIC = "SEDRAZAVI_BUNDLE/1"
MAX_MANIFEST = 1_000_000
MAX_FILES = 500
MAX_FILE_PAYLOAD = 10_000_000
MAX_TOTAL_PAYLOAD = 50_000_000
HEX64 = re.compile(r"^[0-9a-f]{64}$")
DRIVE = re.compile(r"^[A-Za-z]:")


def read_line(stream):
    raw = stream.readline()
    if not raw or not raw.endswith(b"\n") or raw.endswith(b"\r\n"):
        raise ValueError("Invalid header line: expected LF")
    try:
        return raw[:-1].decode("ascii")
    except UnicodeDecodeError as exc:
        raise ValueError("Headers must be ASCII") from exc


def read_payload(stream, length):
    if length < 0:
        raise ValueError("Negative payload length")
    payload = stream.read(length)
    if len(payload) != length:
        raise ValueError("Truncated payload")
    if stream.read(1) != b"\n":
        raise ValueError("Missing LF framing separator")
    return payload


def parse_length(value, label):
    if not value.isdecimal() or (len(value) > 1 and value.startswith("0")):
        raise ValueError("Invalid " + label)
    number = int(value)
    if number > MAX_TOTAL_PAYLOAD:
        raise ValueError(label + " exceeds configured size limit")
    return number


def safe_relative_path(name):
    if not isinstance(name, str) or not name or "\\" in name or "\x00" in name:
        raise ValueError("Invalid path")
    if name.startswith("/") or DRIVE.match(name):
        raise ValueError("Absolute/drive path rejected: " + name)
    pure = PurePosixPath(name)
    parts = name.split("/")
    if pure.is_absolute() or any(p in ("", ".", "..") for p in parts):
        raise ValueError("Unsafe path: " + name)
    # Reject Windows device names and trailing dots/spaces even on non-Windows hosts.
    for part in parts:
        stem = part.split(".", 1)[0].upper()
        if part.endswith((".", " ")) or stem in {
            "CON", "PRN", "AUX", "NUL",
            *(f"COM{i}" for i in range(1, 10)),
            *(f"LPT{i}" for i in range(1, 10)),
        }:
            raise ValueError("Windows-reserved path component: " + name)
    return parts


def validate_manifest(manifest):
    if not isinstance(manifest, dict) or manifest.get("bundle_format_version") != 1:
        raise ValueError("Unsupported manifest schema")
    files = manifest.get("files")
    if not isinstance(files, list) or not files or len(files) > MAX_FILES:
        raise ValueError("Invalid manifest file list")
    result = {}
    total = 0
    for item in files:
        if not isinstance(item, dict):
            raise ValueError("Invalid manifest file entry")
        name = item.get("path")
        safe_relative_path(name)
        if name in result:
            raise ValueError("Duplicate manifest path: " + name)
        enc = item.get("encoding")
        kind = item.get("kind")
        length = item.get("byte_length")
        digest = item.get("sha256")
        if enc not in ("utf8", "base64") or not isinstance(kind, str) or not kind:
            raise ValueError("Unsupported encoding or missing kind: " + name)
        if not isinstance(length, int) or isinstance(length, bool) or length < 0 or length > MAX_FILE_PAYLOAD:
            raise ValueError("Invalid file length: " + name)
        if not isinstance(digest, str) or not HEX64.fullmatch(digest):
            raise ValueError("Invalid file hash: " + name)
        total += length
        if total > MAX_TOTAL_PAYLOAD:
            raise ValueError("Bundle exceeds total size limit")
        if enc == "base64":
            decoded_length = item.get("decoded_byte_length")
            decoded_hash = item.get("decoded_sha256")
            if not isinstance(decoded_length, int) or decoded_length < 0 or decoded_length > MAX_FILE_PAYLOAD:
                raise ValueError("Invalid decoded length: " + name)
            if not isinstance(decoded_hash, str) or not HEX64.fullmatch(decoded_hash):
                raise ValueError("Invalid decoded hash: " + name)
        result[name] = item
    return result


def validate_bundle(bundle_path):
    files = {}
    with open(bundle_path, "rb") as stream:
        if read_line(stream) != MAGIC:
            raise ValueError("Unsupported bundle magic")
        header = read_line(stream).split("|")
        if len(header) != 3 or header[0] != "@@@MANIFEST":
            raise ValueError("Invalid manifest header")
        manifest_length = parse_length(header[1], "manifest length")
        if manifest_length > MAX_MANIFEST:
            raise ValueError("Manifest too large")
        manifest_bytes = read_payload(stream, manifest_length)
        if not HEX64.fullmatch(header[2]) or hashlib.sha256(manifest_bytes).hexdigest() != header[2]:
            raise ValueError("Manifest hash mismatch")
        manifest = json.loads(manifest_bytes.decode("utf-8"))
        expected = validate_manifest(manifest)
        total = 0
        while True:
            line = read_line(stream)
            if line == "@@@END_BUNDLE":
                if stream.read(1):
                    raise ValueError("Trailing data after bundle end")
                break
            fields = line.split("|")
            if len(fields) != 6 or fields[0] != "@@@FILE":
                raise ValueError("Invalid file record header")
            _, name, encoding, length_text, digest, kind = fields
            safe_relative_path(name)
            if name in files:
                raise ValueError("Duplicate file record: " + name)
            length = parse_length(length_text, "file length")
            if length > MAX_FILE_PAYLOAD:
                raise ValueError("File too large: " + name)
            total += length
            if total > MAX_TOTAL_PAYLOAD:
                raise ValueError("Bundle exceeds total size limit")
            if not HEX64.fullmatch(digest):
                raise ValueError("Invalid record hash: " + name)
            payload = read_payload(stream, length)
            if hashlib.sha256(payload).hexdigest() != digest:
                raise ValueError("Payload hash mismatch: " + name)
            meta = expected.get(name)
            if meta is None:
                raise ValueError("Unlisted file record: " + name)
            if (encoding != meta["encoding"] or kind != meta["kind"]
                    or length != meta["byte_length"] or digest != meta["sha256"]):
                raise ValueError("Manifest/record metadata mismatch: " + name)
            if encoding == "utf8":
                data = payload
                data.decode("utf-8")
            elif encoding == "base64":
                try:
                    data = base64.b64decode(payload, validate=True)
                except Exception as exc:
                    raise ValueError("Invalid Base64 payload: " + name) from exc
                if (len(data) != meta["decoded_byte_length"]
                        or hashlib.sha256(data).hexdigest() != meta["decoded_sha256"]):
                    raise ValueError("Decoded payload verification failed: " + name)
            else:
                raise ValueError("Unsupported encoding: " + encoding)
            files[name] = data
    if set(files) != set(expected):
        raise ValueError("Manifest/record path set mismatch")
    return files


def extract_atomically(files, output):
    destination = Path(output).expanduser()
    parent = destination.parent.resolve(strict=True)
    destination = parent / destination.name
    if destination.exists() or destination.is_symlink():
        raise ValueError("Destination already exists; choose a new empty path")
    stage = Path(tempfile.mkdtemp(prefix=".sedrazavi-stage-", dir=str(parent)))
    try:
        for name, data in files.items():
            parts = safe_relative_path(name)
            target = stage.joinpath(*parts)
            target.parent.mkdir(parents=True, exist_ok=True)
            # Staging is freshly created; reject any unexpected symlink before writing.
            cursor = stage
            for part in parts[:-1]:
                cursor = cursor / part
                if cursor.is_symlink():
                    raise ValueError("Symlink in staging path")
            if target.exists() or target.is_symlink():
                raise ValueError("Unexpected path collision: " + name)
            with open(target, "xb") as stream:
                stream.write(data)
        if destination.exists() or destination.is_symlink():
            raise ValueError("Destination appeared during extraction")
        os.replace(str(stage), str(destination))
    except Exception:
        shutil.rmtree(stage, ignore_errors=True)
        raise


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("bundle")
    parser.add_argument("--output", default="sedrazavi-build")
    parser.add_argument("--dry-run", action="store_true")
    args = parser.parse_args()
    files = validate_bundle(args.bundle)
    if args.dry_run:
        for name, data in files.items():
            print("VALID", name, len(data))
        print("Validated", len(files), "files; no files written")
        return
    extract_atomically(files, args.output)
    print("Validated and atomically extracted", len(files), "files")


if __name__ == "__main__":
    try:
        main()
    except Exception as error:
        print("ERROR:", error, file=sys.stderr)
        sys.exit(2)
