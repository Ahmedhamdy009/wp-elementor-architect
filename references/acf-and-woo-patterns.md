# Domain-Adaptive ACF & WooCommerce Data Modeling Patterns

Always model structured data natively inside **ACF** (`advanced-custom-fields`) and **WooCommerce** (stores only) so site owners manage 100% of their content visually from WP Admin with zero code edits.

---

## 1. Domain Blueprint Matrix

### A. Real Estate & Property Portals (`NO WooCommerce`)
- **ACF Post Types**:
  - `property` (Properties / Units) — supports `title`, `editor`, `excerpt`, `thumbnail`, `page-attributes`
  - `compound` (Projects / Developments — optional when multi-development)
- **ACF Taxonomies** (drive native Elementor `taxonomy-filter` widgets):
  - `property_city` (City / District)
  - `property_type` (Apartment, Villa, Townhouse, Commercial)
  - `property_status` (For Sale, For Rent, Resale, Off-Plan)
- **ACF Field Group (`group_property_specs` on `post_type == property`)**:
  - `prop_code` (Reference Code), `prop_price` (Price), `prop_area` (Area m²), `prop_beds` (Bedrooms), `prop_baths` (Bathrooms), `prop_down_payment` (Down Payment %), `prop_installments` (Installment Years), `prop_delivery` (Delivery Date), `prop_floor_plan` (Image), `prop_gallery` (Gallery / Images), `prop_badge` (Featured / Exclusive).
- **Theme Builder Templates**:
  - `loop-item` (Property Card), `single-post` (`include/singular/property`), `archive` (`include/archive`), `search-results`, `popup` (Schedule Viewing / Request Brochure Form).

### B. E-Commerce Stores (`WooCommerce` + optional `ACF`)
- **WooCommerce Native Setup**:
  - Disable coming-soon gate: `update_option('woocommerce_coming_soon', 'no')`.
  - Configure currency, decimals, tax, shipping, coupons, and active payment gateways.
  - Wire `woocommerce_cart_page_id` & `woocommerce_checkout_page_id` to native Elementor pages containing `woocommerce-cart` and `woocommerce-checkout-page`.
- **Global Attributes & Variable Products**:
  - Create global attributes (`pa_color`, `pa_finish`, `pa_size`, `pa_scale`) with **`has_archives => true`** whenever clickable swatch terms or taxonomy archives are needed.
  - Convert multi-option products to `WC_Product_Variable` with pre-selected default attributes so users see an exact price and instant Add-to-Cart experience.
  - Leave bespoke/quote-only products as `simple` with empty price + dedicated category (e.g. `bespoke`) + Popup Quote button.
- **Native SKU / Attribute Live Search (Zero PHP Search Hooks)**:
  - Append SKU, category names, and attribute names cleanly into product `post_content` (or keep SKU visible) so Elementor Pro's native Live AJAX `search` widget matches by product code automatically.
- **Visual Taxonomy Swatches via ACF Color Picker (`Sanctioned exception: the only custom PHP in this skill`):**
  - Place this tiny snippet in the child theme's `functions.php` (not a snippet plugin, so it survives DB restores).
  - Attach an ACF Field Group (`location: taxonomy == pa_finish` or `pa_color`) with:
    - `swatch_color` (`type: color_picker`)
    - `swatch_tone` (`type: select`, optional photo filter tone)
  - Inject tiny dynamic inline CSS via `wp_add_inline_style` looping over `get_terms(['taxonomy' => 'pa_finish', 'hide_empty' => false])`:
    ```php
    $hex = (string) get_field( 'swatch_color', 'pa_finish_' . $term->term_id );
    if ( preg_match( '/^#[0-9A-Fa-f]{3,8}$/', $hex ) ) {
        $slug = esc_attr( $term->slug );
        $css .= ".card-swatches a[href*='/{$slug}/'],.card-swatches a[href\$='/{$slug}']{background:{$hex} !important;}";
        $css .= ".finish-filter .e-filter-item[data-filter='{$slug}']::before{background:{$hex} !important;}";
    }
    ```
  - Result: Clients edit existing swatch colors or create brand-new 4th/5th finishes right in `Products -> Attributes -> Configure Terms` with a visual color picker and zero CSS edits.

