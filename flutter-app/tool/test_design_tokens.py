import unittest
from design_tokens import ROOT, color, generate, palette, build_version

class DesignTokenTests(unittest.TestCase):
    def setUp(self):
        self.css = (ROOT / "public/assets/pages.css").read_text(encoding="utf-8")
        self.svg = (ROOT / "public/assets/uniatlas-brand-mark.svg").read_text(encoding="utf-8")

    def test_real_web_sources_and_reproducibility(self):
        result = generate(self.css, self.svg)
        self.assertEqual(result, generate(self.css, self.svg))
        self.assertIn("static const lightAccent = Color(", result)
        self.assertIn("static const darkAccent = Color(", result)
        self.assertIn("static const brandBlue = Color(", result)
        self.assertNotEqual(palette(self.css, ":root"), palette(self.css, ":root[data-theme=dark]"))

    def test_compact_layout_matches_web(self):
        result = generate(self.css, self.svg)
        for name, value in {"topicHeight":128, "topicGap":8,
                            "topicIconSize":34, "topicFontSize":13,
                            "dockHeight":59, "shortcutHeight":68,
                            "formHeight":62, "serviceHeight":51,
                            "homeUniversityLogoHeight":83, "directoryLogoSize":64,
                            "directoryCardHeight":100}.items():
            self.assertIn(f"static const {name} = {value}.0;", result)
        changed = self.css.replace(".cards .topic{min-height:128px", ".cards .topic{min-height:132px", 1)
        self.assertIn("static const topicHeight = 132.0;", generate(changed, self.svg))

    def test_web_change_propagates(self):
        changed = self.css.replace("--accent:#2462ad", "--accent:#123456", 1)
        self.assertNotEqual(self.css, changed)
        self.assertIn("lightAccent = Color(0xff123456)", generate(changed, self.svg))

    def test_build_version_from_pubspec(self):
        self.assertIn("'0.11.16+47'", build_version("name: uniatlas\nversion: 0.11.16+47\n"))
        with self.assertRaises(ValueError):
            build_version("version: invalid")

    def test_invalid_and_missing_token_fail(self):
        with self.assertRaises(ValueError):
            color("var(--other)")
        with self.assertRaises((ValueError, KeyError)):
            generate(":root{--top:#fff}", self.svg)
        self.assertEqual(color("#abc"), "0xffaabbcc")

if __name__ == "__main__":
    unittest.main()
