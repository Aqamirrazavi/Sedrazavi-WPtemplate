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
    if lower.startswith(("public/app-dist/","public/themes/","artifacts/","standalone-themes/")) or lower in {"src/data/wordpresspluginfiles.ts","src/data/wordpressthemefiles.ts"} or "/app-dist/" in lower or lower.startswith("app-dist/") or "/dist/" in lower or lower.endswith(".zip"):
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
    findings=sfss.secret_findings(text) if is_text else []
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
        try:
            data=sfss._read_regular_file_no_follow(root,rel)
        except FileNotFoundError:
            records.append({"path":rel,"classification":"missing_from_worktree","scan_error":"missing"})
            continue
        except sfss.SFSSException as exc:
            message=str(exc)
            if "symlink or non-directory" in message or "not a regular file" in message:
                cls,reason="symlink_or_special","unsafe_path"
            elif "exceeds per-file byte limit" in message:
                cls,reason="oversized_unscanned","over_limit"
            else:
                cls,reason="scan_blocked","safe_read_failed"
            records.append({"path":rel,"classification":cls,"scan_error":reason})
            continue
        except OSError:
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
            fd,temp_name=__import__("tempfile").mkstemp(prefix="."+args.output.name+".",dir=args.output.parent)
            temp=Path(temp_name)
            with os.fdopen(fd,"w",encoding="utf-8",newline="\n") as stream:
                stream.write(rendered)
                stream.flush()
                os.fsync(stream.fileno())
            sfss._rename_noreplace(temp,args.output)
        else:
            sys.stdout.write(rendered)
        return 0
    except (sfss.SFSSException,OSError,subprocess.CalledProcessError) as exc:
        print(f"INVENTORY ERROR: {exc}",file=sys.stderr)
        return 2

if __name__=="__main__":
    raise SystemExit(main())
