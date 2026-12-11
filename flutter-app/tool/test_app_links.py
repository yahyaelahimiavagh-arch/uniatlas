import json
import tempfile
import unittest
from pathlib import Path
from app_links_stage import association, apple_association, stage, PACKAGE

class AppLinksStageTest(unittest.TestCase):
    def test_validated_identity_and_scoped_apple_path(self):
        sha = ":".join(["ab"]*32)
        self.assertEqual(association(sha)[0]["target"]["sha256_cert_fingerprints"], [sha.upper()])
        self.assertEqual(association(sha)[0]["target"]["package_name"], PACKAGE)
        details = apple_association("ABC1234567")["applinks"]["details"][0]
        self.assertEqual(details["components"], [{"/":"/open/"}])
        with self.assertRaises(ValueError):
            association("AA:BB")
        with self.assertRaises(ValueError):
            apple_association("bad")

    def test_output_is_staged_and_no_overwrite(self):
        with tempfile.TemporaryDirectory() as temp:
            out = Path(temp)/"review"
            stage(out, ":".join(["01"]*32))
            self.assertTrue((out/".well-known/assetlinks.json").exists())
            self.assertFalse((out/".well-known/apple-app-site-association").exists())
            html = (out/"open/index.html").read_text()
            self.assertIn("new Set(keys).size===keys.length", html)
            self.assertIn("new URL('/',location.origin)", html)
            self.assertNotIn("toolkit", html)
            with self.assertRaises(FileExistsError):
                stage(out, ":".join(["01"]*32))
