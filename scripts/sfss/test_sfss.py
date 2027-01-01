import base64
import hashlib
import json
import tempfile
import unittest
from pathlib import Path
import sfss

def make_master(path: Path, file_records=None, blob_data=None, tombstones=None, raw_records=None):
    file_records, blob_data, tombstones = file_records or [], blob_data or {}, tombstones or []
    if raw_records is not None:
        records = raw_records
    else:
        records = []
        for digest, data in sorted(blob_data.items()):
            records.append({"record":"blob","blob_id":"sha256:"+digest,"encoding":"base64","bytes":len(data),"sha256":digest,"data":base64.b64encode(data).decode()})
        records.extend(sorted(file_records,key=lambda x:x["path"]))
        records.extend(sorted(tombstones,key=lambda x:x["path"]))
    rest = b"".join(json.dumps(r,sort_keys=True,separators=(",",":")).encode()+b"\n" for r in records)
    manifest = {"record":"manifest","schema":"sfss/1","project_id":"test-project","revision":"test-revision","file_count":len(file_records),"blob_count":len(blob_data),"tombstone_count":len(tombstones),"records_sha256":hashlib.sha256(rest).hexdigest()}
    path.write_bytes(json.dumps(manifest,sort_keys=True,separators=(",",":")).encode()+b"\n"+rest)

def file_record(path,data,blob_id=None,depends=None):
    digest=hashlib.sha256(data).hexdigest()
    return {"record":"file","path":path,"kind":"source","language":"text","mode":"0644","owner":"test-module","generated":False,"blob_id":blob_id or "sha256:"+digest,"bytes":len(data),"sha256":digest,"depends":depends or []}

