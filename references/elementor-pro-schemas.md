# Elementor Pro & 4.x Verified Schemas Reference

Battle-tested JSON schemas, real setting keys, Dynamic Tags, and Elementor MCP mappings verified against Elementor `3.24+` / `4.x` and Elementor Pro / PRO Elements `3.24+` / `4.x`.

---

## 1. Document Types & Theme Builder Conditions

Use these exact `_elementor_template_type` values and `_elementor_conditions` arrays when registering library templates:

| Template Purpose | `_elementor_template_type` | `_elementor_conditions` |
| :--- | :--- | :--- |
| Global Header | `header` | `["include/general"]` |
| Global Footer | `footer` | `["include/general"]` |
| Global Popup | `popup` | `["include/general"]` |
| Loop Card (Product / Post / CPT) | `loop-item` | _(none — set `_elementor_source` to `product` or `post` / CPT slug)_ |
| Single WooCommerce Product | `product` | `["include/product"]` |
| Single Blog Post | `single-post` | `["include/singular/post"]` |
| Single Custom Post Type (e.g. `property`) | `single-post` | `["include/singular/property"]` |
| WooCommerce Product & Attribute Archives | `product-archive` | `["include/product_archive"]` |
| Blog / CPT Taxonomy Archives | `archive` | `["include/archive"]` |
| WordPress Search Results (`/?s=...`) | `search-results` | `["include/archive/search"]` |
| Custom 404 Page | `error-404` | `["include/singular/not_found404"]` |
| Standard WordPress Page | `wp-page` | _(set `_wp_page_template` = `elementor_header_footer`)_ |

---

## 2. Container & CSS Grid Anti-Phantom-Row Schema

Elementor 3.24+/4.x Grid containers default to `repeat(2, 1fr)` rows if `grid_rows_grid` is omitted, creating an empty phantom 2nd row. **Always** include explicit auto rows:

```json
{
  "id": "grd0001",
  "elType": "container",
  "isInner": false,
  "settings": {
    "content_width": "boxed",
    "container_type": "grid",
    "grid_columns_grid": { "unit": "fr", "size": 3 },
    "grid_columns_grid_tablet": { "unit": "fr", "size": 2 },
    "grid_columns_grid_mobile": { "unit": "fr", "size": 1 },
    "grid_rows_grid": { "unit": "custom", "size": "auto" },
    "grid_rows_grid_tablet": { "unit": "custom", "size": "auto" },
    "grid_rows_grid_mobile": { "unit": "custom", "size": "auto" },
    "grid_auto_flow": "row",
    "grid_gaps": { "column": "28", "row": "28", "isLinked": true, "unit": "px" }
  },
  "elements": []
}
```

---

## 3. Site Kit Global Color & Typography Binding (`__globals__`)

Bind any matching hex color or typography setting inside `settings.__globals__` so editing **Site Settings -> Global Colors / Global Fonts** updates the entire website instantaneously:

```json
"settings": {
  "title": "Section Heading",
  "title_color": "#161411",
  "background_color": "#FAF8F4",
  "__globals__": {
    "title_color": "globals/colors?id=primary",
    "background_color": "globals/colors?id=brand_surface"
  }
}
```

Store custom brand colors and complete design defaults inside the active Elementor Kit (`elementor_active_kit`) `_elementor_page_settings`:
- `system_colors`: `_id` values `primary`, `secondary`, `text`, `accent`
- `custom_colors`: semantic IDs like `brand_surface`, `brand_surface_alt`, `brand_dark`, `brand_muted`, `brand_border`
- `system_typography`: `_id` values `primary`, `secondary`, `text`, `accent`
- Full Kit panels: `h1_color`..`h6_color`, `h1_typography_*`..`h6_typography_*`, `link_normal_color`, `link_hover_color`, `button_*`, `form_label_*`, `form_field_*`, and `lightbox_*`.
- Also bind `nav-menu` colors (`color_menu_item`, `color_menu_item_hover`, `pointer_color_menu_item_hover`, `color_dropdown_item`, `background_color_dropdown_item`) and button hover colors inside `__globals__` so editing Global Colors updates the entire header, navigation, buttons, and footer instantaneously.

### Compact 3-Column Header Grid Schema (Elementor 4.x Safe)

Never use `content_width: "auto"` (invalid in Elementor 4.x) or a 3-child flex row for headers. Always use CSS Grid `auto 1fr auto`:

```json
{
  "id": "hdr0001",
  "elType": "container",
  "isInner": true,
  "settings": {
    "content_width": "boxed",
    "container_type": "grid",
    "grid_columns_grid": { "unit": "custom", "size": "auto 1fr auto" },
    "grid_columns_grid_tablet": { "unit": "custom", "size": "auto 1fr auto" },
    "grid_columns_grid_mobile": { "unit": "custom", "size": "1fr auto" },
    "grid_rows_grid": { "unit": "custom", "size": "auto" },
    "grid_rows_grid_tablet": { "unit": "custom", "size": "auto" },
    "grid_rows_grid_mobile": { "unit": "custom", "size": "auto" },
    "grid_auto_flow": "row",
    "align_items": "center"
  },
  "elements": []
}
```

---

## 4. Real Elementor Pro Popup Settings Keys

Popups ignore legacy or guessed keys like `popup_style_background_color`. Always write the verified document keys in `_elementor_page_settings`:

