# WP Tidy integration

Pumpkin delegates WordPress hardening, core cleanup, login tweaks, and common plugin adjustments to the **[code-soup/wp-tidy](https://github.com/code-soup/wp-tidy)** Composer package instead of maintaining duplicate PHP in the theme.

## Bootstrap

After Composer autoload is loaded in `functions.php`, `includes/mods-wp/index.php` initializes:

1. `CodeSoup\Pumpkin\WpMods\Template_Router` (theme-specific routing; stays in Pumpkin)
2. `CodeSoup\Pumpkin\WpMods\Wp_Tidy_Bootstrap`, which registers `wp_tidy_config` and calls `CodeSoup\Wp_Tidy\Plugin::init()`

Install the dependency with:

```bash
composer require code-soup/wp-tidy
```

The theme `composer.json` already lists the package; run `composer install` in the theme root.

## Configuration

WP Tidy loads defaults and applies `apply_filters( 'wp_tidy_config', $defaults )`. Register additional callbacks **before** `Plugin::init()` runs (for example from a must-use plugin loaded before the theme).

See the [wp-tidy README](https://github.com/code-soup/wp-tidy/blob/master/README.md) and [module catalog](https://github.com/code-soup/wp-tidy/blob/master/docs/catalog.md) for every toggle and nested option.

### Legacy Pumpkin filters

These filters remain supported and map to wp-tidy module keys:

| Filter | Default | Effect |
|--------|---------|--------|
| `pumpkin_security_enabled` | `true` | When `false`, disables all `security.*` modules. When `true`, keeps package security defaults. If `security.login_generic_errors` stays enabled with wp-tidy’s default message, Pumpkin localizes that string to `Invalid credentials.` on the standard login form only (not lost-password, register, or reset flows). Custom `security.login_error_message` values are left unchanged. |
| `pumpkin_enable_theme_cleanup` | `false` | Controls `cleanup.disable_emojis` and `cleanup.dequeue_block_styles` (the behavior previously in `Theme_Cleanup`). Other wp-tidy cleanup modules follow package defaults unless you change them via `wp_tidy_config`. |

Legacy filters register on `wp_tidy_config` at priority **1** so child themes, mu-plugins, and other callbacks at the default priority can override them.

Prefer `wp_tidy_config` for new projects.

## What stayed in Pumpkin

The following are **not** part of wp-tidy and remain under `includes/`:

- **Template router** — `includes/mods-wp/class-template-router.php`
- **Template loader, script loader, theme setup** — `includes/wp-mods/`
- **ACF integration** — `includes/mods-plugins/`
- **Fragment cache** — `includes/cache/`