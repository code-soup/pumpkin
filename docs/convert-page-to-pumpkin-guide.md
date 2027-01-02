# Convert a WordPress page to Pumpkin (current generation)

**Audience:** Developers and AI agents migrating site pages into the **Pumpkin** theme architecture used on **codesoup.co** (pumpkin `develop` + codesoup PR #1 / v134 patterns).

**Goal:** Take an existing page (HTML mockup, legacy theme template, or block editor layout) and land it as a **folder-based template** with **reusable components**, **colocated assets**, and **predictable PHP**—without flexible ACF section pickers or widget areas.

**Reference implementations:** `code-soup/codesoup` branch `agent/pumpkin-rebuild-e373` (homepage + project single), `code-soup/pumpkin` `develop` (this repo — boilerplate docs under `docs/`).

**Cursor skill:** [.cursor/skills/convert-page-to-pumpkin/SKILL.md](../.cursor/skills/convert-page-to-pumpkin/SKILL.md) — load it for agent workflows on page conversion.

---

## 1. Target architecture (mental model)

| Old habit | Pumpkin / codesoup (new) |
|-----------|---------------------------|
| `page-templates/foo.php` at theme root | `templates/post-type/page/{slug}/index.php` |
| ACF flexible content / `_sections` repeater | **One page = one template**; sections are **PHP includes or components**, not admin-reorderable |
| Widget areas / `dynamic_sidebar()` | **`templates/shared/components/*`** rendered from PHP |
| Global `header.php` full of logic | Shared chrome via `base.php` + `templates/shared/parts/*`; page sets flags in **`page-config.php`** |
| Inline `<script src="cdn...">` | **npm + webpack**; GSAP/fonts bundled |
| SCSS nested with `&` (codesoup v134 rule) | **Flat SCSS** selectors per file |
| Hardcoded nav/footer copy | **ACF Options** (`CodeSoup\ACFOptions\Options`) where site-wide |

WordPress still selects the template from **Page → Template** dropdown. The theme's **Template Router** maps that choice to a folder under `templates/post-type/`.

---

## 2. Repository layout (where files live)

```
theme-root/
├── base.php                    # HTML shell, pumpkin_page_* actions
├── functions.php               # Composer autoload → Bootstrap
├── page-config.php             # Optional root stub
├── includes/                   # PHP: bootstrap, integrations, utils (classmap)
├── src/
│   ├── config/                 # Webpack
│   ├── icons/                  # SVG → spritemap
│   ├── styles/                 # Global SCSS (common, components, abstracts)
│   └── scripts/                # Global JS entrypoints
├── dist/                       # Built assets (committed for deploy)
└── templates/
    ├── shared/
    │   ├── parts/                # head, header, footer (fallback chain)
    │   └── components/
    │       └── {kebab-name}/
    │           ├── Component.php # extends CodeSoup\Pumpkin\Core\Component
    │           ├── templates/    # default.php, list.php, …
    │           ├── scss/         # optional component SCSS imported from template bundle
    │           └── assets/       # images/svg colocated with component
    └── post-type/
        ├── page/
        │   └── homepage/         # one folder per Page Template
        │       ├── index.php     # main markup (or orchestrates includes)
        │       ├── page-config.php
        │       ├── scss/index.scss
        │       └── js/index.js
        └── project/
            ├── index.php         # CPT single
            ├── scss/index.scss
            └── js/index.js
```

Webpack **discovers** `templates/post-type/**/scss` and `js` automatically (pumpkin `develop`). After adding files: `npm run build` (dev) or `npm run build:prod` (Ziploy on site themes).

---

## 3. Decision guide: how to break the page down

Use this order when converting a design or legacy template.

### Step A — Identify the WordPress surface

| If the URL is… | Folder |
|----------------|--------|
| Static page with custom layout | `templates/post-type/page/{template-name}/` |
| Custom post type single | `templates/post-type/{post-type}/` |
| Taxonomy archive | `templates/taxonomy/{taxonomy}/` or shared fallback |
| Site-wide chrome only | `templates/shared/parts/` or one **component** |

`{template-name}` matches the folder name; WordPress label comes from the folder (auto-discovered).

### Step B — Split markup into three buckets

1. **Page template (`index.php`)** — layout and section order **fixed in code**. Queries, loops, wiring ACF fields to markup. Keeps the "story" of the page readable top-to-bottom.
2. **Section partials (optional)** — `sections/hero.php`, `sections/projects.php` when a template is long but **not** reused elsewhere. Included from `index.php` only; **no** ACF flexible picker.
3. **Shared components** — markup + behavior used on **2+ templates** or worth testing in isolation. Examples on codesoup: `ProjectCard`, `NewsletterForm`, `ChangelogFeed`, `SiteSidebarProject`, `AiPromptModal`.

```
┌─────────────────────────────────────┐
│  index.php (page template)          │
│  ├── queries + ACF reads            │
│  ├── optional sections/*.php        │
│  └── Component::render( $args )     │
└─────────────────────────────────────┘
           │
           ▼
┌─────────────────────────────────────┐
│  Component (shared)                 │
│  ├── Component.php — API, defaults  │
│  ├── templates/*.php — HTML only    │
│  └── scss/ / js/ if component-owned │
└─────────────────────────────────────┘
```

### When to extract a component (checklist)

Create `templates/shared/components/{name}/` when **any** of these are true:

- Same UI appears on homepage **and** single (card, tag pill, modal).
- The block has non-trivial JS (filter chips, expand/collapse, copy button).
- You want `render( [ 'post_id' => $id, 'template' => 'compact' ] )` with args.
- Designers will reuse the pattern on a future page without copy-paste.

Keep inline in `index.php` when:

- Markup is unique to one page and unlikely to repeat.
- It is pure static chrome with no args (a single hero band with one ACF group is fine in `index.php`).

### Step C — Data: ACF and options

| Data kind | Where |
|-----------|--------|
| Copy for **one page template** | ACF field group location: `page_template == template-homepage` (flat groups, not flexible) |
| **Project** fields | Field group on `post_type == project` |
| Nav labels, footer, GF form IDs | Theme options (`pumpkin_general`, `pumpkin_footer`, …) via **codesoup/acf-options** |
| Synced GitHub README / tags | Post meta + utils (`GitHub_Readme`, `Tag_Pill`) — site theme only; see codesoup `docs/github-project-sync.md` |

Export JSON to `includes/mods-plugins/acf/json/` (or theme's acf json path).

### Step D — `page-config.php` (per template)

Turn off jQuery, hide sidebar, etc.:

```php
<?php
defined( 'ABSPATH' ) || die;

\CodeSoup\Pumpkin\Core\PageConfig::setConfig( 'ENABLE_JQUERY', false );
```

Codesoup homepage sets `ENABLE_JQUERY` false; project single may enable features as needed.

---

## 4. Worked pattern: homepage (codesoup v134)

**Folder:** `templates/post-type/page/homepage/` (in **codesoup** site repo, not pumpkin boilerplate)

**`index.php` responsibilities:**

- Load hero fields from ACF (`_sections` group legacy shape or direct fields).
- `WP_Query` for `project` CPT.
- Build tag chips via `Tag_Pill::terms_on_published_projects( true )` (respects **inactive tags**).
- Loop projects → wrap `ProjectCard::render( [ 'post_id' => $id ] )`.
- Insert static **help card** in grid (not a CPT).
- Delegate feed to `ChangelogFeed::render()` and newsletter to `NewsletterForm::render()`.
- Emit `AiPromptModal::render()` once at bottom.

**Components used:** `ProjectCard`, `ChangelogFeed`, `NewsletterForm`, `AiPromptModal`.

**JS (`js/index.js`):** chip filter GSAP/motion, hash sync—scoped to homepage bundle only.

**SCSS (`scss/index.scss`):** imports page sections; **no `&` nesting** per codesoup constraint.

---

## 5. Worked pattern: project single (CPT)

**Folder:** `templates/post-type/project/` (codesoup site repo)

**`index.php` responsibilities:**

- Breadcrumb + title + tags (via `Tag_Pill::filter_active_terms` + `ProjectCard::render_tag`).
- Two-column layout: article column (codesoup short doc, install snippet, AI prompts, README HTML, changelog comments).
- Sidebar column: **one component call** `SiteSidebarProject::render( [ 'post_id' => $post_id ] )`.
- "More tools" query + prev/next nav.

**Reuse:** Cards on homepage use `ProjectCard`; singles use the same tag styling helpers for consistency.

---

## 6. Creating a new shared component (template for agents)

**1. Folder name:** kebab-case → PHP namespace `CodeSoup\Pumpkin\Components\{PascalCase}`.

**2. `Component.php`:**

```php
<?php

declare( strict_types=1 );

namespace CodeSoup\Pumpkin\Components\ExampleWidget;

use CodeSoup\Pumpkin\Core\Component as BaseComponent;

defined( 'ABSPATH' ) || die;

final class Component extends BaseComponent {

	/**
	 * @param array{title?: string, variant?: string} $args
	 */
	public static function render( array $args = [] ): string {
		$args = wp_parse_args(
			$args,
			[
				'title'   => '',
				'variant' => 'default',
			]
		);

		$template = self::get_template_path( $args['variant'] );
		if ( ! is_readable( $template ) ) {
			return '';
		}

		ob_start();
		include $template;
		return (string) ob_get_clean();
	}
}
```

**3. `templates/default.php`:** HTML + `esc_*`; no business logic beyond display.

**4. Register autoload:** Register the component in `composer.json` PSR-4 (see `website-logo`) or rely on `Component::register_autoload()` where configured.

**5. Styles:** Either import component SCSS from the **page bundle** that uses it, or from `src/styles/components/` if truly global.

**6. Usage:**

```php
use CodeSoup\Pumpkin\Components\ExampleWidget\Component as ExampleWidget;

echo ExampleWidget::render( [ 'title' => __( 'Hello', 'pumpkin' ) ] );
```

---

## 7. Migrating a legacy page (step-by-step checklist)

Use this as an agent task list.

1. **Name the template** — e.g. `about` → folder `templates/post-type/page/about/`.
2. **Copy structure** from the closest existing template (`homepage` on codesoup, or pumpkin `demo` page).
3. **Add `index.php`** — paste semantic HTML from mockup; replace static text with `esc_html_e` / ACF `get_field`.
4. **Extract components** — any repeating block → `templates/shared/components/`.
5. **Add `page-config.php`** — jQuery, sidebar flags.
6. **Add `scss/index.scss` + `js/index.js`** — port CSS from mockup; flat selectors; hook JS in `index.js` only.
7. **Run `npm run build`** — verify `dist/` entries for `page-about.css` / `page-about.js` (names follow webpack discovery).
8. **ACF** — create field group tied to `page_template == template-about`; export JSON.
9. **Enqueue check** — asset loader traits should pick up template assets when the template runs (avoid manual `wp_enqueue` in the template when pumpkin handles it).
10. **Smoke** — create WP page, assign template, confirm 200 and assets load.
11. **Do not** add flexible `_sections` or widget areas unless explicitly out of scope.

---

## 8. Example: converting a simple "About" page

**Input:** Single mockup with hero, team grid, CTA to contact.

**Output structure:**

```
templates/post-type/page/about/
├── index.php
├── page-config.php          # ENABLE_JQUERY false
├── scss/index.scss
└── js/index.js              # empty or smooth scroll only

templates/shared/components/team-member/
├── Component.php
└── templates/default.php      # avatar, name, role args
```

**`index.php` sketch:**

```php
<?php
defined( 'ABSPATH' ) || die;

use CodeSoup\Pumpkin\Components\TeamMember\Component as TeamMember;

$hero_title = get_field( 'about_title' ) ?: get_the_title();
$members    = get_field( 'team_members' ); // repeater: photo, name, role
?>
<div class="about-page">
	<h1><?php echo esc_html( $hero_title ); ?></h1>
	<div class="team-grid">
		<?php
		if ( is_array( $members ) ) {
			foreach ( $members as $row ) {
				echo TeamMember::render( $row ); // phpcs:ignore
			}
		}
		?>
	</div>
	<p><a href="<?php echo esc_url( home_url( '/#contact' ) ); ?>"><?php esc_html_e( 'Contact us', 'pumpkin' ); ?></a></p>
</div>
```

Team member HTML lives only in `TeamMember` component—usable later on careers page.

---

## 9. Anti-patterns (do not ship)

- Empty `<main>` waiting for ACF flexible sections to render at runtime.
- Pasting full plugin CSS frameworks or CDN GSAP/fonts on codesoup.
- SCSS like `.card { &:hover { } }` on codesoup v134 (use separate flat rules).
- Duplicating tag pill HTML instead of `Tag_Pill` / `ProjectCard::render_tag` (site theme).
- WordPress widgets for sidebars that must match design system components.
- Agent attribution in commits or code.

---

## 10. Pumpkin docs to read in repo

In **this repository** (`develop`):

- [`template-loader.md`](./template-loader.md) — hierarchy and folder routing
- [`static-components.md`](./static-components.md) — component class pattern
- [`webpack-build-system.md`](./webpack-build-system.md) — entries and `dist/`
- [`theme-options.md`](./theme-options.md) — options pages
- [`global-php-config.md`](./global-php-config.md) — `PageConfig` keys
- [`wp-tidy.md`](./wp-tidy.md) — security/cleanup package integration

Codesoup **site theme** only (private repo `code-soup/codesoup`, branch `agent/pumpkin-rebuild-e373`):

- `docs/github-project-sync.md` — project CPT + tags
- `docs/ziploy-deploy.md` — deploy workflows

Project Library (Code Soup agent store) may also hold `codesoup-revamp-scope.md` — one template per page, no flexible sections on the live site.

---

## 11. Copy-paste prompt block (for another AI)

Use the following as a **system or task prompt** when handing off a page conversion:

```markdown
You are converting a WordPress page into the Code Soup Pumpkin theme (codesoup.co generation).

Rules:
- One page = one folder under `templates/post-type/page/{name}/` with `index.php`, `page-config.php`, `scss/index.scss`, `js/index.js`.
- Do NOT use ACF flexible content or widget areas. Sections are PHP includes or `Component::render()` calls.
- Shared UI → `templates/shared/components/{kebab}/Component.php` + `templates/*.php`, namespace `CodeSoup\Pumpkin\Components\{Name}`.
- Site-wide strings and forms → ACF Options (`CodeSoup\ACFOptions\Options`), not hardcoded.
- Assets via webpack only; run `npm run build`. No CDN. SCSS flat selectors (no `&` nesting) on codesoup.
- Text domain `pumpkin`; escape all output; strict types in new PHP files.
- Follow live examples: codesoup `templates/post-type/page/homepage/index.php` and `templates/shared/components/project-card/`.

Deliverables:
1. File tree listing new/changed paths
2. PHP templates + components
3. SCSS/JS bundles
4. ACF JSON export snippet or field list with locations
5. Short smoke-test steps (WP admin: assign template, check dist URLs)

Input I will provide: [paste mockup HTML, screenshots, or legacy template path]
Target template name: [e.g. about]
```

---

## 12. Cursor skill in this repo

Agents should load **[`.cursor/skills/convert-page-to-pumpkin/SKILL.md`](../.cursor/skills/convert-page-to-pumpkin/SKILL.md)** when doing page conversion work. It enforces checklist §7, requires a file tree before code, and points at this guide for depth.

**Trigger phrases:** "convert page to pumpkin", "migrate template to codesoup theme", "break page into components".

Refresh canonical examples (§4–§5, §8) when codesoup `agent/pumpkin-rebuild-e373` or pumpkin `develop` moves materially.

---

## Revision

- **2026-01-02** — Initial draft for Mr B review (Project Library); copied into pumpkin with skill promotion (§12).