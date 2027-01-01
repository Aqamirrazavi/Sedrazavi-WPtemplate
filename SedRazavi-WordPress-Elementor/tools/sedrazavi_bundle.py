#!/usr/bin/env python3
"""Validate and safely extract a SedRazavi source bundle (Python 3.9+, stdlib only)."""
import argparse
import hashlib
import json
import os
import re
import shutil
import sys
import tempfile
from pathlib import Path, PurePosixPath

MAGIC = "SEDRAZAVI_BUNDLE/1"
MAX_MANIFEST = 2 * 1024 * 1024
MAX_FILE = 16 * 1024 * 1024
MAX_TOTAL = 64 * 1024 * 1024
MAX_FILES = 1000


def read_line(stream):
    raw = stream.readline(4097)
    if not raw or len(raw) > 4096 or not raw.endswith(b"\n"):
        raise ValueError("Invalid, missing, or oversized LF header")
    try:
        return raw[:-1].decode("ascii")
    except UnicodeDecodeError as exc:
        raise ValueError("Header must be ASCII") from exc


def read_exact(stream, length):
    if length < 0 or length > MAX_TOTAL:
        raise ValueError("Payload length outside allowed limit")
    data = stream.read(length)
    if len(data) != length or stream.read(1) != b"\n":
        raise ValueError("Truncated payload or missing framing LF")
    return data


def safe_relative_path(name):
    if not isinstance(name, str) or not name or "\x00" in name or "\\" in name:
        raise ValueError("Invalid path")
    if name.startswith("/") or re.match(r"^[A-Za-z]:", name):
        raise ValueError("Absolute paths are forbidden")
    parts = name.split("/")
    if any(part in ("", ".", "..") for part in parts):
        raise ValueError("Unsafe path component")
    path = PurePosixPath(name)
    if path.is_absolute():
        raise ValueError("Absolute paths are forbidden")
    return parts


def parse_bundle(bundle_path):
    records = {}
    total = 0
    with open(bundle_path, "rb") as stream:
        if read_line(stream) != MAGIC:
            raise ValueError("Unsupported bundle format")
        header = read_line(stream).split("|")
        if len(header) != 3 or header[0] != "@@@MANIFEST":
            raise ValueError("Invalid manifest header")
        manifest_length = int(header[1])
        if manifest_length > MAX_MANIFEST:
            raise ValueError("Manifest too large")
        raw_manifest = read_exact(stream, manifest_length)
        if hashlib.sha256(raw_manifest).hexdigest() != header[2]:
            raise ValueError("Manifest hash mismatch")
        manifest = json.loads(raw_manifest.decode("utf-8"))
        if not isinstance(manifest, dict) or manifest.get("bundle_format_version") != 1:
            raise ValueError("Unsupported manifest schema")
        declared = manifest.get("files")
        if not isinstance(declared, list) or len(declared) > MAX_FILES:
            raise ValueError("Invalid manifest file list")
        declared_by_path = {}
        folded_paths = set()
        for item in declared:
            if not isinstance(item, dict):
                raise ValueError("Invalid manifest entry")
            name = item.get("path")
            safe_relative_path(name)
            folded = name.casefold()
            if name in declared_by_path or folded in folded_paths:
                raise ValueError("Duplicate or case-colliding manifest path: " + name)
            folded_paths.add(folded)
            declared_by_path[name] = item

        while True:
            line = read_line(stream)
            if line == "@@@END_BUNDLE":
                if stream.read(1):
                    raise ValueError("Trailing data after bundle terminator")
                break
            fields = line.split("|")
            if len(fields) != 6 or fields[0] != "@@@FILE":
                raise ValueError("Invalid file header")
            _, name, encoding, length_text, digest, kind = fields
            safe_relative_path(name)
            if name in records:
                raise ValueError("Duplicate payload path: " + name)
            if name not in declared_by_path:
                raise ValueError("Undeclared payload: " + name)
            length = int(length_text)
            if length > MAX_FILE:
                raise ValueError("File too large: " + name)
            total += length
            if total > MAX_TOTAL:
                raise ValueError("Bundle exceeds total size limit")
            data = read_exact(stream, length)
            if hashlib.sha256(data).hexdigest() != digest:
                raise ValueError("Payload hash mismatch: " + name)
            if encoding != "utf8":
                raise ValueError("Unsupported encoding: " + encoding)
            data.decode("utf-8")
            item = declared_by_path[name]
            if item.get("byte_length") != length or item.get("sha256") != digest:
                raise ValueError("Manifest/payload metadata mismatch: " + name)
            if item.get("encoding") != encoding:
                raise ValueError("Manifest encoding mismatch: " + name)
            if item.get("kind") != kind:
                raise ValueError("Manifest kind mismatch: " + name)
            records[name] = data

    if set(records) != set(declared_by_path):
        raise ValueError("Manifest and payload path sets differ")
    return records


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("bundle")
    parser.add_argument("--output", default="sedrazavi-build")
    parser.add_argument("--dry-run", action="store_true")
    args = parser.parse_args()

    records = parse_bundle(args.bundle)
    destination = Path(args.output).expanduser().absolute()
    if destination.exists():
        raise ValueError("Output path already exists; choose a new empty destination")
    parent = destination.parent
    parent.mkdir(parents=True, exist_ok=True)

    if args.dry_run:
        for name, data in sorted(records.items()):
            print("WOULD WRITE", name, len(data))
        print("Validated", len(records), "files; no files written")
        return

    staging = Path(tempfile.mkdtemp(prefix=".sedrazavi-stage-", dir=str(parent)))
    try:
        for name, data in records.items():
            parts = safe_relative_path(name)
            target = staging.joinpath(*parts)
            target.parent.mkdir(parents=True, exist_ok=True)
            target.write_bytes(data)
        # The destination must not exist. A same-filesystem rename publishes
        # the fully validated tree atomically instead of exposing partial files.
        if destination.exists():
            raise ValueError("Output path appeared during extraction")
        os.replace(str(staging), str(destination))
        print("Extracted", len(records), "validated files to", destination)
    except Exception:
        if staging.exists():
            shutil.rmtree(staging)
        raise


if __name__ == "__main__":
    try:
        main()
    except Exception as exc:
        print("ERROR:", exc, file=sys.stderr)
        sys.exit(2)
