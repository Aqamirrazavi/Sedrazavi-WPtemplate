#!/usr/bin/env python3
"""SedRazavi bundle validator/extractor; Python 3.9+, standard library only."""
import argparse, hashlib, json, re, sys
from pathlib import Path
MAGIC="SEDRAZAVI_BUNDLE/1"
def line(f):
 b=f.readline()
 if not b or not b.endswith(b"\n"): raise ValueError("Invalid/missing LF header")
 return b[:-1].decode("ascii")
def exact(f,n):
 b=f.read(n)
 if len(b)!=n or f.read(1)!=b"\n": raise ValueError("Truncated payload or missing framing LF")
 return b
def main():
 a=argparse.ArgumentParser();a.add_argument("bundle");a.add_argument("--output",default="sedrazavi-build");a.add_argument("--dry-run",action="store_true");a.add_argument("--force",action="store_true");o=a.parse_args()
 with open(o.bundle,"rb") as f:
  if line(f)!=MAGIC: raise ValueError("Unsupported bundle")
  p=line(f).split("|")
  if len(p)!=3 or p[0]!="@@@MANIFEST": raise ValueError("Invalid manifest header")
  raw=exact(f,int(p[1]))
  if hashlib.sha256(raw).hexdigest()!=p[2]: raise ValueError("Manifest hash mismatch")
  m=json.loads(raw.decode("utf-8")); records={}
  while True:
   h=line(f)
   if h=="@@@END_BUNDLE":
    if f.read(1): raise ValueError("Trailing data")
    break
   p=h.split("|")
   if len(p)!=6 or p[0]!="@@@FILE": raise ValueError("Invalid file header")
   _,name,enc,n,digest,kind=p
   if name in records: raise ValueError("Duplicate path")
   data=exact(f,int(n))
   if hashlib.sha256(data).hexdigest()!=digest: raise ValueError("Hash mismatch: "+name)
   if enc!="utf8": raise ValueError("Unsupported encoding")
   data.decode("utf-8");records[name]=data
 expected={x["path"] for x in m["files"]}
 if expected!=set(records): raise ValueError("Manifest records mismatch")
 root=Path(o.output)
 if root.exists() and any(root.iterdir()) and not o.force: raise SystemExit("Output not empty; use a fresh folder or --force after backup")
 for name,data in records.items():
  q=name.replace("\\\\","/")
  if q.startswith("/") or re.match(r"^[A-Za-z]:",q) or any(x in ("..",".","") for x in q.split("/")) or "\\x00" in q: raise ValueError("Unsafe path: "+name)
  target=root.joinpath(*q.split("/"))
  if o.dry_run: print("WOULD WRITE",name,len(data));continue
  target.parent.mkdir(parents=True,exist_ok=True)
  if target.exists() and not o.force: raise ValueError("Refusing overwrite: "+str(target))
  target.write_bytes(data);print("WROTE",name,len(data))
 print("Validated",len(records),"files; dry-run" if o.dry_run else "files extracted")
if __name__=="__main__":
 try: main()
 except Exception as e: print("ERROR:",e,file=sys.stderr);sys.exit(2)
