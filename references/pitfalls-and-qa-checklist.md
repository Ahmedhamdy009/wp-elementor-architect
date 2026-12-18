# Production Pitfalls & Forensic QA Checklist

Every trap below was encountered and resolved in real WordPress 6.x/7.x + Elementor 3.24+/4.x + Pro / PRO Elements deployments. Treat all 19 checks as mandatory pre-launch gates.

---

## Part 1: Nineteen High-Impact Traps & Exact Fixes

1. **Phantom 2nd Grid Row (`--e-con-grid-template-rows: repeat(2, 1fr)`)**
   - *Symptom*: Heroes clip to half height, headers double in height, or grids show a huge empty bottom row.
   - *Fix*: On every `container_type: "grid"` container, explicitly set `grid_rows_grid`, `grid_rows_grid_tablet`, and `grid_rows_grid_mobile` to `{"unit": "custom", "size": "auto"}` and `grid_auto_flow: "row"`.

2. **WordPress `&gt;` Entity Corruption in Elementor `custom_css`**
   - *Symptom*: CSS rules stop applying after saving because `selector > .child` was sanitized into `selector &gt; .child`.
   - *Fix*: Never use `>` inside Elementor `custom_css`. Use descendant whitespace selectors (`selector .child`) or specific class names.

3. **Sticky Header Floating Gap & Stuck Translucent Bar**
   - *Symptom*: Header floats awkwardly above content or loses contrast when scrolling.
   - *Fix*: Never override Elementor's sticky header with `position: fixed !important` or hide `.elementor-sticky__spacer`. Keep the header in normal document flow using native `sticky: "top"` + `sticky_effects_offset` (e.g., `180`–`240`), and style compact scrolled transitions strictly on `.elementor-sticky--effects`.

4. **Elementor 4.x Dead Vertical Gap Inside Loop Cards**
   - *Symptom*: Huge blank white gap (~100px+) appears between card title and price/buttons.
   - *Cause*: Elementor 4.x applies `--container-widget-height: 100%; --container-widget-flex-grow: 1;` to nested row containers inside flex-column cards.
   - *Fix*: Apply `height: auto; flex-grow: 0; --container-widget-height: auto; --container-widget-flex-grow: 0;` to nested row containers inside card bodies.

5. **Popup White Side Rectangles & Clipped Live Search Results**
   - *Symptom*: Full-width dark search popup shows white side panels or crops live search results.
   - *Fix*: Set real popup document keys (`background_background: "classic"`, `background_color: "#0F0E0C"`, `width: 100vw`, zero padding) AND override `.e-search-results-container` to `position: relative; background: transparent;` so results flow cleanly inside the popup.

6. **Broken Category Filter Links (`?category=` Ignored by Elementor)**
   - *Symptom*: Clicking category links in Mega Menu, Hero cards, or Footer loads `/shop/` unfiltered.
   - *Fix*: Point all category/taxonomy filter links to Elementor Pro's native URL query parameter `?e-filter-<loop_grid_custom_id>-<taxonomy>=<term_slug>` AND add a lightweight 301 redirect fallback for legacy `?category=` URLs if migrating an existing site.

7. **Template Deployment Order Bug (Unresolved `__POPUP_ID__` Placeholders)**
   - *Symptom*: Quote or Booking buttons inside Loop Cards fail to open popups.
   - *Fix*: Always deploy in strict order: `Base Loop Items` -> `Popups` -> `Loop Items referencing Popups` -> `Theme Builder Templates` -> `Pages` -> `Conditions Cache Regenerate`. Verify zero `__POPUP_*__` or `__LOOP_*__` strings appear in live HTML.

8. **Unstyled Archive & Search Pages**
   - *Symptom*: Visiting `/product-category/*`, `/category/*`, `/finish/*`, or `/?s=...` falls back to bare Hello Elementor markup.
   - *Fix*: Always deploy native Theme Builder `product-archive` (stores), `archive` (blog/CPTs), `search-results`, and `error-404` templates using `loop-grid` with `post_query_post_type: "current_query"`.

9. **Hello Elementor Default CSS Collisions**
   - *Symptom*: Unexpected button borders, link underlines, or conflicting container margins.
   - *Fix*: Disable parent theme defaults cleanly via `hello_elementor_header_footer`, `hello_elementor_enqueue_style`, and `hello_elementor_enqueue_theme_style` returning `__return_false`.

10. **WooCommerce Coming Soon Lockout & Checkout Redirect Loop**
    - *Symptom*: Shop/Cart/Checkout render a "Coming Soon" placeholder or `/checkout/` redirects unexpectedly.
    - *Fix*: Set `woocommerce_coming_soon = 'no'`, verify `woocommerce_cart_page_id` and `woocommerce_checkout_page_id` match the Elementor page IDs, and test `/checkout/` with an actual item in the session cart.

