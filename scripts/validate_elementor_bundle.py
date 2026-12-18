#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
WP Elementor Architect — Universal Elementor 3.x / 4.x & Pro Template Bundle Validator.

Audits both importable Elementor JSON envelopes (`version: "0.4"`, `content: [...]`)
and raw `_elementor_data` element arrays for:
  - Structural & unique ID integrity
  - True native widget editability (strict anti-HTML-dump enforcement by default)
  - WordPress `&gt;` entity corruption and risky `selector >` usage in `custom_css`
  - Elementor 3.24+/4.x phantom 2-row CSS Grid bug (`container_type: "grid"` missing `grid_rows_grid`)
  - Elementor 4.x invalid container `content_width: "auto"` (must be `"boxed"` or `"full"`)
  - Silent custom CSS class drops (`css_classes` on widgets instead of `_css_classes`, or `_css_classes` on containers)
  - Loop card root containers missing explicit `flex_gap` and asymmetric sidebar grids missing `align_items: "start"`
  - Elementor Pro / PRO Elements `taxonomy-filter` strict 7-char alphanumeric `selected_element` ID rule
  - Incorrect Popup background setting keys (`popup_style_background_color`)
  - Unresolved deployment placeholders (`__POPUP_*__`, `__LOOP_*__`, `__TPL_*__`)
  - Deprecated legacy `section`/`column` usage
  - Site Kit `__globals__` token binding telemetry

