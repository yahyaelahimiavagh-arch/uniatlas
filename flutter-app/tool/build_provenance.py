"""Pin and verify the exact source, flavor and version bundled in CI APKs."""
import hashlib
import json
import os
from pathlib import Path
import re
import subprocess
import sys
import zipfile

ROOT = Path(__file__).resolve().parents[1]
ASSET = ROOT / "assets/build-identity.json"


def git(*args):
    return subprocess.check_output(["git", *args], cwd=ROOT, text=True).strip()


def identity(flavor):
    if flavor not in ("guest", "oauth"):
        raise ValueError("unknown build flavor")
    commit = git("rev-parse", "HEAD")
    head = commit
    event_path = os.environ.get("GITHUB_EVENT_PATH")
    if event_path and os.environ.get("GITHUB_EVENT_NAME") == "pull_request":
        head = json.loads(Path(event_path).read_text())["pull_request"]["head"]["sha"]
        if not re.fullmatch("[0-9a-f]{40}", head):
            raise ValueError("invalid PR head")
        subprocess.run(["git", "merge-base", "--is-ancestor", head, commit], cwd=ROOT, check=True)
        subprocess.run(["git", "diff", "--exit-code", head, commit, "--",
                        "lib", "pubspec.yaml", "tool"], cwd=ROOT, check=True)
    version = re.search(r"^version:\s*(\d+\.\d+\.\d+\+\d+)\s*$",
                        (ROOT / "pubspec.yaml").read_text(), re.M).group(1)
    return {"source_commit": commit, "pr_head": head, "version": version, "flavor": flavor}


def main():
    action, flavor, *args = sys.argv[1:]
    expected = identity(flavor)
    if action == "prepare" and not args:
        ASSET.parent.mkdir(parents=True, exist_ok=True)
        ASSET.write_text(json.dumps(expected, sort_keys=True) + "\n")
    elif action == "verify" and len(args) == 2:
        apk, report = map(Path, args)
        with zipfile.ZipFile(apk) as archive:
            bundled = json.loads(archive.read("assets/flutter_assets/assets/build-identity.json"))
        if bundled != expected:
            raise ValueError("APK embedded identity mismatch")
        data = json.loads(report.read_text())
        name, code = expected["version"].split("+")
        if data["version_name"] != name or data["version_code"] != int(code):
            raise ValueError("APK manifest version mismatch")
        digest = hashlib.sha256(apk.read_bytes()).hexdigest()
        if data["apk_sha256"] != digest:
            raise ValueError("APK hash mismatch")
        data["build_identity"] = bundled
        report.write_text(json.dumps(data, indent=2) + "\n")
    else:
        raise ValueError("invalid arguments")
    print(json.dumps(expected, sort_keys=True))


if __name__ == "__main__":
    main()
