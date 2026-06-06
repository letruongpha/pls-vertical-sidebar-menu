# PLS Vertical Sidebar Menu — Architecture Wiring & Feature Completion (Design Spec)

**Date:** 2026-06-06
**Status:** Approved for planning
**Supersedes (operationally):** `2026-03-17-pls-vsm-features-1-6-design.md` — this spec keeps the same feature scope but fixes the broken wiring that left that work non-functional.

## 1) Problem Statement

The plugin currently ships **two parallel, mutually inconsistent codebases**:

- `pls-vertical-menu.php` — a self-contained single-file class (`PLS_Vertical_Sidebar_Menu`) that calls `::init()` at the bottom. **This is the only code that actually runs.** It provides: nav menu location, Customizer color settings, conditional asset enqueue, sidebar markup (desktop + mobile off-canvas FAB), icon extraction, logo resolution, and a live clock.
- `inc/` — a parallel set of classes (`PLS_VSM_Plugin`, `PLS_VSM_Settings`, `PLS_VSM_Display_Rules`, `PLS_VSM_Renderer`, `PLS_VSM_Icons`) implementing the 2026-03-17 spec.

**The `inc/` code is never loaded** — there is no `require`/`include` anywhere, and the bootstrap (`pls-vertical-menu.php`) is unaware of it. Even if loaded, it would fatal-error because:

- `inc/class-plugin.php` calls `PLS_VSM_Assets::init()` and `PLS_VSM_Integrations::init()` — **these classes do not exist anywhere**.
- All `inc/` files reference undefined constants: `PLS_VSM_TEXT_DOMAIN`, `PLS_VSM_PLUGIN_FILE`, `PLS_VSM_MENU_LOCATION`.

**Consequence:** All six approved features (display rules, admin settings page, icon UX, persistent state, submenu accordion, style presets, block/shortcode/widget, migration) are written but inert. End users get only the legacy single-file behavior.

This spec defines the work to wire `inc/` correctly, create the missing classes, complete features 1–6, and converge on a single source of truth — **without breaking the running site** (chosen approach: A — bootstrap loader + consolidation).

## 2) Confirmed Decisions

| Topic | Decision |
|-------|----------|
| Approach | **A — Bootstrap loader.** `pls-vertical-menu.php` becomes a thin loader (constants + requires + boot). Legacy logic migrates into `inc/` classes. No second render system runs in parallel. |
| Feature scope | **All 6 features** per 2026-03-17 spec, including Gutenberg block + Widget. |
| Backward compat | Plugin is in **development, not production.** Migration is still kept (idempotent, harmless) but no production data is at risk. |
| Customizer | **Keep both** Customizer and Settings page. Customizer manages **colors only**; Settings page manages everything else. |
| Conflict rule | **Single source of truth = option `pls_vsm_settings`.** Customizer color controls write directly into `pls_vsm_settings[colors][...]` via WordPress native `option[key][subkey]` setting type. No two-way sync, no divergence possible. |
| SVG security | SVG/image icons render via `<img src="...">` only (browsers do not execute scripts in SVGs loaded via `<img>`). **No inline SVG**, so no SVG sanitizer needed. Icons stored as attachment IDs with `image/*` MIME validation. |
| Render position | Auto-inject hooks **`wp_footer` only** (not `wp_body_open`/`flatsome_after_body_open`), so manual entrypoints (shortcode/block/widget) always render first and win precedence. Sidebar is `position: fixed`, so DOM position does not affect layout. |

## 3) Target File Structure

