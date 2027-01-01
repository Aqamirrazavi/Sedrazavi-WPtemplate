import base64
import hashlib
import importlib.util
import json
import tempfile
import unittest
from pathlib import Path

MODULE = Path(__file__).parents[1] / "tools" / "sedrazavi_bundle.py"
SPEC = importlib.util.spec_from_file_location("sedrazavi_bundle", MODULE)
bundle = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(bundle)


def sha(data):
    return hashlib.sha256(data).hexdigest()


def make_bundle(path, entries, corrupt_manifest=False, trailing=b""):
    manifest_files = []
    records = []
    for name, encoding, kind, payload, decoded in entries:
        item = {
            "path": name, "encoding": encoding, "kind": kind,
            "byte_length": len(payload), "sha256": sha(payload),
        }
        if encoding == "base64":
            item["decoded_byte_length"] = len(decoded)
            item["decoded_sha256"] = sha(decoded)
        manifest_files.append(item)
        records.append(
            b"@@@FILE|" + name.encode() + b"|" + encoding.encode() + b"|"
            + str(len(payload)).encode() + b"|" + sha(payload).encode()
            + b"|" + kind.encode() + b"\n" + payload + b"\n"
        )
    manifest = json.dumps({
        "bundle_format_version": 1, "files": manifest_files
    }, separators=(",", ":")).encode()
    digest = b"0" * 64 if corrupt_manifest else sha(manifest).encode()
    data = (b"SEDRAZAVI_BUNDLE/1\n@@@MANIFEST|" + str(len(manifest)).encode()
            + b"|" + digest + b"\n" + manifest + b"\n"
            + b"".join(records) + b"@@@END_BUNDLE\n" + trailing)
    path.write_bytes(data)


class BundleTests(unittest.TestCase):
    def test_utf8_empty_markers_and_newlines(self):
        with tempfile.TemporaryDirectory() as tmp:
            p = Path(tmp) / "bundle.md"
            payload = "سلام\n@@@FILE|inside\n".encode()
            make_bundle(p, [
                ("empty.txt", "utf8", "text", b"", b""),
                ("nested/fa.txt", "utf8", "text", payload, payload),
            ])
            result = bundle.validate_bundle(p)
            self.assertEqual(result["nested/fa.txt"], payload)
            self.assertEqual(result["empty.txt"], b"")

    def test_base64_round_trip(self):
        with tempfile.TemporaryDirectory() as tmp:
            p = Path(tmp) / "bundle.md"
            decoded = b"\x00\x01binary\xff"
            make_bundle(p, [("asset.bin", "base64", "binary",
                             base64.b64encode(decoded), decoded)])
            self.assertEqual(bundle.validate_bundle(p)["asset.bin"], decoded)

    def test_manifest_hash_must_match(self):
        with tempfile.TemporaryDirectory() as tmp:
            p = Path(tmp) / "bundle.md"
            make_bundle(p, [("a.txt", "utf8", "text", b"a", b"a")],
                        corrupt_manifest=True)
            with self.assertRaisesRegex(ValueError, "Manifest hash"):
                bundle.validate_bundle(p)

    def test_traversal_is_rejected(self):
        with self.assertRaisesRegex(ValueError, "Unsafe path"):
            bundle.safe_relative_path("../escape.txt")

    def test_windows_drive_and_device_paths_are_rejected(self):
        for name in ("C:/escape.txt", "folder/CON.txt", "folder/name."):
            with self.subTest(name=name), self.assertRaises(ValueError):
                bundle.safe_relative_path(name)

    def test_duplicate_manifest_paths_are_rejected(self):
        with tempfile.TemporaryDirectory() as tmp:
            p = Path(tmp) / "bundle.md"
            make_bundle(p, [
                ("same.txt", "utf8", "text", b"a", b"a"),
                ("same.txt", "utf8", "text", b"b", b"b"),
            ])
            with self.assertRaisesRegex(ValueError, "Duplicate manifest"):
                bundle.validate_bundle(p)

    def test_trailing_bytes_are_rejected(self):
        with tempfile.TemporaryDirectory() as tmp:
            p = Path(tmp) / "bundle.md"
            make_bundle(p, [("a.txt", "utf8", "text", b"a", b"a")],
                        trailing=b"extra")
            with self.assertRaisesRegex(ValueError, "Trailing data"):
                bundle.validate_bundle(p)

    def test_extraction_refuses_existing_destination(self):
        with tempfile.TemporaryDirectory() as tmp:
            destination = Path(tmp) / "out"
            destination.mkdir()
            with self.assertRaisesRegex(ValueError, "already exists"):
                bundle.extract_atomically({"a.txt": b"a"}, destination)
            self.assertFalse((destination / "a.txt").exists())

    def test_atomic_extraction_creates_expected_tree(self):
        with tempfile.TemporaryDirectory() as tmp:
            destination = Path(tmp) / "out"
            bundle.extract_atomically({"nested/a.txt": b"ok"}, destination)
            self.assertEqual((destination / "nested" / "a.txt").read_bytes(), b"ok")


if __name__ == "__main__":
    unittest.main()
