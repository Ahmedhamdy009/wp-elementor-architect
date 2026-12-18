# WP Elementor Architect

[![License: MIT](https://img.shields.io/badge/License-MIT-B8975E.svg)](LICENSE)
[![WordPress](https://img.shields.io/badge/WordPress-6.4%2B%20%7C%207.x-21759B.svg)](#)
[![Elementor](https://img.shields.io/badge/Elementor%20Pro-3.24%2B%20%7C%204.x-92003B.svg)](#)
[![Agent Skill Standard](https://img.shields.io/badge/AI%20Skill-Model%20Agnostic-161411.svg)](#)

**Universal, model-agnostic AI Agent Skill** for cloning or building **any website** — from a **live URL**, **screenshots/Figma mockups**, or an **HTML/React/Next.js codebase** — into a **structurally faithful, 100% editable, plugin-first WordPress + Elementor Pro website** (visual fidelity is checked by the QA gates in `references/pitfalls-and-qa-checklist.md`, not by the validator).

Works seamlessly across **Antigravity**, **Claude Code**, **OpenAI Codex**, **Cursor**, **Windsurf**, **Cline**, and any frontier AI model (**Gemini, Claude, GPT, DeepSeek, Llama**).

---

## Why This Skill Exists

Most AI WordPress converters fail in predictable ways:
- They dump raw static HTML into Elementor `html` widgets so clients cannot edit anything.
- They hardcode custom PHP templates, CPTs, meta boxes, modals, and search overlays instead of using **Elementor Pro Theme Builder**, **Loop Builder**, **Popup Builder**, **ACF**, and **WooCommerce**.
- They blindly install WooCommerce on real estate or corporate sites.
- They hit hidden **Elementor 3.24+/4.x production traps** (phantom 2nd CSS grid rows, `&gt;` CSS corruption, Elementor 4.x flex-stretch card gaps, wrong Popup background keys, floating sticky headers, unstyled archive/search pages, and ACF PHP 8.4 admin warnings).

**`wp-elementor-architect`** encodes rules and schemas used on the author's own builds (no third-party users yet), a zero-dependency validator, and a dependency-ordered blueprint deployer.

---

## Core Capabilities

- **Multi-Source Ingestion**: Clone from a live website URL, design screenshots/Figma mockups, or local HTML/React/Next.js codebases.
- **Domain Auto-Detection (Zero Bloat)**:
  - **Real Estate**: ACF `property` / `compound` CPTs + City/Type/Status taxonomy filters + Viewing Popup (**NO WooCommerce**).
  - **E-Commerce Stores**: WooCommerce Simple & Variable products, global attributes, ACF visual color swatches, Dual Taxonomy Filters, Cart/Checkout.
  - **Clinics / Restaurants / Agencies / SaaS / Blogs**: Activates only the exact stack required — skips WooCommerce (and skips ACF on simple landing sites).
  - **Educational Platforms / LMS (Optional)**: `Elementor + Pro + Tutor LMS` (+ `WooCommerce` only if selling); Tutor owns courses/lessons/quizzes/enrolment/certificates.
- **3 Adaptive Execution Modes**:
  1. **Mode A — Full Server Automation (`SSH + WP-CLI`)**: End-to-end plugin provisioning, Site Kit globals, ACF/WooCommerce setup, media upload, dependency-ordered deployment, cache flush, and live verification.
  2. **Mode B — No-SSH API Mode (`Elementor MCP + WP REST API`)**: Builds pages, global styles, media, and posts/products directly over MCP/REST without server shell access, generating 1-click import files for unsupported types (e.g., `acf-export.json`).
  3. **Mode C — Offline Portable Package**: Generates validated `-importable.json` Elementor templates, `acf-export.json`, minimal child theme, and a 3-minute import guide.
- **RTL & LTR Native Support**: Full Arabic/Hebrew/Persian RTL and English/Latin LTR fidelity.

---

## Repository Structure

```text
wp-elementor-architect/
├── SKILL.md                                # Master 7-phase workflow & plugin-first rules
├── README.md                               # Documentation & installation guide (EN + AR)
├── CHANGELOG.md                            # Version history
├── LICENSE                                 # MIT License
├── .github/workflows/tests.yml             # CI (Python 3.9 & 3.12 validator tests)
├── references/
│   ├── elementor-pro-schemas.md            # Elementor 3.x/4.x + Pro JSON & MCP reference
│   ├── acf-and-woo-patterns.md             # Real estate, e-commerce, clinic, restaurant, LMS & swatch blueprints
│   └── pitfalls-and-qa-checklist.md        # 21 production traps & 6-gate forensic QA protocol
├── scripts/
│   ├── validate_elementor_bundle.py        # Zero-dependency Elementor JSON schema & pitfall validator
│   └── deploy_elementor_blueprint.php      # Dependency-ordered WP-CLI deployment engine (dry-run/journal/rollback)
└── tests/                                  # Validator fixtures, unittest suite & manual deployer checklist
```

---

## Installation (All AI Coding Agents)

Clone this repository directly into your agent's global skills directory:

### Windows (PowerShell)

```powershell
# Antigravity
git clone https://github.com/Ahmedhamdy009/wp-elementor-architect.git "$env:USERPROFILE\.gemini\config\skills\wp-elementor-architect"

# Claude Code
git clone https://github.com/Ahmedhamdy009/wp-elementor-architect.git "$env:USERPROFILE\.claude\skills\wp-elementor-architect"

# OpenAI Codex
git clone https://github.com/Ahmedhamdy009/wp-elementor-architect.git "$env:USERPROFILE\.codex\skills\wp-elementor-architect"

# Universal .agents directory (Cursor / multi-agent CLIs)
git clone https://github.com/Ahmedhamdy009/wp-elementor-architect.git "$env:USERPROFILE\.agents\skills\wp-elementor-architect"
```

### macOS / Linux (Bash)

```bash
# Antigravity
git clone https://github.com/Ahmedhamdy009/wp-elementor-architect.git ~/.gemini/config/skills/wp-elementor-architect

# Claude Code
git clone https://github.com/Ahmedhamdy009/wp-elementor-architect.git ~/.claude/skills/wp-elementor-architect

# OpenAI Codex
git clone https://github.com/Ahmedhamdy009/wp-elementor-architect.git ~/.codex/skills/wp-elementor-architect

# Universal .agents directory
git clone https://github.com/Ahmedhamdy009/wp-elementor-architect.git ~/.agents/skills/wp-elementor-architect
```

---

## How to Use

The skill triggers **automatically** whenever you ask your agent to clone or convert a website/URL/screenshot/codebase into WordPress with Elementor Pro — or invoke it explicitly by name (`wp-elementor-architect`) for strict adherence.

### Prompt Examples (English)

- **Clone a live URL (Auto-Detect Real Estate — No WooCommerce)**:
  > Use `wp-elementor-architect` to replicate `https://example-realestate.com` onto my WordPress site using Elementor Pro Theme Builder and ACF (properties, cities, property types, live filters, and viewing request popup). Keep custom PHP at zero.
- **Convert Screenshots via Elementor MCP (No SSH Access)**:
  > Use `wp-elementor-architect` in Mode B (Elementor MCP) to build these attached landing page screenshots into native Elementor containers and global styles, and export any needed ACF field groups as JSON.
- **Migrate a Static Store Codebase to WooCommerce + Elementor Pro**:
  > Use `wp-elementor-architect` to convert this local HTML/React storefront into WordPress + WooCommerce variable products + ACF color swatches + Elementor Pro Theme Builder, then verify every route and checkout flow.

### أمثلة للاستخدام (بالعربية)

- **نسخ رابط موقع عقارات بدون ووكومرس**:
  > استخدم مهارة `wp-elementor-architect` لنسخ موقع العقارات هذا على ووردبريس باستخدام إليمينتور برو وإضافة الحقول المخصصة مع فلاتر المدينة ونوع الوحدة وصفحة العقار الفردي والأرشيف بدون كود مخصص.
- **بناء متجر إلكتروني من صور أو كود جاهز**:
  > استخدم مهارة `wp-elementor-architect` لتحويل هذا التصميم إلى متجر ووردبريس كامل بإليمينتور برو وووكومرس مع منتجات متعددة الأنواع ومربعات ألوان مرئية وفلاتر فورية وفحص كامل للموقع.
- **العمل عبر ربط إليمينتور بدون صلاحية خادم كاملة**:
  > استخدم مهارة `wp-elementor-architect` بالوضع الثاني عبر ربط إليمينتور لبناء هذه الصفحات بالأدوات الأصلية وتصدير أي ملفات حقول مخصصة جاهزة للاستيراد.

---

## Built-In CLI Tools

### 1. Elementor Bundle Validator (`scripts/validate_elementor_bundle.py`)

Validate a single JSON template or an entire directory before importing or deploying:

```bash
python scripts/validate_elementor_bundle.py ./elementor-output/templates

# For pre-deploy raw templates containing __POPUP_*__ placeholders:
python scripts/validate_elementor_bundle.py ./elementor-output/raw-data --allow-placeholders

# Machine-readable JSON output for CI pipelines:
python scripts/validate_elementor_bundle.py ./elementor-output/templates --json
```

**What it catches automatically**:
- Raw `html` widget dumps (error by default; opt-in warning via `--allow-html`)
- Elementor 3.24+/4.x phantom 2-row CSS Grid bug (`container_type: "grid"` missing `grid_rows_grid`)
- Elementor 4.x invalid container `content_width: "auto"` and stretched 3-child flex header rows (recommends CSS Grid `auto 1fr auto`)
- Silent custom CSS class drops (`css_classes` placed on widgets instead of `_css_classes`, or `_css_classes` placed on containers instead of `css_classes`)
- Loop card root containers missing explicit `flex_gap` (preventing default `--widgets-spacing: 20px` image/body seams) and asymmetric sidebar grids missing `align_items: "start"`
- Silent `taxonomy-filter` failures caused by non-7-char `loop-grid` target IDs (`^e-filter-[a-z0-9]{7}-`) or missing loop-grid references
- WordPress `&gt;` sanitization bugs and risky `selector >` rules in `custom_css`
- Invalid Elementor Popup background keys (`popup_style_background_color`)
- Unresolved `__POPUP_*__` / `__LOOP_*__` / `__TPL_*__` placeholders
- Duplicate or missing element IDs, invalid document types, and reports the number of `__globals__` bindings per template (it does not verify that each token exists in the Kit)
- Unknown/misspelled `widgetType` values (error by default; add genuine third-party slugs to `KNOWN_CUSTOM_WIDGETS`)

### 2. Dependency-Ordered WP-CLI Blueprint Deployer (`scripts/deploy_elementor_blueprint.php`)

Deploy an entire Elementor Pro site in strict dependency order (`base_loops` -> `popups` -> `dependent_loops` -> `theme_builder` -> `pages` -> conditions cache regeneration -> CSS cache flush):

```bash
wp --path=/var/www/your-site eval-file scripts/deploy_elementor_blueprint.php ./manifest.json ./raw-data
```

---

## License

MIT License — see [LICENSE](LICENSE) for details.