Zero external dependencies (pure Python 3 standard library).
"""

import argparse
import json
import os
import re
import sys

VALID_DOC_TYPES = {
    "page",
    "wp-page",
    "header",
    "footer",
    "section",
    "container",
    "single",
    "single-post",
    "single-page",
    "product",
    "archive",
    "product-archive",
    "search-results",
    "error-404",
    "loop-item",
    "popup",
}

NATIVE_WIDGETS = {
    # Core Elementor
    "heading",
    "text-editor",
    "button",
    "image",
    "icon",
    "icon-box",
    "image-box",
    "star-rating",
    "rating",
    "image-carousel",
    "image-gallery",
    "icon-list",
    "counter",
    "progress",
    "testimonial",
    "tabs",
    "accordion",
    "toggle",
    "social-icons",
    "alert",
    "divider",
    "spacer",
    "google_maps",
    "video",
    "menu-anchor",
    "nested-tabs",
    "nested-accordion",
    "nested-carousel",
    # Elementor Pro / PRO Elements
    "mega-menu",
    "nav-menu",
    "loop-grid",
    "loop-carousel",
    "taxonomy-filter",
    "search",
    "search-form",
    "form",
    "login",
    "slides",
    "posts",
    "portfolio",
    "gallery",
    "price-list",
    "price-table",
    "flip-box",
    "call-to-action",
    "media-carousel",
    "testimonial-carousel",
    "reviews",
    "table-of-contents",
    "countdown",
    "share-buttons",
    "blockquote",
    "lottie",
    "hotspot",
    "progress-tracker",
    "site-logo",
    "site-title",
    "page-title",
    "theme-site-logo",
    "theme-site-title",
    "theme-page-title",
    "theme-post-title",
    "theme-post-excerpt",
    "theme-post-content",
    "theme-post-featured-image",
    "theme-archive-title",
    "post-info",
    "post-comments",
    "post-navigation",
    "author-box",
    "archive-posts",
    "archive-description",
    "off-canvas",
    # WooCommerce Native Widgets
    "wc-add-to-cart",
    "woocommerce-menu-cart",
    "woocommerce-breadcrumb",
    "woocommerce-product-title",
    "woocommerce-product-images",
    "woocommerce-product-price",
    "woocommerce-product-add-to-cart",
    "woocommerce-product-rating",
    "woocommerce-product-stock",
    "woocommerce-product-meta",
    "woocommerce-product-short-description",
    "woocommerce-product-content",
    "woocommerce-product-data-tabs",
    "woocommerce-product-additional-information",
    "woocommerce-product-related",
    "woocommerce-product-upsell",
    "woocommerce-products",
    "woocommerce-categories",
    "woocommerce-archive-description",
    "woocommerce-cart",
    "woocommerce-checkout-page",
    "woocommerce-my-account",
    "woocommerce-purchase-summary",
    "woocommerce-notices",
}

PLACEHOLDER_RE = re.compile(r"__(?:POPUP|LOOP|TPL)_[A-Z0-9_]+__")
FILTER_TARGET_ID_RE = re.compile(r"^[a-z0-9]{7}$")
ASYMMETRIC_FR_GRID_RE = re.compile(r"^\s*([0-9]+(?:\.[0-9]+)?)fr\s+([0-9]+(?:\.[0-9]+)?)fr\s*$")
VALID_CONTENT_WIDTHS = {"boxed", "full", ""}
# Populate with genuine third-party widget slugs used on the site (empty by default).
KNOWN_CUSTOM_WIDGETS = set()


def audit_element(el, seen_ids, stats, allow_html=False, allow_placeholders=False, doc_type=None, depth=0):
    stats["total_nodes"] += 1
    el_id = el.get("id")
    el_type = el.get("elType")

    if not el_id or not isinstance(el_id, str):
        stats["errors"].append("Missing or invalid element 'id'.")
    elif el_id in seen_ids:
        stats["errors"].append(f"Duplicate element ID detected: '{el_id}'.")
    else:
        seen_ids.add(el_id)

    if el_type not in ("container", "widget", "section", "column"):
        stats["errors"].append(f"Invalid elType '{el_type}' on node '{el_id}'.")
    elif el_type in ("section", "column"):
        stats["warnings"].append(
            f"Node '{el_id}': Deprecated legacy '{el_type}' layout detected; prefer modern 'container'."
        )

    settings = el.get("settings")
    if not isinstance(settings, dict):
        settings = {}

    # Count Site Kit __globals__ bindings
    globals_map = settings.get("__globals__")
    if isinstance(globals_map, dict):
        stats["global_bindings"] += len(globals_map)

    # Check custom_css sanitization pitfalls
    custom_css = settings.get("custom_css", "")
    if isinstance(custom_css, str) and custom_css:
        if "&gt;" in custom_css:
            stats["errors"].append(
                f"Node '{el_id}': Found '&gt;' in custom_css (direct child '>' corrupted by WP sanitization)."
            )
        if re.search(r"selector\s*>", custom_css):
            stats["warnings"].append(
                f"Node '{el_id}': Unescaped 'selector >' in custom_css; replace with descendant whitespace selector."
            )

    # Check Elementor 4.x invalid content_width ("auto" produces broken e-con-auto stretch)
    if el_type == "container":
        if settings.get("_css_classes"):
            stats["errors"].append(
                f"Node '{el_id}': Container uses '_css_classes' instead of 'css_classes' "
                "(Elementor silently ignores '_css_classes' on containers)."
            )
        cw = settings.get("content_width")
        if cw is not None and cw not in VALID_CONTENT_WIDTHS:
            stats["errors"].append(
                f"Node '{el_id}': Invalid container content_width '{cw}'. "
                "Elementor 4.x only supports 'boxed' or 'full' (use CSS Grid 'auto 1fr auto' for compact headers)."
            )

    # Check Elementor 3.24+/4.x phantom 2-row CSS Grid bug & asymmetric sidebar alignment
    if el_type == "container" and settings.get("container_type") == "grid":
        if "grid_rows_grid" not in settings:
            stats["errors"].append(
                f"Node '{el_id}': Grid container missing explicit 'grid_rows_grid' "
                "(causes Elementor phantom 2nd row 'repeat(2, 1fr)')."
            )
        gc = settings.get("grid_columns_grid")
        if isinstance(gc, dict) and gc.get("unit") == "custom" and isinstance(gc.get("size"), str):
            m_asym = ASYMMETRIC_FR_GRID_RE.match(gc["size"])
            if m_asym and m_asym.group(1) != m_asym.group(2) and not settings.get("align_items"):
                stats["warnings"].append(
                    f"Node '{el_id}': Asymmetric grid '{gc['size']}' missing explicit 'align_items' "
                    "(set 'align_items: start' so shorter sidebar/info columns do not stretch into empty voids)."
                )

    children = el.get("elements", [])

    # Loop card root container flex_gap advisory (prevents Kit --widgets-spacing: 20px image/body seam)
    if (
        doc_type == "loop-item"
        and depth == 0
        and el_type == "container"
        and settings.get("container_type", "flex") != "grid"
        and isinstance(children, list)
        and len(children) >= 2
        and "flex_gap" not in settings
    ):
        stats["warnings"].append(
            f"Node '{el_id}': Loop item root container missing explicit 'flex_gap' "
            "(set flex_gap '0' to prevent Elementor Site Kit default 20px gap between card image and body)."
        )

    # Header flex-row layout advisory (prefer CSS Grid 'auto 1fr auto' over 3-child flex rows)
    if (
        doc_type == "header"
        and el_type == "container"
        and settings.get("container_type", "flex") != "grid"
        and settings.get("flex_direction") == "row"
        and isinstance(children, list)
        and len(children) >= 3
    ):
        stats["warnings"].append(
            f"Node '{el_id}': Header row uses flex with {len(children)} children; "
            "prefer container_type 'grid' with grid_columns_grid 'auto 1fr auto' to prevent Elementor 4.x nav/button stretch."
        )

    # Check unresolved placeholders inside settings
    if not allow_placeholders and settings:
        serialized = json.dumps(settings, ensure_ascii=False)
        found = sorted(set(PLACEHOLDER_RE.findall(serialized)))
        if found:
            stats["errors"].append(
                f"Node '{el_id}': Unresolved deployment placeholder(s): {', '.join(found)}."
            )

    # Widget editability analysis, _css_classes guard & taxonomy-filter 7-char ID guard
    if el_type == "widget":
        if settings.get("css_classes"):
            stats["errors"].append(
                f"Node '{el_id}': Widget uses 'css_classes' instead of '_css_classes' "
                "(Elementor silently ignores 'css_classes' on widgets)."
            )
        stats["total_widgets"] += 1
        wtype = el.get("widgetType", "unknown")
        stats["widget_types"][wtype] = stats["widget_types"].get(wtype, 0) + 1
        if wtype == "loop-grid" and isinstance(el_id, str):
            stats["_loop_grid_ids"].add(el_id)
        elif wtype == "taxonomy-filter":
            target_id = settings.get("selected_element", "")
            is_ph = allow_placeholders and isinstance(target_id, str) and bool(PLACEHOLDER_RE.fullmatch(target_id))
            if is_ph:
                pass
            elif not isinstance(target_id, str) or not FILTER_TARGET_ID_RE.match(target_id):
                stats["errors"].append(
                    f"Node '{el_id}': taxonomy-filter 'selected_element' is '{target_id}'. "
                    "Elementor Pro / PRO Elements strictly requires a 7-char lowercase alphanumeric ID "
                    "(matches /^e-filter-[a-z0-9]{7}-/ — 8-char IDs fail silently)."
                )
            else:
                stats["_filter_targets"].append((el_id, target_id))

        if wtype == "html":
            stats["other_widgets"] += 1
            msg = f"Node '{el_id}': Raw 'html' widget dump detected (breaks native Elementor editability)."
            if allow_html:
                stats["warnings"].append(msg)
            else:
                stats["errors"].append(msg)
        elif wtype in NATIVE_WIDGETS:
            stats["native_widgets"] += 1
        elif wtype in KNOWN_CUSTOM_WIDGETS:
            stats["other_widgets"] += 1
        else:
            stats["other_widgets"] += 1
            stats["errors"].append(
                f"Node '{el_id}': unknown widget type '{wtype}'; Elementor renders nothing for an unregistered widget. "
                "Check the spelling against the widget list in references/elementor-pro-schemas.md."
            )
    elif el_type in ("container", "section", "column"):
        stats["total_containers"] += 1

    if isinstance(children, list):
        for child in children:
            if isinstance(child, dict):
                audit_element(child, seen_ids, stats, allow_html, allow_placeholders, doc_type=doc_type, depth=depth + 1)


def _public_stats(stats):
    keys = (
        "file",
        "total_nodes",
        "total_containers",
        "total_widgets",
        "native_widgets",
        "other_widgets",
        "global_bindings",
        "widget_types",
        "errors",
        "warnings",
        "editability_score",
    )
    return {k: stats.get(k) for k in keys if k in stats}


def validate_template_file(file_path, allow_html=False, allow_placeholders=False, quiet=False):
    stats = {
        "file": os.path.basename(file_path),
        "total_nodes": 0,
        "total_containers": 0,
        "total_widgets": 0,
        "native_widgets": 0,
        "other_widgets": 0,
        "global_bindings": 0,
        "widget_types": {},
        "errors": [],
        "warnings": [],
        "_loop_grid_ids": set(),
        "_filter_targets": [],
    }

    try:
        with open(file_path, "r", encoding="utf-8") as f:
            data = json.load(f)
    except Exception as exc:
        stats["errors"].append(f"JSON decode error: {exc}")
        if not quiet:
            print(f"\nAudit: {stats['file']}\n  [FATAL] {exc}")
        return False, stats

    seen_ids = set()
    doc_type = None
    is_envelope = isinstance(data, dict) and ("content" in data or "version" in data)

    if is_envelope:
        if data.get("version") != "0.4":
            stats["errors"].append(f"Invalid schema version: expected '0.4', got '{data.get('version')}'.")
        if not data.get("title"):
            stats["warnings"].append("Missing template 'title'.")
        doc_type = data.get("type")
        if doc_type not in VALID_DOC_TYPES:
            stats["errors"].append(f"Invalid template type: '{doc_type}'.")
        page_settings = data.get("page_settings")
        if isinstance(page_settings, dict):
            if "popup_style_background_color" in page_settings:
                stats["errors"].append(
                    "Invalid Popup key 'popup_style_background_color' in page_settings; "
                    "use 'background_background: classic' and 'background_color'."
                )
        content = data.get("content", [])
    elif isinstance(data, list):
        content = data
    else:
        stats["errors"].append("Root JSON must be an export envelope (object with 'content') or elements array (list).")
        return False, stats

    if not isinstance(content, list):
        stats["errors"].append("Template 'content' must be a list.")
        return False, stats

    for top_el in content:
        if isinstance(top_el, dict):
            audit_element(top_el, seen_ids, stats, allow_html, allow_placeholders, doc_type=doc_type)
        else:
            stats["errors"].append("Non-object node detected inside template content array.")

    # Cross-check that every taxonomy-filter target references an actual loop-grid in the same template
    for filter_id, target_id in stats["_filter_targets"]:
        if allow_placeholders and isinstance(target_id, str) and PLACEHOLDER_RE.fullmatch(target_id):
            continue
        if target_id not in stats["_loop_grid_ids"]:
            stats["errors"].append(
                f"Node '{filter_id}': taxonomy-filter targets '{target_id}', but no 'loop-grid' with that ID exists in this template."
            )

    stats.pop("_loop_grid_ids", None)
    stats.pop("_filter_targets", None)

    if stats["total_widgets"] > 0:
        ratio = stats["native_widgets"] / stats["total_widgets"] * 100.0
        stats["editability_score"] = round(ratio, 1)
        edit_label = f"{stats['native_widgets']}/{stats['total_widgets']} ({ratio:.1f}%)"
    else:
        stats["editability_score"] = None
        edit_label = "n/a (no widgets)"

    if not quiet:
        print(f"\nAudit: {stats['file']}")
        print("-" * 54)
        print(f"  Total Nodes:       {stats['total_nodes']}")
        print(f"  Containers:        {stats['total_containers']}")
        print(f"  Widgets:           {stats['total_widgets']}")
        print(f"  Native Editability:{edit_label}")
        print(f"  Kit Globals Bound: {stats['global_bindings']}")
        print(f"  Widget Types:      {json.dumps(stats['widget_types'], ensure_ascii=False)}")
        print(f"  Errors:            {len(stats['errors'])}")
        print(f"  Warnings:          {len(stats['warnings'])}")
        for err in stats["errors"]:
            print(f"  [ERROR]   {err}")
        for warn in stats["warnings"]:
            print(f"  [WARN]    {warn}")
        print(f"  Status: {'[FAILED]' if stats['errors'] else '[PASSED]'}")

    return len(stats["errors"]) == 0, stats


def main():
    parser = argparse.ArgumentParser(
        description="Validate Elementor 3.x/4.x & Pro JSON templates for schema validity, native editability, and common pitfalls."
    )
    parser.add_argument("target", help="Path to a template JSON file or directory of JSON templates.")
    parser.add_argument("--allow-html", action="store_true", help="Downgrade raw 'html' widget errors to warnings.")
    parser.add_argument(
        "--allow-placeholders",
        action="store_true",
        help="Allow unresolved __POPUP_*__ / __LOOP_*__ placeholders (for pre-deploy raw templates).",
    )
    parser.add_argument("--json", action="store_true", dest="as_json", help="Emit machine-readable JSON summary.")
    parser.add_argument("--strict", action="store_true", help="Treat warnings as failures (exit 1).")
    args = parser.parse_args()

    if not os.path.exists(args.target):
        print(f"Error: Target path '{args.target}' does not exist.", file=sys.stderr)
        sys.exit(1)

    if os.path.isdir(args.target):
        files = [os.path.join(args.target, f) for f in sorted(os.listdir(args.target)) if f.endswith(".json")]
    else:
        files = [args.target]

    if not files:
        print(f"No .json files found at: {args.target}")
        sys.exit(0)

    results = []
    all_passed = True
    for fp in files:
        ok, st = validate_template_file(
            fp,
            allow_html=args.allow_html,
            allow_placeholders=args.allow_placeholders,
            quiet=args.as_json,
        )
        results.append(st)
        if not ok or (args.strict and st["warnings"]):
            all_passed = False

    if args.as_json:
        public_results = [_public_stats(r) for r in results]
        summary = {
            "passed": all_passed,
            "files_audited": len(public_results),
            "total_errors": sum(len(r["errors"]) for r in public_results),
            "total_warnings": sum(len(r["warnings"]) for r in public_results),
            "results": public_results,
        }
        print(json.dumps(summary, ensure_ascii=False, indent=2))
    else:
        print("\n" + "=" * 54)
        if all_passed:
            scores = [r.get("editability_score") for r in results]
            if scores and all(s == 100.0 for s in scores):
                print(f"RESULT: ALL {len(results)} ELEMENTOR TEMPLATE(S) PASSED 100%!")
            else:
                print(f"RESULT: ALL {len(results)} ELEMENTOR TEMPLATE(S) PASSED")
        else:
            total_err = sum(len(r["errors"]) for r in results)
            total_warn = sum(len(r["warnings"]) for r in results)
            print(f"RESULT: AUDIT FAILED ({total_err} error(s), {total_warn} warning(s) across {len(results)} file(s)).")

    sys.exit(0 if all_passed else 1)


if __name__ == "__main__":
    main()
