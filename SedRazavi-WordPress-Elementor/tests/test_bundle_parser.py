import hashlib
import json
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path

PARSER = Path(__file__).resolve().parents[1] / "tools" / "sedrazavi_bundle.py"


def make_bundle(path, files, manifest_overrides=None):
    entries = []
    payloads = []
    for name, data in files:
        digest = hashlib.sha256(data).hexdigest()
        entries.append({
            "path": name, "kind": "text", "encoding": "utf8",
            "byte_length": len(data), "sha256": digest, "required": True
        })
        payloads.append((name, data, digest))
    manifest = {"bundle_format_version": 1, "files": entries}
    if manifest_overrides:
        manifest.update(manifest_overrides)
    raw = json.dumps(manifest, ensure_ascii=False, separators=(",", ":")).encode()
    chunks = [
        b"SEDRAZAVI_BUNDLE/1\n",
        f"@@@MANIFEST|{len(raw)}|{hashlib.sha256(raw).hexdigest()}\n".encode(),
        raw, b"\n"
    ]
    for name, data, digest in payloads:
        chunks.extend([
            f"@@@FILE|{name}|utf8|{len(data)}|{digest}|text\n".encode(),
            data, b"\n"
        ])
    chunks.append(b"@@@END_BUNDLE\n")
    path.write_bytes(b"".join(chunks))


class BundleParserTests(unittest.TestCase):
    def run_parser(self, bundle, output, *args):
        return subprocess.run(
            [sys.executable, str(PARSER), str(bundle), "--output", str(output), *args],
            capture_output=True, text=True
        )

    def test_valid_bundle_extracts_atomically(self):
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp)
            bundle, output = root / "bundle.md", root / "out"
            make_bundle(bundle, [("folder/hello.txt", "سلام".encode())])
            result = self.run_parser(bundle, output)
            self.assertEqual(result.returncode, 0, result.stderr)
            self.assertEqual((output / "folder/hello.txt").read_text(), "سلام")

    def test_dry_run_writes_nothing(self):
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp)
            bundle, output = root / "bundle.md", root / "out"
            make_bundle(bundle, [("hello.txt", b"hello")])
            result = self.run_parser(bundle, output, "--dry-run")
            self.assertEqual(result.returncode, 0, result.stderr)
            self.assertFalse(output.exists())

    def test_path_traversal_is_rejected(self):
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp)
            bundle, output = root / "bundle.md", root / "out"
            make_bundle(bundle, [("../escape.txt", b"bad")])
            result = self.run_parser(bundle, output)
            self.assertNotEqual(result.returncode, 0)
            self.assertFalse((root / "escape.txt").exists())
            self.assertFalse(output.exists())

    def test_existing_destination_is_never_overwritten(self):
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp)
            bundle, output = root / "bundle.md", root / "out"
            output.mkdir()
            (output / "keep.txt").write_text("keep")
            make_bundle(bundle, [("new.txt", b"new")])
            result = self.run_parser(bundle, output)
            self.assertNotEqual(result.returncode, 0)
            self.assertEqual((output / "keep.txt").read_text(), "keep")

    def test_payload_kind_mismatch_is_rejected(self):
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp)
            bundle, output = root / "bundle.md", root / "out"
            make_bundle(bundle, [("hello.txt", b"hello")])
            bundle.write_bytes(bundle.read_bytes().replace(b"|text\n", b"|other\n", 1))
            result = self.run_parser(bundle, output)
            self.assertNotEqual(result.returncode, 0)
            self.assertFalse(output.exists())

    def test_payload_hash_corruption_is_rejected(self):
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp)
            bundle, output = root / "bundle.md", root / "out"
            make_bundle(bundle, [("hello.txt", b"hello")])
            raw = bundle.read_bytes().replace(b"hello", b"jello", 1)
            bundle.write_bytes(raw)
            result = self.run_parser(bundle, output)
            self.assertNotEqual(result.returncode, 0)
            self.assertFalse(output.exists())


    def test_empty_payload_is_preserved(self):
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp)
            bundle, output = root / "bundle.md", root / "out"
            make_bundle(bundle, [("empty.txt", b"")])
            result = self.run_parser(bundle, output)
            self.assertEqual(result.returncode, 0, result.stderr)
            self.assertEqual((output / "empty.txt").read_bytes(), b"")

    def test_payload_can_contain_bundle_markers_and_terminal_newline(self):
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp)
            bundle, output = root / "bundle.md", root / "out"
            payload = b"alpha\\n@@@FILE|fake|utf8|0|deadbeef|text\\n@@@END_BUNDLE\\n"
            make_bundle(bundle, [("marker.txt", payload)])
            result = self.run_parser(bundle, output)
            self.assertEqual(result.returncode, 0, result.stderr)
            self.assertEqual((output / "marker.txt").read_bytes(), payload)

    def test_windows_drive_path_is_rejected(self):
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp)
            bundle, output = root / "bundle.md", root / "out"
            make_bundle(bundle, [("C:/outside.txt", b"bad")])
            result = self.run_parser(bundle, output)
            self.assertNotEqual(result.returncode, 0)
            self.assertFalse(output.exists())

    def test_case_colliding_paths_are_rejected(self):
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp)
            bundle, output = root / "bundle.md", root / "out"
            make_bundle(bundle, [("Assets/logo.svg", b"a"), ("assets/Logo.svg", b"b")])
            result = self.run_parser(bundle, output)
            self.assertNotEqual(result.returncode, 0)
            self.assertFalse(output.exists())

    def test_missing_payload_framing_lf_is_rejected(self):
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp)
            bundle, output = root / "bundle.md", root / "out"
            make_bundle(bundle, [("hello.txt", b"hello")])
            raw = bundle.read_bytes().replace(b"hello\\n@@@END_BUNDLE", b"hello@@@END_BUNDLE")
            bundle.write_bytes(raw)
            result = self.run_parser(bundle, output)
            self.assertNotEqual(result.returncode, 0)
            self.assertFalse(output.exists())


if __name__ == "__main__":
    unittest.main()
