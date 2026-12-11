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
    hotspots = json.loads((ROOT / "public/assets/map-hotspots.json").read_text(encoding="utf-8"))
    if hotspots["source"] != metro["officialMap"] or hotspots["version"] != 2:
        raise ValueError("Map source mismatch")
    metro_js = (ROOT / "public/assets/metro.js").read_text(encoding="utf-8")
    geo_match = re.search(r"^const STATION_GEO=(\{[^\n]+\});", metro_js, re.M)
    if not geo_match:
        raise ValueError("Missing shared station coordinates")
    known = {line["id"] + ":" + station for line in metro["lines"]
             for station in line["stations"] + line["branch"]}
    geo = json.loads(geo_match.group(1))
    geo = {key: value for key, value in geo.items() if key in known}
    if not geo or any(not isinstance(p, list) or len(p) != 2 or
                      not all(isinstance(x, (int, float)) for x in p) or
                      not (40.5 <= p[0] <= 41.8 and 27.5 <= p[1] <= 30.5)
                      for p in geo.values()):
        raise ValueError("Invalid station coordinates")
    assets = ROOT / "flutter-app/assets"
    assets.mkdir(exist_ok=True)
    for name, data in [("forms.json", forms), ("metro-data.json", metro), ("map-hotspots.json", hotspots), ("station-geo.json", geo)]:
        (assets / name).write_text(json.dumps(data, ensure_ascii=False) + "\n", encoding="utf-8")

if __name__ == "__main__":
    generate()