11. **ACF 6.8+ PHP 8.4 Admin Warnings on Custom Post Types**
    - *Symptom*: Opening `ACF -> Post Types` logs `Undefined array key "parent_item_colon"` etc.
    - *Fix*: Merge imported CPT definitions with `acf_get_internal_post_type_instance('acf-post-type')->get_settings_array()`.

12. **Multi-Tenant Server Cache Contamination**
    - *Symptom*: Clearing Nginx FastCGI cache deletes cache files belonging to unrelated domains on the same server.
    - *Fix*: Only delete cache files whose header bytes match the target domain hostname (or isolate each site into its own `fastcgi_cache_path`), then flush Elementor CSS (`wp elementor flush_css`).

13. **Elementor 4.x Invalid `content_width: "auto"` & Stretched Header / Button Rows**
    - *Symptom*: Header items wrap onto two lines, CTA buttons stretch to 100% width, or eyebrow pills expand across the full screen.
    - *Cause*: Elementor 4.x only accepts `content_width: "boxed"` or `"full"` (passing `"auto"` emits a broken `e-con-auto` class) AND automatically sets `--container-widget-flex-grow: 1` on children of horizontal `flex_direction: "row"` containers.
    - *Fix*: Build headers using `container_type: "grid"` with `grid_columns_grid: {"unit": "custom", "size": "auto 1fr auto"}` and `grid_rows_grid: {"unit": "custom", "size": "auto"}`. Set `"_element_width": "auto"` on buttons inside horizontal rows, set `width: fit-content; align-self: flex-start;` on eyebrow pills, and use `breakpoint: "mobile"` on `nav-menu` when you want desktop menus to stay visible on split-screen laptops.

14. **Silent `taxonomy-filter` Failure on 8-Character `loop-grid` IDs**
    - *Symptom*: Clicking taxonomy filter pills or requesting `?e-filter-pgproj01-category=slug` returns HTTP 200 with ALL unfiltered items instead of filtered results.
    - *Cause*: Elementor Pro / PRO Elements' `loop-filter/module.php` validates URL query keys with strict regex `/^e-filter-[a-z0-9]{7}-[a-z0-9_\-]+$/`, silently ignoring any widget ID that is not **exactly 7 lowercase alphanumeric characters**.
    - *Fix*: Always assign an exact 7-character lowercase alphanumeric ID (e.g. `pgprj01`, `prgrd01`) to every `loop-grid` linked to a `taxonomy-filter`, and verify it in Gate 1 (`validate_elementor_bundle.py`) and Gate 3 (live filtered card counts).

15. **Incomplete Site Kit Panels & WP-CLI `eval-file` `--` Argument Offset**
    - *Symptom*: Editing `Site Settings -> Buttons / Typography / Form Fields` shows default unstyled values, OR `wp eval-file script.php -- arg1 arg2` receives `"--"` as `$args[0]`.
    - *Fix*: Populate ALL Site Kit panels (`system_colors`, `custom_colors`, `system_typography`, `h1`–`h6`, `link_*`, `button_*`, `form_*`, `lightbox_*`) and bind `nav-menu` + button hover colors in `__globals__`. Invoke WP-CLI `eval-file` positional arguments directly without `--` (`wp eval-file script.php arg1 arg2`).

16. **Site Kit Global Button Bleed Into Native `<button>` UI Widgets**
    - *Symptom*: Nested Tabs (`.e-n-tab-title`) or Taxonomy Filter pills (`.e-filter-item`) unexpectedly render with the global CTA button background color and padding.
    - *Cause*: Setting `button_background_color` in Elementor Site Kit emits `.elementor-kit-X button { background-color: ...; padding: ...; }`, which matches every native `<button>` element in the DOM with higher specificity than bare widget classes.
    - *Fix*: Explicitly shield native UI `<button>` components (`.e-n-tab-title`, `.e-filter-item`, modal close buttons) in the child stylesheet with explicit background, color, border, and padding overrides (`!important` where needed) so global CTA button styling never bleeds into navigation/filter controls.

17. **Silent Custom Class Drop (`css_classes` on Widgets vs. `_css_classes` on Containers)**
    - *Symptom*: Scoped CSS rules for image aspect ratios, eyebrow pills, video tiles, or nav menus never apply in live HTML even though the class string appears in the JSON.
    - *Cause*: Elementor reads `css_classes` on **containers** (`elType: "container"`) and `_css_classes` (with a leading underscore) on **widgets** (`elType: "widget"`). Using the wrong key is silently ignored at render time.
    - *Fix*: Always use `css_classes` for containers and `_css_classes` for widgets, and enforce both directions automatically via `scripts/validate_elementor_bundle.py`.