### C. Clinics & Medical Practices (`NO WooCommerce` unless prepaid)
- **ACF Post Types**: `doctor`, `medical_service`.
- **ACF Taxonomies**: `medical_specialty`, `clinic_branch`.
- **ACF Field Groups**: Doctor credentials, languages, consultation hours, booking notes; Service duration, preparation notes, FAQs.
- **Templates**: Loop Doctor Card, Loop Service Card, Single Doctor, Archive, Appointment Popup (`Elementor Form`).

### D. Restaurants & Hospitality (`NO WooCommerce` unless online checkout)
- **ACF Post Types**: `menu_item` (or `room_suite` for hotels).
- **ACF Taxonomies**: `menu_section` (Starters, Mains, Desserts, Drinks), `dietary_tag` (Vegan, Gluten-Free, Signature).
- **ACF Field Groups**: `item_price`, `item_calories`, `item_allergens`, `item_spicy_level`.
- **Templates**: Loop Menu Card, Taxonomy Filter bar, Reservation Popup.

### E. Agencies, Portfolios, SaaS & Editorial (`NO WooCommerce`)
- **Landing / Simple Corporate Site**: Skip ACF entirely if there are no custom repeating post types; build 100% in Elementor Pro + Forms.
- **Agency / Architecture Portfolio**: 1 ACF CPT (`project` / `case_study`) + 1 ACF Field Group (client, year, location, scope, deliverables, KPIs) + Loop Carousel + Projects Archive.
- **Blog / Magazine**: Native WP `post` + optional side ACF Field Group (editorial badge, read time, custom display date).

### F. Educational Platform / LMS (`Tutor LMS` + optional `WooCommerce`)
- **Courses, lessons, quizzes, enrolment, progress and certificates are Tutor's; do not model them in ACF.**
- **ACF scope (extras only):** Attach optional course metadata (duration, level, language, outcomes list, instructor bio fields) and a `course_stage` **taxonomy** on the Tutor course post — never a duplicate `course` or `lesson` post type.
- **Enrolment chain:** Link each sellable Tutor course to its WooCommerce product via course meta `_tutor_course_product_id` on the **course** post (not `_tutor_product` on the product). Keep guest checkout **off** (`woocommerce_enable_guest_checkout = no`). Enrolment triggers when the order reaches `Completed`. `BACS` is the manual-activation flow (order On Hold -> owner verifies transfer -> marks order `Completed`).
- **Eight-page map:** Courses archive, single course, lesson, quiz, student/instructor dashboard, cart, checkout, and my account. Dashboard and certificates are Tutor LMS pages, not custom Elementor templates.
- **Payments:** `BACS` for manual launch; `paymob-for-woocommerce` or Kashier when automated checkout is needed.
- **Security reference:** Run `wp-security-architect` -> `references/lms-and-ecommerce-security.md` for protected video, coupon limits, guest checkout, and IDOR checks.

---

## 2. Preventing ACF 6.8+ PHP 8.4 Admin Warnings (Mandatory CPT Registration Rule)

When registering an ACF Post Type programmatically via `acf_update_post_type()` in Mode A, **always merge with ACF's complete default settings array** so all 33+ label keys (`parent_item_colon`, `archives`, `attributes`, `featured_image`, etc.) exist. Omitting optional label keys causes PHP 8.4 `Undefined array key` warnings in `ACF -> Post Types`:

```php
$instance = acf_get_internal_post_type_instance( 'acf-post-type' );
$defaults = $instance->get_settings_array();
$config   = array_merge( $defaults, $custom_cpt_settings );
$config['labels'] = array_merge( $defaults['labels'], $custom_cpt_labels );
acf_update_post_type( $config );
```

---

## 3. Mode B / Mode C Portable ACF Export (`acf-export.json`)

When SSH/WP-CLI is unavailable, generate a standard ACF JSON export array containing both `acf-post-type` / `acf-taxonomy` definitions and `acf-field-group` objects so the client imports the entire data architecture in 1 click via **`ACF -> Tools -> Import`**.