```json
{
  "width": { "unit": "vw", "size": 100 },
  "horizontal_position": "center",
  "vertical_position": "top",
  "overlay": "yes",
  "overlay_background_background": "classic",
  "overlay_background_color": "rgba(10, 9, 8, 0.72)",
  "close_button": "yes",
  "close_button_color": "#F5F1EA",
  "close_button_hover_color": "#CFAF78",
  "background_background": "classic",
  "background_color": "#0F0E0C",
  "padding": { "unit": "px", "top": "0", "right": "0", "bottom": "0", "left": "0", "isLinked": true },
  "entrance_animation": "fadeInDown",
  "exit_animation": "fadeInUp"
}
```

---

## 5. Verified Dynamic Tags Syntax

Dynamic tags live inside `settings.__dynamic__` with format `[elementor-tag id="<7-char-id>" name="<tag-name>" settings="<urlencoded-json>"]`:

1. **ACF Text Field**:
   - `name="acf-text"`, `settings` JSON: `{"key": "field_key:field_name"}` (e.g., `field_prop_area:prop_area`)
2. **Post Terms (e.g., Categories or Swatch Attributes)**:
   - `name="post-terms"`, `settings` JSON: `{"taxonomy": "pa_finish", "separator": " ", "link": "yes"}`
3. **Current Post / Product URL**:
   - `name="post-url"`, `settings` JSON: `{}`
4. **Archive Title (on `archive`, `product-archive`, `search-results`)**:
   - Widget `theme-archive-title` with `name="archive-title"`, `settings` JSON: `{"include_context": "no"}`
5. **Open Elementor Popup from Any Button / Link**:
   - `name="popup"`, `settings` JSON: `{"action": "open", "popup": "<POPUP_POST_ID>"}`
   - During build time before deployment, use placeholder `__POPUP_QUOTE_ID__` and replace it during dependency-ordered deployment.

---

## 6. Interactive Native Elementor Pro Widget Blueprints (Zero PHP)

| Pattern | Widget Type | Key Settings |
| :--- | :--- | :--- |
| **Sticky Scroll Header** | Root Header Container | `sticky: "top"`, `sticky_on: ["desktop","tablet","mobile"]`, `sticky_effects_offset: 200` (style `.elementor-sticky--effects`) |
| **Mega Menu** | `mega-menu` | `menu_items[]` with `item_dropdown_content: "yes"` + nested child containers per dropdown |
| **Live AJAX Search** | `search` | `search_type: "live"`, `template_id: "<LOOP_SEARCH_ID>"`, `query_post_type: "product"` (or CPT/all) |
| **Dual Taxonomy Filters** | `taxonomy-filter` | `selected_element: "<7_CHAR_LOOP_GRID_ID>"` (MUST match `/^[a-z0-9]{7}$/`!), `taxonomy: "product_cat"` (or `pa_finish`, `property_city`, `project_category`). URL format: `?e-filter-<7char_id>-<taxonomy>=<term_slug>` |
| **Loop Grid (Current Archive)** | `loop-grid` | `template_id: "<LOOP_ITEM_ID>"`, `post_query_post_type: "current_query"`, `columns: 3`, `columns_tablet: 2`, `columns_mobile: 1` |
| **Loop Grid (Related Excluding Self)** | `loop-grid` | `post_query_exclude: ["current_post"]`, `posts_per_page: 3` |
| **Loop Carousel** | `loop-carousel` | `template_id: "<LOOP_ITEM_ID>"`, `slides_to_show: "1"`, `orderby: "menu_order"`, `order: "asc"`, `navigation: "both"` |
| **Switchers / Finish Explorers / Toggles** | `nested-tabs` | `tabs[]` array + matching child `container` per tab |
| **Specifications / FAQs** | `nested-accordion` | `items[]` array + matching child `container` per accordion item |
| **Forms & Admin Inbox** | `form` | `form_fields[]`, `submit_actions: ["save-submissions", "email"]` -> visible in `Elementor -> Submissions` |
| **Header Slide-Out Cart** | `woocommerce-menu-cart` | `cart_type: "side-cart"`, `open_cart: "click"`, `show_subtotal: ""` (optional minimal bag badge) |

---

## 7. Mode B (Elementor MCP Without SSH) Tool Mapping

When working through an Elementor MCP server without direct SSH/WP-CLI access:

| Build Task | Elementor MCP Tool | Fallback When Unavailable |
| :--- | :--- | :--- |
| Inspect site & capabilities | `elementor-get-system-info`, `elementor-list-experiments` | Ask user for WP/Elementor version |
| Enable Containers / Nested | `elementor-manage-experiments` | Instruct user: `Elementor -> Settings -> Features` |
| Define Global Palette / Typography | `elementor-manage-global-variable`, `elementor-manage-default-styles`, `elementor-manage-classes` | Set inline tokens + Kit custom CSS |
| Upload Images / SVGs | `elementor-upload-media` / `elementor-request-media-upload` | WP REST API `/wp/v2/media` |
| Build Pages & Sections | `elementor-create-page`, `elementor-build-composition`, `elementor-manage-elements` | Export `-importable.json` for 1-click import |
| Reusable Components | `elementor-manage-component` | Export `loop-item` / `section` JSON |
| Publish & Flush CSS | `elementor-publish-document`, `elementor-clear-cache` | Prompt user to click Update + Regenerate CSS |
| ACF CPTs & Field Groups | _(Not exposed by Elementor MCP)_ | Export `acf-export.json` -> 1-click upload in `ACF -> Tools -> Import` |
