---
name: wp-elementor-architect
description: "Universal, model-agnostic WordPress & Elementor Pro architecture engine for cloning or building any website from a live URL, screenshots/Figma designs, or an HTML/React/Next.js codebase into a 100% editable, plugin-first WordPress site (Elementor Pro Theme Builder, Loop Builder, Popups, ACF Post Types & Field Groups, and WooCommerce only when e-commerce is needed). Automatically adapts across 3 execution modes: Full SSH/WP-CLI, Elementor MCP + WP REST API (no server access), or Offline Portable Package. Works for any niche (e-commerce, real estate, clinics, restaurants, agencies, SaaS, blogs) in RTL and LTR."
version: "1.2.0"
license: MIT
compatibility:
  models: ["Gemini", "Claude", "GPT/Codex", "DeepSeek", "Llama", "Any Frontier LLM"]
  runtimes: ["Antigravity", "Claude Code", "Codex", "Cursor", "Windsurf", "Cline", "Aider"]
  wordpress: "6.4+ / 7.x"
  elementor: "3.24+ / 4.x (with Elementor Pro; note: PRO Elements is a community GPL redistribution with no vendor updates or support — do not use it on client sites)"
---

# WP Elementor Architect

Universal, model-agnostic framework for transforming **any website source** (a live URL, design screenshots/mockups, or an existing HTML/CSS/JS/React/Next.js codebase) into a **structurally faithful, 100% editable, plugin-first WordPress + Elementor Pro website** across **any industry** (e-commerce, real estate, clinics, restaurants, agencies, portfolios, magazines, SaaS) in **RTL or LTR**. Fidelity is checked by the QA gates in `references/pitfalls-and-qa-checklist.md`, not by the validator.

---

## Core Constitution (Non-Negotiable Rules)

