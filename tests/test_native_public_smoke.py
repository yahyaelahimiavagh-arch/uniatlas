import importlib.util
import json
from pathlib import Path
import unittest

spec=importlib.util.spec_from_file_location("probe",Path(__file__).resolve().parents[1]/"tools/ua-native-public-smoke.py")
probe=importlib.util.module_from_spec(spec)
spec.loader.exec_module(probe)

class PublicSmokeTest(unittest.TestCase):
    def classify(self,name,obj,**kwargs):
        return probe.classify(name,200,json.dumps(obj).encode(),"application/json",**kwargs)["state"]

    def test_legacy_and_scope(self):
        data={"version":"1","language":"fa","items":[]}
        kw={"lang":"fa","audience":"all"}
        self.assertEqual(self.classify("catalog:fa",data,**kw),"legacy_online_only")
        self.assertEqual(self.classify("catalog:fa",{**data,"audience":"all","offline_copy":1},**kw),"compatible")
        self.assertEqual(self.classify("catalog:fa",{**data,"audience":"local","offline_copy":1},**kw),"incompatible")
        self.assertEqual(self.classify("articles:fa",data,**kw),"incompatible")

    def test_discovery_cannot_cache_dated_feeds(self):
        data={"version":"1","language":"fa","audience":"all","kind":"notices","items":[]}
        kw={"lang":"fa","audience":"all","kind":"notices"}
        self.assertEqual(self.classify("notices",data,**kw),"compatible")
        self.assertEqual(self.classify("notices",{**data,"offline_copy":1},**kw),"incompatible")

    def test_layout_and_missing(self):
        good={"version":1,"sections":["hero","explore","guides"],"guide_limit":5}
        self.assertEqual(self.classify("home-layout",good),"compatible")
        self.assertEqual(self.classify("home-layout",{**good,"sections":["hero","explore","guides","guides"]}),"incompatible")
        self.assertEqual(probe.classify("facts",404,b"","http_error")["state"],"missing")
        self.assertEqual(probe.classify("facts",None,b"","transport_error")["state"],"unavailable")
        self.assertEqual(probe.classify("facts",200,b"<html/>","text/html")["state"],"incompatible")

    def test_probe_paths_are_public_get_only(self):
        paths=[row[1] for row in probe.checks(True)]
        self.assertEqual(len(paths),18)
        self.assertTrue(all(p.startswith("/") and "student-native" not in p and "student-auth" not in p and "token" not in p for p in paths))

    def test_native_envelope_size_and_utf8(self):
        data={"version":"1","language":"fa","audience":"all","items":[],"offline_copy":1}
        kw={"lang":"fa","audience":"all"}
        self.assertEqual(probe.MAX_JSON,1048576)
        body=json.dumps(data).encode("utf-8")
        bounded=body+b" "*(probe.MAX_JSON-len(body))
        self.assertEqual(probe.classify("catalog:fa",200,bounded,"application/json",**kw)["state"],"compatible")
        self.assertEqual(probe.classify("catalog:fa",200,bounded+b" ","application/json",**kw)["reason"],"response_too_large")
        self.assertEqual(probe.classify("catalog:fa",200,b"","response_too_large",**kw)["state"],"incompatible")
        self.assertEqual(probe.classify("catalog:fa",200,json.dumps(data).encode("utf-16"),"application/json",**kw)["state"],"incompatible")

    def test_boolean_is_not_native_offline_permission(self):
        data={"version":"1","language":"fa","audience":"all","items":[]}
        kw={"lang":"fa","audience":"all"}
        self.assertEqual(self.classify("catalog:fa",{**data,"offline_copy":True},**kw),"legacy_online_only")
        self.assertEqual(self.classify("catalog:fa",{**data,"offline_copy":1.0},**kw),"compatible")
        self.assertEqual(self.classify("catalog:fa",{**data,"offline_copy":"1"},**kw),"legacy_online_only")