```text
pls-vertical-menu.php          # thin bootstrap loader (~40 lines)
inc/
  class-plugin.php             # orchestrator — central hook registration  (exists; rewire)
  class-settings.php           # settings page + sanitize + migration       (exists; text-domain fixes)
  class-display-rules.php      # should_render() context evaluation          (exists; OK)
  class-renderer.php           # single source of markup for all entrypoints (exists; consolidate logo/clock)
  class-icons.php              # admin icon fields + runtime resolution       (exists; OK)
  class-customizer.php         # NEW — color-only Customizer → pls_vsm_settings[colors]
  class-assets.php             # NEW — conditional enqueue + inline color vars + presets + clock localize
  class-integrations.php       # NEW — auto-inject + shortcode + block register + widget register
  class-submenu.php            # NEW — submenu caret/ARIA markup (server)
  class-widget.php             # NEW — WP_Widget → Renderer::render()
blocks/
  vertical-sidebar/
    block.json                 # NEW — dynamic block definition
    index.js                   # NEW — editor registration script
assets/
  style.css                    # extend: style presets + submenu caret styles
  script.js                    # extend: persistent state + submenu accordion
  admin.js                     # NEW (optional) — icon media picker wiring
  admin.css                    # NEW (optional) — admin field styling
CHANGELOG.md                   # NEW — required by 2026-03-17 spec
```

**Removed:** `inc/_tool_test.txt` (stray test artifact containing `hello2`).

## 4) Bootstrap (`pls-vertical-menu.php`)

Reduced to constants + requires + boot:

```php
<?php
/* Plugin header retained, Version bumped to 2.0.0 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'PLS_VSM_VERSION',       '2.0.0' );
define( 'PLS_VSM_TEXT_DOMAIN',   'pls-vertical-sidebar-menu' );
define( 'PLS_VSM_MENU_LOCATION', 'pls_vertical_menu' );
define( 'PLS_VSM_PLUGIN_FILE',   __FILE__ );
define( 'PLS_VSM_PLUGIN_DIR',    plugin_dir_path( __FILE__ ) );
define( 'PLS_VSM_PLUGIN_URL',    plugin_dir_url( __FILE__ ) );

require_once PLS_VSM_PLUGIN_DIR . 'inc/class-settings.php';
require_once PLS_VSM_PLUGIN_DIR . 'inc/class-display-rules.php';
require_once PLS_VSM_PLUGIN_DIR . 'inc/class-icons.php';
require_once PLS_VSM_PLUGIN_DIR . 'inc/class-submenu.php';
require_once PLS_VSM_PLUGIN_DIR . 'inc/class-renderer.php';
require_once PLS_VSM_PLUGIN_DIR . 'inc/class-customizer.php';
require_once PLS_VSM_PLUGIN_DIR . 'inc/class-assets.php';
require_once PLS_VSM_PLUGIN_DIR . 'inc/class-widget.php';
require_once PLS_VSM_PLUGIN_DIR . 'inc/class-integrations.php';
require_once PLS_VSM_PLUGIN_DIR . 'inc/class-plugin.php';

PLS_VSM_Plugin::init();
```

**Note on `define()` vs `const`:** The existing `inc/` files use bare constant names (`PLS_VSM_TEXT_DOMAIN`) — `define()` in the bootstrap satisfies these. No class constants needed.

## 5) Data Model — Single Source of Truth

Primary option (array): **`pls_vsm_settings`** (schema = `PLS_VSM_Settings::defaults()`).

```php
'render_mode'           => 'hybrid',      // hybrid | manual
'global_inject_enabled' => 1,             // 0 | 1
'mobile_fab_enabled'    => 1,             // 0 | 1
'default_collapsed'     => 1,             // 0 | 1
'submenu_behavior'      => 'single',      // single | multiple
'style_preset'          => 'minimal',     // minimal | glass | bold | dark
'auth_state'            => 'all',         // all | logged_in | guest
'theme_compat_mode'     => 'auto',        // auto | generic | flatsome   (NEW key)
'include_post_types'    => [],            // array<string>
'include_page_ids'      => [],            // array<int>
'include_woo_pages'     => [],            // array<string: shop|cart|checkout|account>
'exclude_page_ids'      => [],            // array<int>
'exclude_roles'         => [],            // array<string>
'colors'                => [
    'sidebar_bg_color'             => '#1e5db8',
    'text_icon_color'              => '#ffffff',
    'active_hover_bg_color'        => '#37b24d',
    'active_hover_text_icon_color' => '#ffffff',
    'toggle_bg_color'              => '#37b24d',
],
```