18. **Default Container Padding (`10px`), Loop Card `--gap: 20px` Seams & Stretched Asymmetric Sidebars**
    - *Symptom*: Multi-column sections look narrower and taller than the reference design, loop cards show an unwanted gap/band between the featured image and text body, or shorter sidebar cards stretch into huge empty voids on Detail/Contact pages.
    - *Cause*: Elementor injects default `10px` padding on nested containers and `--widgets-spacing: 20px` flex gaps unless explicitly zeroed, and CSS Grid containers default to `align-items: stretch`.
    - *Fix*: Set explicit `padding: 0` on structural wrapper containers, `flex_gap: 0` + `flex_direction: "column"` on loop card root containers (with `flex: 1 1 auto` on the card body and `margin-top: auto` on the card footer row), `align_items: "start"` on asymmetric 2-column grids (e.g., `1.45fr 1fr`), and explicit `height` + `object-fit: cover` on split/tab feature images.

19. **RTL Video Play-Button Hover Jump & Edge-Docked Floating Tab Misalignment**
    - *Symptom*: Hovering a hosted video overlay in RTL makes the play button jump sideways, OR a shorter button inside a left-edge fixed dock floats detached from the screen edge.
    - *Cause*: `widget-video-rtl.min.css` loads after child-theme CSS and centers `.elementor-custom-embed-play` via `right: 50%; transform: translate(50%, -50%)` (conflicting with LTR `translate(-50%, -50%)` hover transforms). In RTL flex-column docks, `align-items: flex-start` aligns children to the **right** edge instead of physical `left: 0`.
    - *Fix*: Center video play icons with direction-agnostic `position: absolute; inset: 0; margin: auto; transform: none;` and match `--video-aspect-ratio` to the wrapper. For physical left-edge fixed docks in RTL, set `direction: ltr; align-items: flex-start;` on the dock container while keeping `direction: rtl;` on the inner button content.

20. **Paid Lesson Video Embedded in an Elementor `video` Widget**
    - *Symptom*: The video URL is readable in page source and downloadable without course enrolment.
    - *Cause*: Elementor's `video` widget prints the raw YouTube/Vimeo/MP4 URL into the DOM.
    - *Fix*: Paid lesson media belongs in the Tutor LMS player or a signed/DRM stream, never in an Elementor `video` widget.

21. **Page Cache Serving One Student's Lesson or Dashboard to Another**
    - *Symptom*: Logged-out visitors see paid lesson markup, or one student sees another student's quiz/progress state.
    - *Cause*: Full-page caching running in front of authenticated learner routes.
    - *Fix*: Exclude course, lesson, quiz, dashboard, and certificate URLs from every cache layer (Elementor cache, WP Super Cache, LiteSpeed, Cloudflare) and never serve cached HTML to logged-in users.

---

## Part 2: Six-Gate Forensic Verification Protocol

Run all applicable gates programmatically before handing off the site:

- **Gate 1 — Local Schema Validation**:
  Run `python scripts/validate_elementor_bundle.py <templates_dir> --strict` -> **0 Errors, 0 Warnings** (0 Errors without `--strict`), zero raw `html` dumps, zero `&gt;`, zero phantom 2-row grids, zero unresolved placeholders.
- **Gate 2 — Routes, Direction & Native Markup**:
  Fetch every page, single view, archive (`/product-category/*`, `/category/*`, CPT archives), search query (`/?s=...`), and a non-existent URL (expecting HTTP `404` with the custom 404 template). Assert HTTP `200`/`404`, expected `dir="rtl"` or `dir="ltr"`, Header/Footer template IDs present, zero `elementor-widget-html`, zero `hello-elementor/assets/css/`, zero unresolved placeholders.
- **Gate 3 — Interactive Filters & Live Search**:
  Query live Elementor `taxonomy-filter` URLs (`?e-filter-<id>-<tax>=<slug>`) including combined multi-taxonomy queries and verify exact filtered card counts. Query live search by keyword and SKU/code.
- **Gate 4 — Media, CSS/JS & WebP**:
  Verify every `<img src>`, `<link rel="stylesheet">`, and `<script src>` on live pages returns HTTP `200` with non-zero payload. Check transparent WebP delivery if enabled on the server.
- **Gate 5 — E-Commerce / Forms Flow (Domain-Conditional)**:
  - *Stores*: Execute real AJAX `/?wc-ajax=add_to_cart` with a real variation/product ID -> fetch `/cart/` with session cookie and assert product name, variation label, and price -> fetch `/checkout/` with session cookie and assert HTTP `200` (no redirect) + payment gateways rendered.
  - *LMS (Tutor LMS)*: Buy a course with a test customer -> set the order to `Completed` -> confirm a `tutor_enrolled` record with status `completed` -> confirm the lesson URL loads for that student and redirects for a logged-out visitor in a private window -> confirm the certificate renders.
  - *Non-Stores*: Verify `Elementor Form` widgets render valid nonces/form IDs and required fields across Contact and Popup modals.
- **Gate 6 — Logs, Generated CSS & Staging Hygiene**:
  Verify zero `grid-template-rows:repeat(2` inside generated `uploads/elementor/css/post-*.css`, check Nginx/Apache & PHP logs for **0 new theme/ACF errors** post-deploy, and delete all temporary `/tmp/` upload bundles.
