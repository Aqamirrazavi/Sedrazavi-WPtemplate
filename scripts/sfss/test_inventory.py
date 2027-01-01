import hashlib
import unittest
import inventory

class InventoryTests(unittest.TestCase):
    def test_utf8_text_and_hash(self):
        data="سلام\n<?php echo 1;\n".encode("utf-8")
        result=inventory.inspect_bytes("src/example.php",data)
        self.assertEqual(result["content_kind"],"text")
        self.assertEqual(result["sha256"],hashlib.sha256(data).hexdigest())
        self.assertEqual(result["classification"],"text_candidate")

    def test_nul_payload_is_binary(self):
        result=inventory.inspect_bytes("assets/blob.dat",b"\x00\x01\x02")
        self.assertEqual(result["content_kind"],"binary_or_unknown")

    def test_generated_and_documentation_path_policy(self):
        self.assertEqual(inventory.classify_path("public/app-dist/chunk.js",True),"generated_or_package_candidate")
        self.assertEqual(inventory.classify_path("docs/architecture.md",True),"documentation_or_evidence")

    def test_secret_scan_returns_category_not_value(self):
        secret="ghp_"+"Z9yX8w"*7
        result=inventory.inspect_bytes("config.php",("<?php $token='"+secret+"';").encode())
        self.assertIn("github-token",result["secret_finding_categories"])
        self.assertNotIn(secret,str(result))


    def test_public_source_images_are_assets_not_generated_bundles(self):
        self.assertEqual(inventory.classify_path("public/logo.png",False),"binary_or_unknown_candidate")
        self.assertEqual(inventory.classify_path("public/screenshot.png",False),"binary_or_unknown_candidate")

    def test_reproducible_mirrors_are_generated_candidates(self):
        self.assertEqual(inventory.classify_path("standalone-themes/sedrazavi-legal-theme/style.css",True),"generated_or_package_candidate")
        self.assertEqual(inventory.classify_path("src/data/wordPressThemeFiles.ts",True),"generated_or_package_candidate")

if __name__=="__main__":
    unittest.main(verbosity=2)