`theme_compat_mode` is added to `defaults()`, `sanitize_settings()` (enum allowlist `auto|generic|flatsome`), and the settings page form.

### Menu item meta (icons)

- `_pls_vsm_icon_type`: `lineawesome | svg | legacy_class`
- `_pls_vsm_icon_value`: icon class string, OR attachment ID (for svg/image)

## 6) Customizer ↔ Settings Convergence (`class-customizer.php`)

`PLS_VSM_Customizer::init()` hooks `customize_register` and registers a section with 5 color controls. **Each color setting targets the shared option via subkey path:**

```php
$wp_customize->add_setting(
    'pls_vsm_settings[colors][sidebar_bg_color]',
    array(
        'type'              => 'option',
        'default'           => '#1e5db8',
        'sanitize_callback' => 'sanitize_hex_color',
        'transport'         => 'refresh',
    )
);
$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize,
    'pls_vsm_settings[colors][sidebar_bg_color]',
    array( 'label' => __( 'Sidebar Background Color', 'pls-vertical-sidebar-menu' ), 'section' => $section_id )
) );
```

WordPress natively reads/writes `option[key][subkey]` against the `pls_vsm_settings` array option. Result: Customizer and Settings page edit the **same** storage location for colors — they can never diverge. Settings page owns all non-color keys; the Customizer section exposes colors only.

> **Sanitize note:** `pls_vsm_settings` has `register_setting` with a whole-array `sanitize_callback`. Customizer per-setting writes bypass that callback, so each color control must carry its own `sanitize_hex_color`. Renderer/Assets re-sanitize on read via `Settings::get()` (defense in depth — already does `sanitize_hex_color` per color), so a bad value never reaches output.

## 7) Migration (idempotent)

`PLS_VSM_Settings::maybe_migrate_legacy_options()` (already implemented) runs on `admin_init`, gated by `current_user_can('manage_options')` and the `pls_vsm_migrated_v2` flag:

1. Read legacy single options: `pls_vsm_sidebar_bg_color`, `pls_vsm_text_icon_color`, `pls_vsm_active_hover_bg_color`, `pls_vsm_active_hover_text_icon_color`, `pls_vsm_toggle_bg_color`, `pls_vsm_enable_mobile_fab`.
2. Map valid (`sanitize_hex_color`) values into `pls_vsm_settings`.
3. On success, set `pls_vsm_migrated_v2 = 1`. On failure, leave flag unset (retry next eligible load).

No changes required beyond text-domain literal cleanup. Migration is harmless if no legacy options exist (no-op).

## 8) Render Model & Duplicate-Output Guard

All four entrypoints call `PLS_VSM_Renderer::render( $context )` where `$context ∈ {auto, manual}`. Renderer holds static `$render_state` (empty → 'auto' → or 'manual'); after first non-empty render it returns `''` for the rest of the request.

**Entrypoints:**
1. **Auto-inject** — `add_action('wp_footer', fn() => echo Renderer::render('auto'))` (single hook).
2. **Shortcode** `[pls_vertical_menu]` → `Renderer::render('manual')`.
3. **Block** (dynamic, `render_callback`) → `Renderer::render('manual')`.
4. **Widget** `widget()` → `Renderer::render('manual')`.

**Precedence (deterministic):**
- `render_mode = manual` → `render('auto')` returns `''` immediately; only manual entrypoints output.
- `render_mode = hybrid` + `global_inject_enabled = 1` → auto-inject eligible (fires at `wp_footer`).
- Manual entrypoints execute during content assembly (before `wp_footer`), so they claim `$render_state` first; the footer auto-inject then no-ops.
- If no manual entrypoint is present, footer auto-inject renders once.

**Display gating** (`PLS_VSM_Display_Rules::should_render()`, already implemented):
1. Hard-exclude admin/ajax/feed/embed/REST.
2. Auth state (all/logged_in/guest).
3. Exclude page IDs; exclude roles.
4. If any include list is non-empty: render only when an include rule matches (page IDs / post types / Woo pages); else default render.

