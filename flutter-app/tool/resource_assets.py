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
    journey = json.loads((ROOT / "public/assets/student-journey.json").read_text(encoding="utf-8"))
    locales = {"tr","en","fa","ar","ru"}
    if journey["version"] != 1 or journey["scope"] != "istanbul" or journey["review_status"] != "preparation_only" or journey["reviewed_at"] is not None:
        raise ValueError("Unsupported student journey")
    if [s["id"] for s in journey["sections"]] != ["first-residence","residence-renewal","address-registration","post-residence"]:
        raise ValueError("Invalid student journey sections")
    for label in [journey[k] for k in ("title","note","open","source")] + [s["title"] for s in journey["sections"]] + [x["title"] for s in journey["sections"] for x in s["sources"]]:
        if set(label) != locales or any(not isinstance(v,str) or not v.strip() for v in label.values()):
            raise ValueError("Incomplete journey translation")
    if any(set(w) != locales or any(not v.strip() for v in w.values()) for w in [journey["glossary"]["title"], *journey["glossary"]["terms"]]):
        raise ValueError("Incomplete glossary translation")
    guides = journey["guides"]
    if len({x["id"] for x in guides["records"]}) != len(guides["records"]):
        raise ValueError("Duplicate journey guide")
    for row in guides["records"]:
        if any(set(row[k]) != locales for k in ("title","body")) or not re.fullmatch(r"\d{4}-\d{2}-\d{2}", row["reviewed_at"]) or not row["sources"] or any(not x["url"].startswith("https://") for x in row["sources"]):
            raise ValueError("Invalid journey guide")
    ids = set()
    for section in journey["sections"]:
        for row in section["items"]:
            if row["id"] in ids or not re.fullmatch(r"[a-z0-9-]{1,80}", row["id"]) or row["housing"] not in journey["housing"] or set(row["title"]) != locales:
                raise ValueError("Invalid journey item")
            ids.add(row["id"])
    preferred_match = re.search(r"^const UA_PREFERRED_SOURCES=(.+);$", js, re.M)
    if not preferred_match:
        raise ValueError("Missing preferred sources")
    preferred = json.loads(preferred_match.group(1))
    if preferred["version"] != 1 or len({x["id"] for x in preferred["records"]}) != len(preferred["records"]):
        raise ValueError("Invalid preferred sources")
    for row in preferred["records"]:
        if not re.fullmatch(r"[a-z0-9-]{1,80}", row["id"]) or row["category"] not in {"official","university"} or not row["url"].startswith("https://") or not re.fullmatch(r"[a-z0-9.-]+", row["domain"]):
            raise ValueError("Invalid preferred source")
    if any(set(w) != locales for w in preferred["words"].values()):
        raise ValueError("Incomplete preferred source translation")
    transport = json.loads((ROOT / "public/assets/transport-guide.json").read_text(encoding="utf-8"))
    if transport["version"] != 1 or transport["scope"] != "istanbul" or any(set(w) != locales for w in transport["words"].values()):
        raise ValueError("Invalid transport guide")
    for row in transport["transit"]:
        if set(row["title"]) != locales or set(row["description"]) != locales or not row["url"].startswith("https://"):
            raise ValueError("Invalid transport row")
    for provider in transport["providers"]:
        if provider["rate"] is not None or any(not provider[k].startswith("https://") for k in ("website","android","ios")):
            raise ValueError("Invalid scooter provider")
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
    for name, data in [("forms.json", forms), ("metro-data.json", metro), ("map-hotspots.json", hotspots), ("station-geo.json", geo), ("student-journey.json", journey), ("preferred-sources.json", preferred), ("transport-guide.json", transport)]:
        (assets / name).write_text(json.dumps(data, ensure_ascii=False) + "\n", encoding="utf-8")

if __name__ == "__main__":
    generate()