1. **Plugin-First, Zero Unnecessary PHP**:
   - Never write custom PHP templates, hardcoded CPT registrations, manual meta boxes, or custom Elementor widgets for anything natively handled by **Elementor Pro / PRO Elements**, **ACF**, or **WooCommerce**.
   - Reserve custom PHP strictly for truly bespoke business logic with no native plugin equivalent (e.g., an engineering formula calculator or custom mortgage visualizer), isolated in a single editable Elementor widget, and only after explicit user approval.
   - The single sanctioned exception is the taxonomy color-swatch snippet in `references/acf-and-woo-patterns.md` (placed in the child theme's `functions.php`); it is listed there and nowhere else.
2. **Domain Auto-Detection (Zero Bloat)**:
   - Activate plugins and data structures **strictly according to the target website's actual domain**.
   - Never install or wire WooCommerce for non-store sites (real estate, clinics, agencies, portfolios, blogs).
   - Never install ACF if a simple corporate/landing site has no custom post types or structured repeating metadata.
3. **100% Native Visual Editability (Zero Raw HTML Dumps)**:
   - Never dump page sections into Elementor `html` widgets or iframes. Every heading, copy block, button, image, list, tab, accordion, card, form, and popup must use native Elementor widgets bound to **Site Kit Global Colors & Typography** (`__globals__`) and **Dynamic Tags**.
4. **Adaptive Multi-Mode Execution**:
   - Detect available access at Step 0 and adapt cleanly without blocking or failing when SSH is unavailable.
5. **Confirm Before External Installs**:
   - Before installing new plugins or packages on a live site, present the exact minimal plugin list required for the detected domain and obtain user confirmation (unless the user explicitly pre-authorized full auto-provisioning).

---

## Step 0: Access & Execution Mode Detection

Inspect what tools and credentials are available before starting and select the highest-capability mode:

| Mode | Detected Access | Execution Strategy |
| :--- | :--- | :--- |
| **Mode A — Full Server Automation** | SSH + WP-CLI + filesystem | 100% end-to-end automation: preflight plugin/theme setup, minimal child theme CSS/JS, ACF CPTs & Field Groups, WooCommerce products/attributes, media upload, dependency-ordered template deployment (`scripts/deploy_elementor_blueprint.php`), conditions cache rebuild, scoped cache purge, and live HTTP + error-log verification. |
| **Mode B — No-SSH API / MCP Mode** | Elementor MCP (`elementor-create-page`, `elementor-build-composition`, `elementor-manage-elements`, `elementor-manage-global-variable`, `elementor-upload-media`, `elementor-publish-document`, `elementor-clear-cache`) and/or WP REST API / WooCommerce REST API | Build pages, global variables/styles, media, and posts/products directly via MCP/REST APIs. If a tool name is not found, list the server's tools and use the closest match; do not guess a name. Place scoped styling in Elementor Kit / widget Custom CSS instead of disk files. For items not exposed by MCP/REST (e.g., ACF Field Group JSON definitions or Theme Builder archive imports), generate verified 1-click importable `.json` files and state clearly which step takes a 1-click upload in WP Admin. |
| **Mode C — Offline Portable Package** | Local workspace only (no live WP connection) | Generate a complete, validated client-ready package: importable Elementor `-importable.json` templates, `acf-export.json` (if needed), minimal child theme ZIP/folder, and a 3-minute import & wiring guide. |

---

## Seven-Phase Universal Workflow

### Phase 1: Multi-Input Forensic Ingestion & Domain Classification

> **Non-WordPress stop:** If the target is not WordPress and cannot run WordPress + Elementor Pro (e.g., Shopify, Webflow, or a static-only host), stop here, tell the user, and offer the closest honest alternative rather than proceeding through WordPress phases.

Adapt extraction to the user's input:
- **Live URL**: Inspect rendered structure, pages, navigation, archive/detail routes, typography, color tokens, spacing rhythm, interactive states (sticky headers, modals, tabs, drawers, filters, forms), media assets, and direction (`rtl` vs `ltr`). Respect host environment policies (prefer programmatic inspection if headless browsers are restricted).
- **Screenshots / Design Mockups / Figma**: Perform visual token extraction — background surfaces, ink/accent hex palette, font hierarchy, section padding cadence, grid column counts across breakpoints, card anatomy, hover/active affordances, and implicit inner pages (detail view, archive, search, 404).
- **Codebase (HTML/CSS/JS/React/Next.js/Tailwind)**: Parse root CSS variables/tokens, component tree, routes, forms, state transitions, and asset inventory locally.

**Classify the Domain Before Choosing Any Plugin**:

| Domain | Required Stack | Excluded Stack | Typical Native Architecture |
| :--- | :--- | :--- | :--- |
| **E-Commerce Store** | Elementor + Pro + WooCommerce (+ ACF if extra specs/swatches exist) | Unused CPTs | Variable/Simple products, `pa_*` attributes, ACF swatches, Loop Product Card, Shop Dual Taxonomy Filters, Single Product, Product Archive, Cart, Checkout, Menu Cart. |
| **Real Estate / Listings** | Elementor + Pro + ACF | **NO WooCommerce** | ACF CPTs (`property`, `compound`), taxonomies (`property_city`, `property_type`, `property_status`), ACF specs (area, beds, baths, price, payment plan, floor plan), Loop Card, Multi-Taxonomy Filters, Single Property, Property Archive, Viewing Request Popup. |
| **Clinic / Medical Center** | Elementor + Pro + ACF | **NO WooCommerce** (unless prepaid bookings) | ACF CPTs (`doctor`, `medical_service`), specialty taxonomy, booking form (`Elementor Form` + Submissions), Single Doctor & Archive. |
| **Restaurant / Hospitality** | Elementor + Pro + ACF | **NO WooCommerce** (unless online ordering) | ACF CPT (`menu_item`) + category taxonomy, allergens/price fields, reservation form/popup. |
| **Corporate / Agency / Portfolio / SaaS** | Elementor + Pro (+ ACF only if case studies/team/services CPTs exist) | **NO WooCommerce** | Theme Builder Header/Footer/404/Search, Pages, Loop Grid for projects/testimonials, Lead/Quote Form Popup. |
| **Blog / Magazine / Editorial** | Elementor + Pro (+ ACF optional for read-time/editorial badge) | **NO WooCommerce** | Single Post, Post Archive, Search Results, Loop Post Card, Category Filters. |
| **Educational Platform / LMS** | Elementor + Pro + Tutor LMS (+ WooCommerce only if selling) | ACF post types for courses/lessons; custom PHP enrolment | Tutor course/lesson/quiz/topic entities, Theme Builder single-course + single-lesson, loop-grid course archive, WooCommerce product linked by `_tutor_course_product_id`, BACS or Paymob/Kashier checkout (the LMS row governs the course and lesson layer; the E-Commerce Store row governs checkout). |

---

### Phase 2: Plugin-First Architecture Matrix & Preflight Provisioning

Map every detected feature to a native visual tool before writing any code:

| Website Feature | Mandatory Native Implementation | Forbidden Shortcut |
| :--- | :--- | :--- |
| Header, Navigation, Dropdowns, Mega Menu | Theme Builder `header` + `mega-menu` / `nav-menu` | Hardcoded `header.php` HTML |
| Sticky Scroll Header Transition | Elementor Pro `Sticky Motion Effects` (`sticky: "top"`, `sticky_effects_offset`) | Forced CSS `position: fixed !important` |
| Scroll Progress Hairline | `progress-tracker` widget | Custom JS scroll bar |
| Footer, Newsletter, Floating CTA | Theme Builder `footer` + `form` + `button` | Hardcoded `footer.php` HTML |
| Search Overlay / Quote / Booking Modals | Popup Builder (`popup`) + `search` / `form` + `popup` Dynamic Action | Hardcoded `#modal` DOM + custom AJAX |
| Repeating Cards (Products, Properties, Projects, Posts) | Loop Builder (`loop-item`) + `loop-grid` / `loop-carousel` | Custom PHP WP_Query shortcode |
| Live Category / Attribute Filtering | Native `taxonomy-filter` linked to `loop-grid` (`?e-filter-<id>-<tax>=`) | Custom JS DOM hide/show filtering |
| Interactive Switchers / Compare / Atmosphere Toggles | Native `nested-tabs` (`n-tabs`) | Custom JS tab widget |
| Technical Specs / FAQs | Native `nested-accordion` (`n-accordion`) | Custom PHP/HTML `<details>` dump |
| Custom Post Types, Extra Fields & Color Swatches | Native `ACF -> Post Types` & `ACF -> Field Groups` + one sanctioned child-theme snippet (swatches only), except LMS entities, which belong to Tutor LMS. | `register_post_type()` / `add_meta_box()` / anything else in PHP |
| Courses, Lessons, Quizzes, Enrolment, Certificates | Tutor LMS native (course, lesson, quiz, topic, `tutor_enrolled`) | ACF CPT, custom `WP_Query`, custom enrolment PHP |
| Single, Archive, Search & 404 Views | Theme Builder (`single-*`, `product`, `archive`, `product-archive`, `search-results`, `error-404`) | Custom PHP template overrides |
| Cart Drawer, Cart & Checkout (Stores Only) | `woocommerce-menu-cart`, `woocommerce-cart`, `woocommerce-checkout-page` | Custom PHP cart/checkout pages |

**Preflight Setup Checklist (Mode A / Mode B)**:
1. Verify WordPress theme (`Hello Elementor` + ultra-lean child theme if Mode A) and disable conflicting parent theme CSS (`hello_elementor_header_footer`, `hello_elementor_enqueue_style`, `hello_elementor_enqueue_theme_style`).
2. Confirm & activate only domain-required plugins.
3. Ensure Elementor Flexbox Containers & Nested Elements experiments are active, permalinks set to `/%postname%/`, and site language/direction (`RTL`/`LTR`) configured.
4. For stores only: disable `woocommerce_coming_soon`, configure currency/decimals/gateways, and wire `woocommerce_cart_page_id` & `woocommerce_checkout_page_id`.
5. For LMS: link each sellable course to its WooCommerce product via course meta `_tutor_course_product_id`, disable guest checkout, and exclude course/lesson/quiz/dashboard/certificate URLs from every page cache.

---

### Phase 3: Global Design System, Media & Data Layer First

Always construct data and globals **before** building pages or templates:
1. **Site Kit Global Colors, Typography & Defaults**: Register the complete brand system in Elementor's active Kit (`_elementor_page_settings` on `elementor_active_kit` or via Elementor MCP global variables/styles) — Global Colors, Global Fonts, H1–H6 typography, Link colors, Global Button styles, Form Field styles, and Lightbox colors — so changing a brand color later updates the entire site including header navigation and buttons.
2. **Media Ingestion**: Upload all images/SVGs cleanly to the WordPress Media Library (attach metadata, preserve crisp aspect ratios, keep original/WebP quality, zero broken external hotlinks).
3. **Structured Data (ACF & WooCommerce)**:
   - Read `references/acf-and-woo-patterns.md` before creating CPTs, Field Groups, Taxonomy Swatches, or WooCommerce Variable Products.
   - Always populate complete 33-key ACF Post Type label arrays to avoid PHP 8.4 admin warnings.
   - Seed realistic or source-exact records so every Loop Grid, Carousel, Filter, Single view, and Archive renders immediately with real content.

---

### Phase 4: 100% Editable Atomic Template Synthesis

Read `references/elementor-pro-schemas.md` for exact JSON structures and dynamic tag syntax.

1. Build every layout with Elementor Containers (`elType: "container"`, Flexbox or CSS Grid). Never generate legacy `section`/`column` trees.
2. Bind recurring brand colors and type scales via `__globals__` (`globals/colors?id=<token>`).
3. Set explicit Desktop, Tablet (`_tablet`), and Mobile (`_mobile`) responsive controls for grids, typography, padding, and navigation.
4. Cover **100% of active routes** in Theme Builder — never leave Archives, Search Results, or 404 falling back to raw unstyled theme defaults.
5. Keep styling strictly scoped: never use direct child `>` selectors in Elementor `custom_css` (WordPress corrupts `>` to `&gt;`).

---

### Phase 5: Precision Styling & Trap Prevention

Read `references/pitfalls-and-qa-checklist.md` before finalizing CSS/JSON. Enforce every built-in safeguard:
- Explicit `grid_rows_grid: {"unit": "custom", "size": "auto"}` on every CSS Grid container to eliminate Elementor's phantom 2nd row bug.
- Never use `content_width: "auto"` on containers (Elementor 4.x only accepts `"boxed"` or `"full"`); build headers with 3-column CSS Grid (`auto 1fr auto`) and set `_element_width: "auto"` on buttons in horizontal rows.
- Exact 7-character lowercase alphanumeric IDs (`^[a-z0-9]{7}$`) on every `loop-grid` linked to a `taxonomy-filter` (8-character IDs fail PRO Elements' `^e-filter-[a-z0-9]{7}-` regex silently).
- Explicit `height: auto; flex-grow: 0; --container-widget-height: auto; --container-widget-flex-grow: 0;` on nested card rows to eliminate Elementor 4.x dead vertical card gaps.
- Strict CSS class key separation: containers use `css_classes` while widgets **must** use `_css_classes` (otherwise Elementor silently drops the class); explicitly set `flex_gap: 0` on loop card root containers, `padding: 0` on nested structural wrappers, and `align_items: "start"` on asymmetric detail/sidebar grids (e.g., `1.45fr 1fr`) to prevent stretched empty voids.
- Shield native `<button>` UI components (`.e-n-tab-title`, `.e-filter-item`) from Elementor Site Kit's global `.elementor-kit-* button` rule so global button colors never bleed into tabs or taxonomy filter pills.
- RTL/LTR-safe media & floating controls: center video overlay play icons with `inset: 0; margin: auto; transform: none;` (immune to `widget-video-rtl.min.css` `translate(±50%)` hover jumps) and pin fixed edge-docked CTA stacks using explicit physical flex alignment independent of document direction.
- Real Elementor Pro Popup background keys (`background_background`, `background_color`) and in-flow search results container (`position: relative`) to prevent white side blocks and clipping.
- Clean native Sticky Header flow without hiding `.elementor-sticky__spacer`.
- Prune any unused legacy static CSS so stylesheets remain lean and fast.

---

### Phase 6: Dependency-Ordered Deployment & Cache Hygiene

Deploy strictly in dependency order so internal template IDs resolve cleanly with zero broken placeholders:
1. **Base Loop Items** (templates with no popup links, e.g., search item card, post card).
2. **Popups** (Search, Quote, Booking — resolving loop IDs inside Live Search).
3. **Dependent Loop Items** (Product / Property / Project cards that trigger Popups via `__POPUP_*__`).
4. **Theme Builder Templates** (`header`, `footer`, `single-*`, `product`, `archive`, `product-archive`, `search-results`, `error-404` with exact `_elementor_conditions`).
5. **Pages** (`_wp_page_template = elementor_header_footer`, front page & WooCommerce page options).
6. **Cache & Conditions Regeneration**:
   - Regenerate Elementor Pro Theme Builder & Popup conditions cache (`$cm->get_cache()->regenerate()`).
   - Flush Elementor CSS (`wp elementor flush_css` or Elementor MCP `elementor-clear-cache`).
   - Purge page/FastCGI cache **scoped strictly to the target domain** (never wipe other sites on shared servers).

In **Mode A**, use `scripts/deploy_elementor_blueprint.php`. In **Mode B**, apply steps 1–6 via Elementor MCP / WP REST API and output 1-click import JSONs for any unsupported document type. In **Mode C**, package all `-importable.json` templates + `acf-export.json` + child theme + import guide.

---

### Phase 7: Forensic QA Verification & Client Handover

Never declare completion until every applicable verification gate passes with **0 failures**:
1. **Local Schema Validation**: Run `python scripts/validate_elementor_bundle.py <templates_dir> --strict` — verify **0 Errors, 0 Warnings** (0 Errors without `--strict`), zero raw `html` dumps, zero `&gt;` corruptions, zero phantom 2-row grids, and zero unresolved placeholders.
2. **Live Route & Parity Audit**: Verify HTTP `200` on every page, single template, taxonomy/product/post archive, search query, and HTTP `404` on the custom 404 route; verify RTL/LTR attributes, active Theme Builder IDs, zero Hello Elementor CSS collisions, and (manual Gate 2 check) zero obsolete custom widgets.
3. **Interactive & Functional Audit**: Verify live Taxonomy Filter queries return exact item counts, live search matches titles/codes/SKUs, and (for stores) run an end-to-end WooCommerce Add-to-Cart -> Cart -> Checkout verification.
4. **Media, Assets & Server Hygiene**: Verify every live image and CSS/JS asset returns HTTP `200`, check web server / PHP error logs for **0 new errors** post-deploy, and (manual Gate 6 check) remove all temporary `/tmp/` staging files.
5. **Client Handover Guide**: Deliver a clear, non-technical operational guide explaining:
   - What is managed visually via Elementor Pro, ACF, and WooCommerce vs. any tiny remaining child-theme files.
   - Step-by-step instructions to edit colors, add new products/properties/projects/posts, and manage visual swatches from WP Admin without code.
