# Deployer Smoke Checklist (Manual)

> **Not run in CI.** Run against a **throwaway WordPress** install before tagging a release. Never run these tests against a production or client site.

Reset between cases with:

```bash
wp db export /tmp/pre-smoke.sql
# ... run case ...
wp db import /tmp/pre-smoke.sql
```

1. **Idempotent update (preserves content and status):** Run the deployer twice against a site with an existing `/about/` page containing a shortcode and a `draft` page. Verify after run 2 that the shortcode is still present, the draft is still a draft, and `_elementor_data` updated.
2. **Missing placeholder key:** Reference `__POPUP_MISSING__` in a raw template with no matching `placeholder` in `manifest.json`. Confirm exit is non-zero before any post is created.
3. **Truncated JSON:** Corrupt one raw JSON file and run the deployer. Confirm non-zero exit naming the file and zero new posts.
4. **`--dry-run`:** Run with `--dry-run`. Confirm a full plan is printed and `wp post list --post_type=page --format=count` is unchanged.
5. **`page_settings` on pages:** Include `"page_settings": {"hide_title": "yes"}` on a page entry. Confirm `wp post meta get <id> _elementor_page_settings --format=json` matches.
6. **Elementor deactivated:** Deactivate Elementor and run the deployer. Confirm it aborts with `Elementor is not active` before writing anything.

## Test Record
- Date: _pending throwaway WordPress run_
- WordPress version: _pending_
- Elementor version: _pending_
