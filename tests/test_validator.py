import json
import os
import subprocess
import sys
import unittest

SCRIPT = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", "scripts", "validate_elementor_bundle.py"))
FIX = os.path.abspath(os.path.join(os.path.dirname(__file__), "fixtures"))


def run_val(name: str, extra=None):
    cmd = [sys.executable, SCRIPT, os.path.join(FIX, name)]
    if extra:
        cmd.extend(extra)
    return subprocess.run(cmd, capture_output=True, text=True)


class TestValidator(unittest.TestCase):
    def test_valid_heading_passes(self):
        p = run_val("valid_heading.json")
        self.assertEqual(p.returncode, 0, p.stdout + p.stderr)

    def test_e01_malformed_json_does_not_crash_in_json_mode(self):
        p = run_val("malformed.json", ["--json"])
        self.assertEqual(p.returncode, 1)
        data = json.loads(p.stdout)
        self.assertFalse(data["passed"])
        self.assertNotIn("TypeError", p.stderr)

    def test_e02_unknown_widget_is_error(self):
        p = run_val("unknown_widget.json", ["--json"])
        self.assertEqual(p.returncode, 1)
        data = json.loads(p.stdout)
        self.assertFalse(data["passed"])
        self.assertIn("unknown widget type 'heding'", p.stdout)

    def test_html_widget_allow_html_downgrades_to_warning(self):
        p = run_val("html_widget.json", ["--allow-html"])
        self.assertEqual(p.returncode, 0)
        p_strict = run_val("html_widget.json", ["--allow-html", "--strict"])
        self.assertEqual(p_strict.returncode, 1)

    def test_e06_placeholder_filter(self):
        p_ok = run_val("placeholder_filter.json", ["--allow-placeholders"])
        self.assertEqual(p_ok.returncode, 0, p_ok.stdout)
        p_bad = run_val("placeholder_filter.json")
        self.assertEqual(p_bad.returncode, 1)
        self.assertIn("__LOOP_CARD__", p_bad.stdout)

    def test_e08_strict_and_null_editability(self):
        p_def = run_val("legacy_section.json")
        self.assertEqual(p_def.returncode, 0)
        p_str = run_val("legacy_section.json", ["--strict"])
        self.assertEqual(p_str.returncode, 1)

        p_emp = run_val("empty_content.json", ["--json"])
        self.assertEqual(p_emp.returncode, 0)
        data = json.loads(p_emp.stdout)
        self.assertIsNone(data["results"][0]["editability_score"])
        p_emp_txt = run_val("empty_content.json")
        self.assertIn("n/a", p_emp_txt.stdout)
        self.assertNotIn("100%", p_emp_txt.stdout)


if __name__ == "__main__":
    unittest.main()
