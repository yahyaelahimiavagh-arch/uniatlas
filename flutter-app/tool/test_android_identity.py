import hashlib
from pathlib import Path
import tempfile
import unittest
from unittest.mock import patch

import android_identity as identity


CERT = "Signer #1 certificate SHA-256 digest: " + "ab" * 32 + "\n" + \
       "Signer #1 certificate SHA-1 digest: " + "cd" * 20


class IdentityTest(unittest.TestCase):
    def test_digests(self):
        self.assertEqual(identity.certificate_digests(CERT)["1"], ":".join(["CD"] * 20))

    def test_missing_multiple_and_invalid_certificates(self):
        for data in ("", CERT.splitlines()[0], CERT + "\n" + CERT.replace("#1", "#2"),
                     CERT.replace("cd" * 20, "cd"), CERT + "\n" + CERT):
            with self.subTest(data=data):
                with self.assertRaises(ValueError):
                    identity.certificate_digests(data)

    def test_build_tools_37_scheme_label(self):
        for label in ("V3.0 Signer:", "V2 Signer:", "V2.0 Signer:"):
            self.assertEqual(identity.certificate_digests(CERT.replace("Signer #1", label))["1"],
                             ":".join(["CD"] * 20))

    def test_reject_rotation_hybrid_and_mixed_labels(self):
        for label in ("V3.1 Signer:", "V3.2 Hybrid Classical Signer:", "Signer #2"):
            with self.assertRaises(ValueError):
                identity.certificate_digests(CERT.replace("Signer #1", label))
        with self.assertRaises(ValueError):
            identity.certificate_digests(CERT.replace("Signer #1", "V3.0 Signer:", 1))
        self.assertEqual(identity.certificate_digests(CERT + "\n" +
                         CERT.replace("Signer #1", "Source Stamp Signer"))["1"],
                         ":".join(["CD"] * 20))

    def test_fingerprint_validation(self):
        self.assertEqual(identity.fingerprint("cd" * 20, 20), ":".join(["CD"] * 20))
        for value in ("cd", "z" * 40, ":" + "cd" * 20):
            with self.assertRaises(ValueError):
                identity.fingerprint(value, 20)

    def report(self, *, application=identity.APPLICATION_ID, debuggable="true",
               expected=None, signature=CERT):
        with tempfile.TemporaryDirectory() as temp:
            apk = Path(temp) / "app-debug.apk"
            apk.write_bytes(b"fixture")
            def fake_run(*args):
                if args[0] == "apksigner":
                    if isinstance(signature, Exception):
                        raise signature
                    self.assertEqual(args[1:3], ("verify", "--print-certs"))
                    return signature
                return {"application-id": application, "version-code": "16",
                        "version-name": "0.9.5", "debuggable": debuggable}[args[2]]
            with patch.object(identity, "find_tool", side_effect=lambda name: name):
                with patch.object(identity, "run", side_effect=fake_run):
                    return identity.inspect(apk, expected)

    def test_report_is_actual_apk_bound(self):
        report = self.report(expected="cd" * 20)
        self.assertEqual(report["application_id"], identity.APPLICATION_ID)
        self.assertEqual(report["version_code"], 16)
        self.assertEqual(report["apk_sha256"], hashlib.sha256(b"fixture").hexdigest())
        self.assertTrue(report["signature_verified"])
        self.assertTrue(report["expected_test_certificate_matched"])
        self.assertFalse(report["oauth_registration_verified"])
        self.assertFalse(self.report()["expected_test_certificate_matched"])

    def test_reject_wrong_package_release_wrong_signer_and_bad_signature(self):
        for opts in ({"application": "com.other.app"}, {"debuggable": "false"},
                     {"expected": "aa" * 20}, {"signature": ValueError("verify failed")}):
            with self.subTest(opts=opts):
                with self.assertRaises(ValueError):
                    self.report(**opts)


if __name__ == "__main__":
    unittest.main()
