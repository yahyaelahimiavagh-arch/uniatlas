"""Read-only identity report from the actual signed Android debug APK."""
import argparse
import hashlib
import json
import os
from pathlib import Path
import re
import shutil
import subprocess
import sys

APPLICATION_ID = "com.elahimiavagh.uniatlas"


def find_tool(name):
    found = shutil.which(name)
    if found:
        return found
    sdk = os.environ.get("ANDROID_HOME") or os.environ.get("ANDROID_SDK_ROOT")
    if sdk:
        root = Path(sdk)
        if name == "apksigner":
            candidates = list(root.glob("build-tools/*/apksigner"))
            candidates = sorted(
                (p for p in candidates if re.fullmatch(r"\d+\.\d+\.\d+", p.parent.name)),
                key=lambda p: tuple(map(int, p.parent.name.split("."))),
                reverse=True,
            )
        else:
            candidates = [root / "cmdline-tools/latest/bin/apkanalyzer"]
            candidates += sorted(root.glob("cmdline-tools/*/bin/apkanalyzer"), reverse=True)
        for candidate in candidates:
            if candidate.is_file() and os.access(candidate, os.X_OK):
                return str(candidate)
    raise ValueError(f"Android SDK tool not found: {name}")


def run(*args):
    # Never pass signing keys/passwords or echo raw tool output.
    result = subprocess.run(args, capture_output=True, text=True, check=False, timeout=120)
    if result.returncode != 0:
        raise ValueError(f"{Path(args[0]).name} failed ({result.returncode})")
    return result.stdout.strip()


def fingerprint(value, size):
    if not (re.fullmatch(r"[0-9a-fA-F]{%d}" % (size * 2), value)
            or re.fullmatch(r"(?:[0-9a-fA-F]{2}:){%d}[0-9a-fA-F]{2}" % (size - 1), value)):
        raise ValueError("Invalid certificate fingerprint")
    return bytes.fromhex(value.replace(":", "")).hex(":").upper()


def certificate_digests(output):
    # Build-tools 37 can label the signer by signature scheme rather than
    # "Signer #1". This pilot supports one signer, no rotation or hybrid keys.
    allowed_label = re.compile(r"(?:Signer #1|V[123](?:\.0)? Signer:)")
    result = {}
    labels = set()
    for line in output.splitlines():
        match = re.fullmatch(
            r"[ \t]*(.*?)\s+certificate SHA-(1|256) digest:[ \t]*([0-9a-fA-F:]+)[ \t]*",
            line,
        )
        if not match:
            continue
        label, algorithm, value = match.groups()
        if label == "Source Stamp Signer":
            continue
        if not allowed_label.fullmatch(label):
            raise ValueError("Unsupported APK signer label; rotation/multiple signers not supported")
        labels.add(label)
        if len(labels) != 1 or algorithm in result:
            raise ValueError("Expected exactly one APK signer")
        result[algorithm] = fingerprint(value, 20 if algorithm == "1" else 32)
    if set(result) != {"1", "256"}:
        raise ValueError("Missing signer certificate fingerprints")
    return result


def inspect(apk, expected_sha1=None):
    apk = Path(apk)
    if not apk.is_file():
        raise ValueError("APK not found")
    analyzer = find_tool("apkanalyzer")
    signer = find_tool("apksigner")
    def manifest(field):
        return run(analyzer, "manifest", field, str(apk.resolve()))
    application_id = manifest("application-id")
    if application_id != APPLICATION_ID:
        raise ValueError("Unexpected Android application ID")
    version_name = manifest("version-name")
    version_code = manifest("version-code")
    if not re.fullmatch(r"[A-Za-z0-9][A-Za-z0-9.+_-]{0,63}", version_name):
        raise ValueError("Unexpected version name")
    if not re.fullmatch(r"[1-9]\d{0,9}", version_code):
        raise ValueError("Unexpected version code")
    if manifest("debuggable") != "true":
        raise ValueError("Only debuggable test APKs are supported by this report")
    certs = certificate_digests(run(signer, "verify", "--print-certs", str(apk.resolve())))
    if expected_sha1 is not None and certs["1"] != fingerprint(expected_sha1, 20):
        raise ValueError("APK signing identity does not match the expected test certificate")
    digest = hashlib.sha256()
    with apk.open("rb") as stream:
        for block in iter(lambda: stream.read(1024 * 1024), b""):
            digest.update(block)
    return {
        "schema_version": 1,
        "application_id": application_id,
        "version_name": version_name,
        "version_code": int(version_code),
        "debuggable": True,
        "signature_verified": True,
        "certificate_sha1": certs["1"],
        "certificate_sha256": certs["256"],
        "apk_sha256": digest.hexdigest(),
        "expected_test_certificate_matched": expected_sha1 is not None,
        "oauth_registration_verified": False,
    }


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("apk", type=Path)
    parser.add_argument("--expected-sha1", help="Public fingerprint of the controlled test certificate")
    parser.add_argument("--output", type=Path, help="Write a JSON report (otherwise stdout only)")
    args = parser.parse_args()
    try:
        if args.output and args.output.resolve() == args.apk.resolve():
            raise ValueError("Report must not overwrite the APK")
        report = json.dumps(inspect(args.apk, args.expected_sha1), indent=2) + "\n"
        if args.output:
            args.output.write_text(report, encoding="utf-8")
        print(report, end="")
    except (ValueError, OSError, subprocess.SubprocessError) as exc:
        print(f"Android identity check failed: {exc}", file=sys.stderr)
        return 1
    return 0


if __name__ == "__main__":
    sys.exit(main())
