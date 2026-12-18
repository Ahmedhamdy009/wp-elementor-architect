# Validator Tests

CI runs `python -m unittest discover -s tests -v` on Python 3.9 and 3.12 against `scripts/validate_elementor_bundle.py`.

`scripts/deploy_elementor_blueprint.php` requires a live WordPress + WP-CLI environment and is **not** run in CI. Follow `tests/deployer-smoke.md` on a throwaway WordPress install before tagging a release.
