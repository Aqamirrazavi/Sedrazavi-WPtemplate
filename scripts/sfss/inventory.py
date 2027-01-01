#!/usr/bin/env python3
"""Content-aware, redacted inventory for tracked Git files."""
from __future__ import annotations
import argparse, hashlib, json, mimetypes, os, stat, subprocess, sys
from collections import defaultdict
from pathlib import Path
import sfss

MAX_SCAN_FILE_BYTES = 12 * 1024 * 1024

def classify_path(path: str, is_text: bool, is_symlink: bool = False) -> str:
    lower=path.lower()
    if is_symlink:
        return "symlink_or_special"
    if lower.startswith(("public/","artifacts/")) or "/app-dist/" in lower or lower.startswith("app-dist/") or "/dist/" in lower or lower.endswith(".zip"):
        return "generated_or_package_candidate"
    if lower.startswith(("docs/","qa/","release/")):
        return "documentation_or_evidence"
    return "text_candidate" if is_text else "binary_or_unknown_candidate"

def inspect_bytes(path: str, data: bytes) -> dict:
    try:
        text=data.decode("utf-8","strict")
        is_text="\x00" not in text and sum(1 for ch in text if ord(ch)<32 and ch not in "\n\r\t\f") <= max(1,len(text)//100)
    except UnicodeDecodeError:
        text=""
        is_text=False
    findings=sorted({name for name,pattern in sfss.SECRET_PATTERNS if is_text and pattern.search(text)})
    mime,encoding=mimetypes.guess_type(path)
    if is_text and (not mime or mime.startswith("application/octet-stream")):
        mime="text/plain"
    return {
        "content_kind":"text" if is_text else "binary_or_unknown",
        "mime_guess":mime or "application/octet-stream",
        "content_encoding_guess":encoding,
        "sha256":hashlib.sha256(data).hexdigest(),
        "size_bytes":len(data),
        "secret_finding_categories":findings,
        "classification":classify_path(path,is_text),
    }

def tracked_paths(root: Path) -> list[str]:
    result=subprocess.run(["git","-C",str(root),"ls-files","-z"],check=True,capture_output=True)
    paths=[]
    for raw in result.stdout.split(b"\0"):
        if not raw:
            continue
        try:
            path=raw.decode("utf-8","strict")
        except UnicodeDecodeError as exc:
            raise sfss.SFSSException("tracked path is not valid UTF-8; inventory cannot safely normalize it") from exc
        sfss.validate_path(path,0)
        paths.append(path)
    return sorted(paths)

def build_inventory(root: Path) -> dict:
    root=root.resolve(strict=True)
    paths=tracked_paths(root)
    records=[]
    for rel in paths:
        candidate=root.joinpath(*rel.split("/"))
        try:
            mode=candidate.lstat().st_mode
        except FileNotFoundError:
            records.append({"path":rel,"classification":"missing_from_worktree","scan_error":"missing"})
            continue
        if stat.S_ISLNK(mode):
            records.append({"path":rel,"classification":"symlink_or_special","scan_error":"symlink"})
            continue
        if not stat.S_ISREG(mode):
            records.append({"path":rel,"classification":"symlink_or_special","scan_error":"not_regular_file"})
            continue
        if candidate.stat().st_size>MAX_SCAN_FILE_BYTES:
            records.append({"path":rel,"classification":"oversized_unscanned","size_bytes":candidate.stat().st_size,"scan_error":"over_limit"})
            continue
        try:
            data=sfss._read_regular_file_no_follow(root,rel)
        except (OSError,sfss.SFSSException):
            records.append({"path":rel,"classification":"scan_blocked","scan_error":"safe_read_failed"})
            continue
        item=inspect_bytes(rel,data)
        item["path"]=rel
        records.append(item)

    groups=defaultdict(list)
    totals=defaultdict(lambda:{"count":0,"bytes":0})
    for item in records:
        cls=item["classification"]
        totals[cls]["count"]+=1
        totals[cls]["bytes"]+=item.get("size_bytes",0)
        if item.get("sha256"):
            groups[item["sha256"]].append(item["path"])
    duplicates=[{"sha256":digest,"paths":sorted(paths)} for digest,paths in sorted(groups.items()) if len(paths)>1]
    try:
        revision=subprocess.run(["git","-C",str(root),"rev-parse","HEAD"],check=True,capture_output=True,text=True).stdout.strip()
    except subprocess.CalledProcessError:
        revision="unknown"
    return {
        "schema":"sfss-content-inventory/1",
        "snapshot":{"revision":revision,"tracked_files":len(paths),"root_label":"repository-root"},
        "summary":{"classification":dict(totals),"duplicate_blob_groups":len(duplicates),
                   "suspected_secret_files":sum(1 for item in records if item.get("secret_finding_categories"))},
        "duplicate_blob_groups":duplicates,
        "files":records,
        "privacy_note":"No file contents or suspected secret values are included. Secret findings are categories only and require human review."
    }

def main(argv=None):
    parser=argparse.ArgumentParser(description="Build a content-aware, redacted inventory of tracked Git files")
    parser.add_argument("--root",type=Path,default=Path.cwd())
    parser.add_argument("--output",type=Path)
    args=parser.parse_args(argv)
    try:
        result=build_inventory(args.root)
        rendered=json.dumps(result,ensure_ascii=False,sort_keys=True,indent=2)+"\n"
        if args.output:
            if args.output.exists() or args.output.is_symlink():
                raise sfss.SFSSException("inventory output must be a new file")
            args.output.parent.mkdir(parents=True,exist_ok=True)
            temp=args.output.with_name("."+args.output.name+".tmp")
            temp.write_text(rendered,encoding="utf-8",newline="\n")
            os.replace(temp,args.output)
        else:
            sys.stdout.write(rendered)
        return 0
    except (sfss.SFSSException,OSError,subprocess.CalledProcessError) as exc:
        print(f"INVENTORY ERROR: {exc}",file=sys.stderr)
        return 2

if __name__=="__main__":
    raise SystemExit(main())