## 9) Class Responsibilities

### `PLS_VSM_Plugin` (orchestrator)
```
plugins_loaded → load_textdomain
init           → register_nav_menus
Settings::init()        # admin page, register_setting, migration
Customizer::init()      # color controls → pls_vsm_settings[colors]
Icons::init()           # menu item fields, save, admin media enqueue
Assets::init()          # frontend enqueue, admin enqueue
Integrations::init()    # auto-inject, shortcode, block, widget
add_filter('walker_nav_menu_start_el', [Renderer, 'filter_menu_item_output'], 10, 4)
add_filter('walker_nav_menu_start_el', [Submenu, 'filter_submenu_toggle'], 11, 4)   # caret injection
```

### `PLS_VSM_Assets` (NEW)
- `wp_enqueue_scripts`: enqueue `style.css` + `script.js` when `Display_Rules::should_render()` is true OR the current post content contains the shortcode/block (so manual renders are styled). When in doubt, enqueue.
- Build inline `:root{--pls-vsm-*}` CSS from `Settings::get()['colors']` using `hex_to_rgba()` (moved here from legacy file). All values `sanitize_hex_color`'d then `esc_html`'d.
- Add preset class to root (`pls-vsm-preset-{preset}`) and the preset's CSS variable bundle; user color overrides apply after preset.
- `wp_localize_script('pls-vsm-script', 'PLSVerticalMenuData', { timezoneOffsetMinutes, timezoneId })`.
- `admin_enqueue_scripts`: load admin assets only on plugin settings page / nav-menus page.

### `PLS_VSM_Integrations` (NEW)
- `wp_footer` auto-inject (echo `Renderer::render('auto')`).
- `add_shortcode('pls_vertical_menu', fn() => Renderer::render('manual'))`.
- `register_block_type(PLS_VSM_PLUGIN_DIR . 'blocks/vertical-sidebar')` with PHP `render_callback` → `Renderer::render('manual')`.
- `widgets_init` → `register_widget('PLS_VSM_Widget')`.

### `PLS_VSM_Renderer` (exists; consolidate)
- `render($context)` produces the full markup (already present). Reads `Settings::get()`.
- `get_menu_markup()` via `wp_nav_menu(theme_location)`.
- Logo helpers (`get_expanded_logo_markup`, `get_collapsed_logo_markup`) — already present, retained.
- `filter_menu_item_output()` injects escaped icon + label into the `<a>` (already present).
- Root element carries `data-submenu-behavior` and `data-default-collapsed` (already present).

### `PLS_VSM_Submenu` (NEW)
- For menu items with children, inject a caret `<button class="pls-vsm-submenu-toggle" aria-expanded="false" aria-controls="pls-vsm-sub-{id}">` and ensure submenu `<ul>` carries the matching id.
- Server emits ARIA scaffolding; client JS handles open/close (single vs multiple).

### `PLS_VSM_Widget` (NEW)
- `extends WP_Widget`. `widget()` echoes `Renderer::render('manual')`. Minimal `form()`/`update()` (optional title).

### `PLS_VSM_Settings` / `PLS_VSM_Display_Rules` / `PLS_VSM_Icons` (exist)
- Keep as-is functionally. Add `theme_compat_mode` to Settings. Replace constant-as-text-domain in `__()/_e()` calls with the string literal `'pls-vertical-sidebar-menu'` (i18n tooling requires literals). Remove the legacy single-file class entirely (its logic now lives in `inc/`).

## 10) Frontend (`assets/script.js`, `assets/style.css`)

**script.js additions:**
- **Persistent state (Feature 3):** key `pls_vsm_sidebar_collapsed` in `localStorage`. Init order: localStorage value → else `data-default-collapsed`. Write on every toggle. Wrap `localStorage` access in try/catch (private mode / disabled storage).
- **Submenu accordion (Feature 4):** caret click + Enter/Space toggles `aria-expanded` and an `is-open` class. `single` mode closes siblings; `multiple` allows concurrent. Read mode from `root.dataset.submenuBehavior`. Esc closes the contextually-open submenu (then falls through to mobile-panel close).
- Retain: mobile focus trap, clock interval.

