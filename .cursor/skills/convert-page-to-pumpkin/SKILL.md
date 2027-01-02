---
name: convert-page-to-pumpkin
description: Migrate a WordPress page into Pumpkin folder templates and shared components (no ACF flexible sections or widget areas). Use for codesoup-style page builds on pumpkin develop.
metadata:
  version: 1.0.0
  reference: docs/convert-page-to-pumpkin-guide.md
---

# Convert page to Pumpkin

Guides migration of a WordPress page into **folder-based templates** with **reusable components**, colocated SCSS/JS, and webpack-built assets.

## When to Use

- Converting a mockup, legacy theme template, or block layout into Pumpkin / codesoup.co generation architecture.
- Trigger phrases: "convert page to pumpkin", "migrate template to codesoup theme", "break page into components".
- Building a new `templates/post-type/page/{name}/` template on `code-soup/pumpkin` `develop` or a site theme forked from it.

## When NOT to Use

- Pages that should stay on **ACF flexible "Sections"** only (boilerplate default) — see `docs/flexible-field-sections.md` instead.
- Site-only features (GitHub project sync, Ziploy, inactive tags) that live in `code-soup/codesoup`, not the boilerplate.
- Quick typography/copy tweaks with no new template folders.
- Replacing repo `README.md` onboarding — read `docs/template-loader.md` and related docs first.

## Instructions

1. **Read** [`docs/convert-page-to-pumpkin-guide.md`](../../../docs/convert-page-to-pumpkin-guide.md) (full mental model, checklist, examples).
2. **Read** in this repo: `docs/template-loader.md`, `docs/static-components.md`, `docs/webpack-build-system.md`, `docs/theme-options.md`, `docs/global-php-config.md`.
3. **Name the template** → folder `templates/post-type/page/{kebab-name}/`.
4. **Output a file tree** (new/changed paths) **before** writing code.
5. **Implement** `index.php`, optional `sections/*.php`, `page-config.php`, `scss/index.scss`, `js/index.js`.
6. **Extract** UI reused on 2+ templates → `templates/shared/components/{kebab}/Component.php` + `templates/*.php`, namespace `CodeSoup\Pumpkin\Components\{PascalCase}`.
7. **Data**: page-scoped ACF groups (flat, not flexible); site-wide strings → `CodeSoup\ACFOptions\Options`; export JSON under `includes/mods-plugins/acf/json/`.
8. **Build**: `npm run build` or `npm run build:prod`; confirm `dist/` entries for the template bundle.
9. **Smoke**: WP admin → assign Page Template → verify markup and asset URLs.
10. **Do not** add flexible `_sections`, widget areas, CDN scripts/fonts, or agent attribution in commits.

**Canonical live examples** (site theme, not boilerplate): `code-soup/codesoup` branch `agent/pumpkin-rebuild-e373` — `templates/post-type/page/homepage/` and `templates/shared/components/project-card/`.

## Output Format

Deliver, in order:

1. File tree (new/changed paths)
2. PHP templates + any new components
3. SCSS/JS bundles
4. ACF field list or JSON export snippet with locations
5. Short smoke-test steps (admin + dist URLs)

## Example

**User:** "Convert our About mockup into pumpkin template `about`."

**Agent:**

1. Loads this skill + `docs/convert-page-to-pumpkin-guide.md` §7–§8.
2. Proposes tree: `templates/post-type/page/about/{index,page-config,scss,js}` + optional `templates/shared/components/team-member/`.
3. Implements flat SCSS (no `&` nesting on codesoup v134 site themes), `Component::render()` for team cards, `PageConfig::setConfig( 'ENABLE_JQUERY', false )`.
4. Runs `npm run build`; lists dist CSS/JS names.
5. Replies with tree + smoke steps — no flexible sections.