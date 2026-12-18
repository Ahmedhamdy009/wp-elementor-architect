# Changelog

All notable changes to `wp-elementor-architect` are documented in this file.

## [1.2.1] - 2026-12-18

### Added
- Optional Educational Platform / LMS blueprint (`Tutor LMS` + optional `WooCommerce`) across `SKILL.md`, `references/acf-and-woo-patterns.md` (Section F), and `references/pitfalls-and-qa-checklist.md` (Traps 20–21 + Gate 5 `tutor_enrolled` check).
- Validator fixtures, `unittest` suite, GitHub Actions CI (`3.9`, `3.12`), and manual `tests/deployer-smoke.md` checklist.
- `--strict` flag on `validate_elementor_bundle.py` (warnings fail CI with exit code `1`).
- Deployer safety guards: pre-validation of JSON & placeholders before writes, `--dry-run`, `--i-have-a-backup` backup gate, `--overwrite-pages` conflict scan, rollback journal, `--rollback=<journal>`, `page_settings` support on pages, and refusal to guess `ELEMENTOR_VERSION`.

### Changed
- Unknown/misspelled `widgetType` values now fail validation instead of passing silently.
- `--json` outputs an explicit allowlist of fields and no longer crashes on malformed JSON.
- `--allow-placeholders` is now honored in `taxonomy-filter` `selected_element` targets.
- Zero-widget templates report `editability_score: null` (`n/a`) instead of `100%`.
- Deployer preserves existing `post_content` and `post_status` on updates unless `"status"` is declared.
- Standardized Elementor MCP tool names with the `elementor-` prefix; documented sanctioned swatch snippet exception; added PRO Elements warning and non-WordPress stop; removed overstated "battle-tested" and "pixel-accurate" claims.