class SFSSTests(unittest.TestCase):
    def setUp(self):
        self.tmp=tempfile.TemporaryDirectory()
        self.root=Path(self.tmp.name)
        self.master=self.root/"master.jsonl"

    def tearDown(self):
        self.tmp.cleanup()

    def test_valid_deduplicated_master_round_trip(self):
        data=b"<?php\r\necho 'ok';\r\n"
        digest=hashlib.sha256(data).hexdigest()
        make_master(self.master,[file_record("a.php",data),file_record("nested/b.php",data)],{digest:data})
        parsed=sfss.load_master(self.master)
        target=self.root/"extracted"
        dry=sfss.extract(parsed,target,apply=False)
        self.assertTrue(dry["dry_run"])
        self.assertFalse(target.exists())
        sfss.extract(parsed,target,apply=True)
        self.assertEqual((target/"a.php").read_bytes(),data)
        self.assertEqual((target/"nested/b.php").read_bytes(),data)
        self.assertEqual(sfss.check_drift(parsed,target),[])

    def test_traversal_rejected(self):
        data=b"x"; digest=hashlib.sha256(data).hexdigest()
        make_master(self.master,[file_record("../escape",data)],{digest:data})
        with self.assertRaises(sfss.SFSSException): sfss.load_master(self.master)

    def test_duplicate_json_key_rejected(self):
        digest=b"0"*64
        raw=b'{"record":"blob","record":"blob","blob_id":"sha256:'+digest+b'","encoding":"base64","bytes":0,"sha256":"'+digest+b'","data":""}\n'
        manifest={"record":"manifest","schema":"sfss/1","project_id":"test-project","revision":"test-revision","file_count":0,"blob_count":1,"tombstone_count":0,"records_sha256":hashlib.sha256(raw).hexdigest()}
        self.master.write_bytes(json.dumps(manifest,separators=(",",":")).encode()+b"\n"+raw)
        with self.assertRaisesRegex(sfss.SFSSException,"duplicate JSON key"): sfss.load_master(self.master)

    def test_bad_base64_rejected(self):
        digest=hashlib.sha256(b"").hexdigest()
        record={"record":"blob","blob_id":"sha256:"+digest,"encoding":"base64","bytes":0,"sha256":digest,"data":"%%%"}
        make_master(self.master,raw_records=[record])
        with self.assertRaises(sfss.SFSSException): sfss.load_master(self.master)

    def test_manifest_digest_mismatch_rejected(self):
        data=b"hello"; digest=hashlib.sha256(data).hexdigest()
        make_master(self.master,[file_record("hello.txt",data)],{digest:data})
        self.master.write_bytes(self.master.read_bytes().replace(b'"records_sha256":"',b'"records_sha256":"f',1))
        with self.assertRaises(sfss.SFSSException): sfss.load_master(self.master)

    def test_casefold_collision_rejected(self):
        a,b=b"a",b"b"; da,db=hashlib.sha256(a).hexdigest(),hashlib.sha256(b).hexdigest()
        make_master(self.master,[file_record("Readme",a),file_record("README",b)],{da:a,db:b})
        with self.assertRaisesRegex(sfss.SFSSException,"case-fold"): sfss.load_master(self.master)

    def test_file_directory_prefix_collision_rejected(self):
        a,b=b"a",b"b"; da,db=hashlib.sha256(a).hexdigest(),hashlib.sha256(b).hexdigest()
        make_master(self.master,[file_record("a",a),file_record("a/b",b)],{da:a,db:b})
        with self.assertRaisesRegex(sfss.SFSSException,"prefix collision"): sfss.load_master(self.master)

    def test_existing_target_refused(self):
        data=b"x"; digest=hashlib.sha256(data).hexdigest()
        make_master(self.master,[file_record("x",data)],{digest:data})
        parsed=sfss.load_master(self.master); target=self.root/"existing"; target.mkdir()
        with self.assertRaisesRegex(sfss.SFSSException,"new named directory"): sfss.extract(parsed,target,apply=True)

    def test_unresolved_dependency_rejected(self):
        data=b"x"; digest=hashlib.sha256(data).hexdigest()
        make_master(self.master,[file_record("x",data,depends=["missing.php"])],{digest:data})
        with self.assertRaisesRegex(sfss.SFSSException,"unresolved dependencies"): sfss.load_master(self.master)

    def test_crlf_record_stream_rejected(self):
        data=b"x"; digest=hashlib.sha256(data).hexdigest()
        make_master(self.master,[file_record("x",data)],{digest:data})
        self.master.write_bytes(self.master.read_bytes().replace(b"\n",b"\r\n"))
        with self.assertRaisesRegex(sfss.SFSSException,"CR/CRLF"): sfss.load_master(self.master)


    def test_bad_blob_hash_rejected(self):
        data=b"z"; wrong=hashlib.sha256(b"x").hexdigest()
        record={"record":"blob","blob_id":"sha256:"+wrong,"encoding":"base64","bytes":1,"sha256":wrong,"data":base64.b64encode(data).decode()}
        make_master(self.master,raw_records=[record])
        with self.assertRaisesRegex(sfss.SFSSException,"SHA-256 mismatch"): sfss.load_master(self.master)

    def test_unreferenced_blob_rejected(self):
        data=b"orphan"; digest=hashlib.sha256(data).hexdigest()
        make_master(self.master,blob_data={digest:data})
        with self.assertRaisesRegex(sfss.SFSSException,"unreferenced blob"): sfss.load_master(self.master)

    def test_malformed_kind_type_rejected_without_crashing(self):
        data=b"x"; digest=hashlib.sha256(data).hexdigest()
        record=file_record("x",data); record["kind"]=[]
        make_master(self.master,[record],{digest:data})
        with self.assertRaisesRegex(sfss.SFSSException,"invalid file kind"): sfss.load_master(self.master)

    def test_drift_detects_symlink_ancestor(self):
        data=b"x"; digest=hashlib.sha256(data).hexdigest()
        make_master(self.master,[file_record("dir/file.txt",data)],{digest:data})
        parsed=sfss.load_master(self.master)
        root=self.root/"drift-root"; outside=self.root/"outside"
        root.mkdir(); outside.mkdir()
        (outside/"file.txt").write_bytes(data)
        (root/"dir").symlink_to(outside,target_is_directory=True)
        self.assertTrue(any("unsafe-symlink-ancestor" in issue for issue in sfss.check_drift(parsed,root)))


    def _write_pack_manifest(self, entries):
        manifest=self.root/"pack-manifest.json"
        manifest.write_text(json.dumps({"schema":"sfss-pack/1","project_id":"test-project","revision":"fixture-revision","files":entries},separators=(",",":")),encoding="utf-8")
        return manifest

    def _pack_entry(self,path):
        return {"path":path,"kind":"source","language":"php","mode":"0644","owner":"test-module","generated":False,"depends":[]}

    def test_pack_validate_extract_full_fixture_round_trip(self):
        root=self.root/"source"; root.mkdir()
        data=b"<?php\r\necho 'deduplicated';\r\n"
        (root/"a.php").write_bytes(data); (root/"b.php").write_bytes(data)
        manifest=self._write_pack_manifest([self._pack_entry("a.php"),self._pack_entry("b.php")])
        output=self.root/"SINGLE_SOURCE_OF_TRUTH.jsonl"
        result=sfss.pack_master(root,manifest,output)
        self.assertEqual(result["files"],2)
        self.assertEqual(result["blobs"],1)
        validated=sfss.load_master(output)
        target=self.root/"round-trip"
        sfss.extract(validated,target,apply=True)
        self.assertEqual((target/"a.php").read_bytes(),data)
        self.assertEqual((target/"b.php").read_bytes(),data)
        self.assertEqual(sfss.check_drift(validated,target),[])

    def test_pack_rejects_high_confidence_secret_without_echoing_value(self):
        root=self.root/"source"; root.mkdir()
        secret="ghp_"+"AbC123"*7
        (root/"config.php").write_text("<?php $token='"+secret+"';",encoding="utf-8")
        manifest=self._write_pack_manifest([self._pack_entry("config.php")])
        output=self.root/"master.jsonl"
        with self.assertRaisesRegex(sfss.SFSSException,"suspected secret") as caught:
            sfss.pack_master(root,manifest,output)
        self.assertNotIn(secret,str(caught.exception))
        self.assertFalse(output.exists())

    def test_pack_rejects_binary_source(self):
        root=self.root/"source"; root.mkdir()
        (root/"image.bin").write_bytes(b"\x00\xff\x00")
        manifest=self._write_pack_manifest([self._pack_entry("image.bin")])
        with self.assertRaisesRegex(sfss.SFSSException,"binary/non-UTF-8"):
            sfss.pack_master(root,manifest,self.root/"master.jsonl")

    def test_pack_rejects_symlink_source(self):
        root=self.root/"source"; root.mkdir()
        real=self.root/"real.php"; real.write_text("<?php echo 1;",encoding="utf-8")
        (root/"linked.php").symlink_to(real)
        manifest=self._write_pack_manifest([self._pack_entry("linked.php")])
        with self.assertRaises(sfss.SFSSException):
            sfss.pack_master(root,manifest,self.root/"master.jsonl")


    def test_repeated_character_github_placeholder_is_not_a_secret_finding(self):
        text='placeholder="ghp_' + ("A"*36) + '"'
        self.assertEqual(sfss.secret_findings(text),[])

if __name__=="__main__":
    unittest.main(verbosity=2)
