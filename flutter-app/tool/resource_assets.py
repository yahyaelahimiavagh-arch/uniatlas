"""Extract existing web resource bundles without executing JS."""
import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
def generate():
    js = (ROOT / "public/assets/app.js").read_text(encoding="utf-8")
    match = re.search(r"^const UA_FORMS=(.+);$", js, re.M)
    if not match:
        raise ValueError("Missing form bundle")
    forms = json.loads(match.group(1))
    metro = json.loads((ROOT / "public/assets/metro-data.json").read_text(encoding="utf-8"))
    if metro["schemaVersion"] != 2 or not forms["templates"]:
        raise ValueError("Unsupported resource schema")
    for row in forms["templates"]:
        if set(row["title"]) != {"tr","en","fa","ar","ru"} or not row["fields"]:
            raise ValueError("Incomplete form")
    assets = ROOT / "flutter-app/assets"
    assets.mkdir(exist_ok=True)
    for name, data in [("forms.json", forms), ("metro-data.json", metro)]:
        (assets / name).write_text(json.dumps(data, ensure_ascii=False) + "\n", encoding="utf-8")

if __name__ == "__main__":
    generate()