**style.css additions:**
- Four preset bundles: `.pls-vsm-preset-minimal|glass|bold|dark` setting the `--pls-vsm-*` variables.
- Submenu caret button styling + open/closed submenu transitions.

## 11) Block (`blocks/vertical-sidebar/`)
- `block.json`: `apiVersion 3`, name `pls/vertical-sidebar`, category `widgets`, `render` via PHP callback (server-side dynamic, no save markup). Editor shows a placeholder.
- `index.js`: `registerBlockType` with an `edit` returning a static placeholder (`<ServerSideRender>` optional; placeholder acceptable to avoid extra deps).
- No build step required: ship plain ES that WP can enqueue directly (`wp.blocks`, `wp.element`, `wp.blockEditor` globals), registered via `block.json` `editorScript`.

## 12) Security

- Escape all output: `esc_attr` / `esc_html` / `esc_url`; `wp_nav_menu()` self-escapes.
- `filter_menu_item_output`: regex preserves WP-generated (already-escaped) `<a>` attributes; injects only escaped icon + label.
- Settings sanitization: enum allowlists, `absint`, `sanitize_key`, `sanitize_hex_color` (already implemented).
- Icon save: nonce + `current_user_can('edit_theme_options')` (already implemented). Icons stored as attachment IDs; SVG/image rendered via `<img src>` after `image/*` MIME check. No inline SVG.
- Customizer: per-control `sanitize_hex_color`; Renderer re-sanitizes on read.
- Admin settings: WordPress Settings API + `manage_options` capability.
- Block/shortcode/widget: output-only, no untrusted input.

## 13) Testing Plan (manual — no test harness present)

1. `php -l` passes on bootstrap + every `inc/` file.
2. Plugin activates with no fatal error / no "class not found".
3. Settings page renders, saves, and round-trips all keys (including `theme_compat_mode`).
4. Customizer color change persists to `pls_vsm_settings[colors]` and is reflected by the Settings page (shared storage).
5. Migration: with legacy options present → mapped once, flag set; rerun → no change. With none → no-op.
6. Display rules matrix: auth states, include/exclude page IDs, post types, roles, Woo pages.
7. Render precedence matrix: hybrid vs manual × {auto only, shortcode, block, widget, combinations} → exactly one sidebar per request.
8. Icon resolution priority: new meta → legacy `icon-*` class → default fallback; SVG/image via `<img>`.
9. Persistent collapse state across reloads; default fallback when storage empty/blocked.
10. Submenu accordion: single vs multiple, keyboard (Enter/Space/Esc), ARIA attributes correct.
11. Style presets: each bundle applies; manual color override wins after preset.
12. Mobile off-canvas: focus moves in on open, traps, returns on close; Esc closes.

## 14) Changelog

Create `CHANGELOG.md` with a `2.0.0` entry:
- **Added:** Features 1–6 (display rules, admin settings page, icon UX, persistent state, submenu accordion, style presets, block/shortcode/widget).
- **Changed:** Modular architecture under `inc/`; single bootstrap loader; single source of truth `pls_vsm_settings`; Customizer now color-only and writes into the shared option.
- **Fixed:** Wiring that previously left `inc/` code unloaded; duplicate-render guard; removed stray `inc/_tool_test.txt`; i18n text-domain literals.
- **Migration:** One-time legacy Customizer/options → `pls_vsm_settings`.

## 15) Acceptance Criteria

- Plugin loads `inc/` classes without fatal errors; the legacy single-file class is gone.
- All 6 features are implemented and configurable from the admin Settings page.
- Customizer and Settings page never diverge on colors (shared option storage).
- Exactly one sidebar renders per request across all entrypoint combinations.
- SVG/image icons render via `<img>`; no inline SVG; no XSS via icons or settings.
- Accessibility/keyboard behavior (mobile focus trap, submenu ARIA) functional.
- `CHANGELOG.md` exists and reflects this release.
- `php -l` clean across all PHP files.
```
