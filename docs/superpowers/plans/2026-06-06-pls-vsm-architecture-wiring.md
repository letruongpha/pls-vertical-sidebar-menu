# PLS Vertical Sidebar Menu — Architecture Wiring Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Wire the unloaded `inc/` classes into a working modular plugin via a thin bootstrap loader, create the missing classes, and complete features 1–6 with a single source of truth (`pls_vsm_settings`).

**Architecture:** `pls-vertical-menu.php` becomes a thin loader (constants + requires + boot). All runtime logic lives in `inc/` classes orchestrated by `PLS_VSM_Plugin`. Every render entrypoint (auto-inject, shortcode, block, widget) calls one `PLS_VSM_Renderer::render()` guarded against duplicate output. Customizer color controls write directly into `pls_vsm_settings[colors]` so they can never diverge from the Settings page.

**Tech Stack:** PHP 7.4+ (procedural WordPress plugin API, static classes), vanilla JS (no build step), CSS custom properties, WordPress Settings API + Customizer API + Block API (`block.json`).

**Environment notes:**
- **No git repository** — "Commit" steps are replaced by **Checkpoint** steps (lint + manual confirmation). Do not run `git`.
- **No PHP test harness** (no PHPUnit/composer). Verification = `php -l` per file + manual functional checks per the spec's Testing Plan. `php` is available on PATH (confirmed).
- **Windows / PowerShell** is the shell. Bash tool is also available. Lint commands below use a form that works in both.
- Reference spec: `docs/superpowers/specs/2026-06-06-pls-vsm-architecture-wiring-design.md`.

---

## File Structure

**Bootstrap**
- `pls-vertical-menu.php` — REWRITE to thin loader (constants, requires, `PLS_VSM_Plugin::init()`). Legacy `PLS_Vertical_Sidebar_Menu` class deleted.

**inc/ (existing — modify)**
- `inc/class-plugin.php` — orchestrator. Fix the two missing-class calls and add Customizer/Submenu wiring.
- `inc/class-settings.php` — add `theme_compat_mode`; replace constant text-domains with literals.
- `inc/class-display-rules.php` — no change (verify only).
- `inc/class-renderer.php` — add `hex_to_rgba` consumers stay in Assets; replace constant text-domains with literals; ensure submenu data attrs present (already there).
- `inc/class-icons.php` — replace constant text-domains with literals (verify).

**inc/ (new — create)**
- `inc/class-customizer.php` — `PLS_VSM_Customizer`: 5 color controls → `pls_vsm_settings[colors][...]`.
- `inc/class-assets.php` — `PLS_VSM_Assets`: conditional enqueue, inline color vars + preset bundle, clock localize, admin enqueue. Owns `hex_to_rgba()`.
- `inc/class-integrations.php` — `PLS_VSM_Integrations`: `wp_footer` auto-inject, shortcode, block register, widget register.
- `inc/class-submenu.php` — `PLS_VSM_Submenu`: caret + ARIA injection for items with children.
- `inc/class-widget.php` — `PLS_VSM_Widget extends WP_Widget`.

**blocks/ (new)**
- `blocks/vertical-sidebar/block.json` — dynamic block definition.
- `blocks/vertical-sidebar/index.js` — editor registration (no build step).

**assets/ (modify)**
- `assets/script.js` — persistent collapse state + submenu accordion.
- `assets/style.css` — 4 preset bundles + submenu caret styles.

**root (new)**
- `CHANGELOG.md` — 2.0.0 entry.

**delete**
- `inc/_tool_test.txt`.

---

## Task 1: Remove stray artifact & confirm baseline

**Files:**
- Delete: `inc/_tool_test.txt`

- [ ] **Step 1: Confirm current lint baseline is clean**

Run (Bash tool):
```bash
cd "d:/KIMSONGROUP/plugins/PLS Vertical Sidebar Menu" && for f in pls-vertical-menu.php inc/*.php; do php -l "$f"; done
```
Expected: `No syntax errors detected` for all 6 files.

- [ ] **Step 2: Delete the stray test artifact**

Run (Bash tool):
```bash
rm "d:/KIMSONGROUP/plugins/PLS Vertical Sidebar Menu/inc/_tool_test.txt"
```
Expected: no output, file removed.

- [ ] **Step 3: Checkpoint**

Confirm `inc/_tool_test.txt` no longer exists. No git. Report: "Task 1 done — baseline clean, artifact removed."

---

## Task 2: Bootstrap loader (constants + requires)

This task makes the `inc/` classes loadable. After it, the site will fatal-error until Task 3 fixes the orchestrator's missing-class calls — so Tasks 2 and 3 must land together before any activation test. Do NOT attempt to load WordPress between Task 2 and Task 3; only `php -l` is meaningful here.

**Files:**
- Rewrite: `pls-vertical-menu.php`

- [ ] **Step 1: Rewrite the bootstrap file**

Replace the **entire** contents of `pls-vertical-menu.php` with:

```php
<?php
/**
 * Plugin Name:       PLS Vertical Sidebar Menu
 * Description:       Fixed vertical sidebar menu for Flatsome/WordPress with desktop collapse/expand and mobile off-canvas FAB UX.
 * Version:           2.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            PLS
 * Text Domain:       pls-vertical-sidebar-menu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PLS_VSM_VERSION', '2.0.0' );
define( 'PLS_VSM_TEXT_DOMAIN', 'pls-vertical-sidebar-menu' );
define( 'PLS_VSM_MENU_LOCATION', 'pls_vertical_menu' );
define( 'PLS_VSM_PLUGIN_FILE', __FILE__ );
define( 'PLS_VSM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PLS_VSM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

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

- [ ] **Step 2: Lint the bootstrap**

Run (Bash tool):
```bash
cd "d:/KIMSONGROUP/plugins/PLS Vertical Sidebar Menu" && php -l pls-vertical-menu.php
```
Expected: `No syntax errors detected in pls-vertical-menu.php`.

- [ ] **Step 3: Checkpoint**

Note: the file now requires `class-submenu.php`, `class-customizer.php`, `class-assets.php`, `class-widget.php`, `class-integrations.php` which do not exist yet — that is expected; they are created in Tasks 4–8 and the orchestrator is fixed in Task 3. Do not load WordPress yet. Report: "Task 2 done — bootstrap rewritten, lints clean."

---

## Task 3: Fix orchestrator (`PLS_VSM_Plugin`)

**Files:**
- Rewrite: `inc/class-plugin.php`

- [ ] **Step 1: Rewrite the orchestrator**

Replace the **entire** contents of `inc/class-plugin.php` with:

```php
<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PLS_VSM_Plugin {
	public static function init(): void {
		add_action( 'plugins_loaded', array( __CLASS__, 'load_textdomain' ) );
		add_action( 'init', array( __CLASS__, 'register_menu_location' ) );

		PLS_VSM_Settings::init();
		PLS_VSM_Customizer::init();
		PLS_VSM_Icons::init();
		PLS_VSM_Assets::init();
		PLS_VSM_Integrations::init();

		add_filter( 'walker_nav_menu_start_el', array( 'PLS_VSM_Renderer', 'filter_menu_item_output' ), 10, 4 );
		add_filter( 'walker_nav_menu_start_el', array( 'PLS_VSM_Submenu', 'filter_submenu_toggle' ), 11, 4 );
	}

	public static function load_textdomain(): void {
		load_plugin_textdomain( 'pls-vertical-sidebar-menu', false, dirname( plugin_basename( PLS_VSM_PLUGIN_FILE ) ) . '/languages' );
	}

	public static function register_menu_location(): void {
		register_nav_menus(
			array(
				PLS_VSM_MENU_LOCATION => __( 'PLS Vertical Menu', 'pls-vertical-sidebar-menu' ),
			)
		);
	}
}
```

Note: `PLS_VSM_Icons` already registers the `walker_nav_menu_start_el` filter? No — it does not; the legacy renderer filter is registered here. `PLS_VSM_Icons::init()` only handles admin fields/save. The icon **runtime** is invoked by `PLS_VSM_Renderer::filter_menu_item_output` → `PLS_VSM_Icons::get_menu_item_icon_markup`. Verify in Task 9 that Renderer calls Icons (it already does at `inc/class-renderer.php:14`).

- [ ] **Step 2: Lint**

Run (Bash tool):
```bash
cd "d:/KIMSONGROUP/plugins/PLS Vertical Sidebar Menu" && php -l inc/class-plugin.php
```
Expected: `No syntax errors detected`.

- [ ] **Step 3: Checkpoint**

Report: "Task 3 done — orchestrator wired to all classes. Remaining missing classes: Customizer, Assets, Integrations, Submenu, Widget."

---

## Task 4: Customizer (color-only → shared option)

**Files:**
- Create: `inc/class-customizer.php`

- [ ] **Step 1: Create the Customizer class**

Create `inc/class-customizer.php` with:

```php
<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PLS_VSM_Customizer {
	private const SECTION_ID = 'pls_vsm_settings_section';

	public static function init(): void {
		add_action( 'customize_register', array( __CLASS__, 'register' ) );
	}

	public static function register( WP_Customize_Manager $wp_customize ): void {
		$wp_customize->add_section(
			self::SECTION_ID,
			array(
				'title'       => __( 'PLS Vertical Menu Colors', 'pls-vertical-sidebar-menu' ),
				'priority'    => 160,
				'description' => __( 'Colors for the PLS Vertical Sidebar Menu. Other options live under Settings > PLS Vertical Menu.', 'pls-vertical-sidebar-menu' ),
			)
		);

		$controls = array(
			'sidebar_bg_color'             => array( __( 'Sidebar Background Color', 'pls-vertical-sidebar-menu' ), '#1e5db8' ),
			'text_icon_color'              => array( __( 'Text / Icon Color', 'pls-vertical-sidebar-menu' ), '#ffffff' ),
			'active_hover_bg_color'        => array( __( 'Active / Hover Background Color', 'pls-vertical-sidebar-menu' ), '#37b24d' ),
			'active_hover_text_icon_color' => array( __( 'Active / Hover Text & Icon Color', 'pls-vertical-sidebar-menu' ), '#ffffff' ),
			'toggle_bg_color'              => array( __( 'Toggle Button Background Color', 'pls-vertical-sidebar-menu' ), '#37b24d' ),
		);

		foreach ( $controls as $key => $config ) {
			$setting_id = 'pls_vsm_settings[colors][' . $key . ']';

			$wp_customize->add_setting(
				$setting_id,
				array(
					'type'              => 'option',
					'default'           => $config[1],
					'sanitize_callback' => 'sanitize_hex_color',
					'transport'         => 'refresh',
				)
			);

			$wp_customize->add_control(
				new WP_Customize_Color_Control(
					$wp_customize,
					$setting_id,
					array(
						'label'   => $config[0],
						'section' => self::SECTION_ID,
					)
				)
			);
		}
	}
}
```

- [ ] **Step 2: Lint**

Run (Bash tool):
```bash
cd "d:/KIMSONGROUP/plugins/PLS Vertical Sidebar Menu" && php -l inc/class-customizer.php
```
Expected: `No syntax errors detected`.

- [ ] **Step 3: Checkpoint**

Report: "Task 4 done — Customizer writes colors into `pls_vsm_settings[colors][...]` (shared option)."

---

## Task 5: Assets (`PLS_VSM_Assets`) — enqueue, color vars, presets, clock

This class owns `hex_to_rgba()` (moved from the deleted legacy class) and the preset variable bundles.

**Files:**
- Create: `inc/class-assets.php`

- [ ] **Step 1: Create the Assets class**

Create `inc/class-assets.php` with:

```php
<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PLS_VSM_Assets {
	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_frontend' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin' ) );
	}

	public static function enqueue_frontend(): void {
		if ( ! self::should_enqueue() ) {
			return;
		}

		$assets_url = PLS_VSM_PLUGIN_URL . 'assets/';
		$settings   = PLS_VSM_Settings::get();

		wp_enqueue_style( 'pls-vsm-style', $assets_url . 'style.css', array(), PLS_VSM_VERSION );
		wp_add_inline_style( 'pls-vsm-style', self::build_inline_css( $settings ) );

		wp_enqueue_script( 'pls-vsm-script', $assets_url . 'script.js', array(), PLS_VSM_VERSION, true );

		$current_time   = current_datetime();
		$timezone       = wp_timezone();
		$offset_minutes = (int) round( $timezone->getOffset( $current_time ) / 60 );

		wp_localize_script(
			'pls-vsm-script',
			'PLSVerticalMenuData',
			array(
				'timezoneOffsetMinutes' => $offset_minutes,
				'timezoneId'            => wp_timezone_string(),
			)
		);
	}

	public static function enqueue_admin( string $hook ): void {
		// Settings page styling only; icon media is enqueued by PLS_VSM_Icons on nav-menus.php.
		if ( 'settings_page_pls-vsm-settings' !== $hook ) {
			return;
		}
		// Reserved for optional admin.css; no-op if file is absent.
	}

	private static function should_enqueue(): bool {
		if ( PLS_VSM_Display_Rules::should_render() ) {
			return true;
		}
		return self::current_content_has_entrypoint();
	}

	private static function current_content_has_entrypoint(): bool {
		if ( is_admin() ) {
			return false;
		}
		$post = get_post();
		if ( ! $post instanceof WP_Post ) {
			return false;
		}
		if ( has_shortcode( (string) $post->post_content, 'pls_vertical_menu' ) ) {
			return true;
		}
		if ( function_exists( 'has_block' ) && has_block( 'pls/vertical-sidebar', $post ) ) {
			return true;
		}
		return false;
	}

	private static function build_inline_css( array $settings ): string {
		$colors          = $settings['colors'];
		$border_color    = self::hex_to_rgba( $colors['text_icon_color'], 0.2 );
		$overlay_bg      = self::hex_to_rgba( '#000000', 0.42 );
		$shadow_color    = self::hex_to_rgba( '#000000', 0.24 );
		$pill_bg         = self::hex_to_rgba( $colors['text_icon_color'], 0.12 );
		$mobile_close_bg = self::hex_to_rgba( $colors['text_icon_color'], 0.15 );

		return sprintf(
			':root{--pls-vsm-sidebar-bg:%1$s;--pls-vsm-text-color:%2$s;--pls-vsm-active-bg:%3$s;--pls-vsm-active-text-color:%4$s;--pls-vsm-toggle-bg:%5$s;--pls-vsm-overlay-bg:%6$s;--pls-vsm-shadow-color:%7$s;--pls-vsm-border-color:%8$s;--pls-vsm-pill-bg:%9$s;--pls-vsm-mobile-close-bg:%10$s;--pls-vsm-focus-outline:%11$s;}',
			esc_html( $colors['sidebar_bg_color'] ),
			esc_html( $colors['text_icon_color'] ),
			esc_html( $colors['active_hover_bg_color'] ),
			esc_html( $colors['active_hover_text_icon_color'] ),
			esc_html( $colors['toggle_bg_color'] ),
			esc_html( $overlay_bg ),
			esc_html( $shadow_color ),
			esc_html( $border_color ),
			esc_html( $pill_bg ),
			esc_html( $mobile_close_bg ),
			esc_html( $colors['text_icon_color'] )
		);
	}

	public static function hex_to_rgba( string $hex_color, float $alpha ): string {
		$hex = ltrim( $hex_color, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) ) {
			$hex = '000000';
		}
		$red   = hexdec( substr( $hex, 0, 2 ) );
		$green = hexdec( substr( $hex, 2, 2 ) );
		$blue  = hexdec( substr( $hex, 4, 2 ) );
		$alpha = max( 0, min( 1, $alpha ) );

		return sprintf( 'rgba(%d, %d, %d, %.3f)', $red, $green, $blue, $alpha );
	}
}
```

- [ ] **Step 2: Lint**

Run (Bash tool):
```bash
cd "d:/KIMSONGROUP/plugins/PLS Vertical Sidebar Menu" && php -l inc/class-assets.php
```
Expected: `No syntax errors detected`.

- [ ] **Step 3: Checkpoint**

Report: "Task 5 done — Assets enqueues conditionally, builds inline color vars, localizes clock. Preset CLASS is added by Renderer (Task 9); preset CSS variable bundles live in style.css (Task 11)."

---

## Task 6: Widget (`PLS_VSM_Widget`)

**Files:**
- Create: `inc/class-widget.php`

- [ ] **Step 1: Create the widget class**

Create `inc/class-widget.php` with:

```php
<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PLS_VSM_Widget extends WP_Widget {
	public function __construct() {
		parent::__construct(
			'pls_vsm_widget',
			__( 'PLS Vertical Menu', 'pls-vertical-sidebar-menu' ),
			array( 'description' => __( 'Renders the PLS vertical sidebar menu.', 'pls-vertical-sidebar-menu' ) )
		);
	}

	public function widget( $args, $instance ): void {
		$markup = PLS_VSM_Renderer::render( 'manual' );
		if ( '' === $markup ) {
			return;
		}
		echo $markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes internally.
	}

	public function form( $instance ): void {
		echo '<p>' . esc_html__( 'Outputs the PLS vertical sidebar menu. No options.', 'pls-vertical-sidebar-menu' ) . '</p>';
	}

	public function update( $new_instance, $old_instance ): array {
		return array();
	}
}
```

- [ ] **Step 2: Lint**

Run (Bash tool):
```bash
cd "d:/KIMSONGROUP/plugins/PLS Vertical Sidebar Menu" && php -l inc/class-widget.php
```
Expected: `No syntax errors detected`.

- [ ] **Step 3: Checkpoint**

Report: "Task 6 done — widget calls Renderer::render('manual')."

---

## Task 7: Submenu (`PLS_VSM_Submenu`)

Injects a caret toggle + ARIA wiring into menu items that have children. Runs on `walker_nav_menu_start_el` at priority 11 (after the icon/label filter at priority 10), only for our menu location.

**Files:**
- Create: `inc/class-submenu.php`

- [ ] **Step 1: Create the submenu class**

Create `inc/class-submenu.php` with:

```php
<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PLS_VSM_Submenu {
	public static function filter_submenu_toggle( string $item_output, WP_Post $item, int $depth, stdClass $args ): string {
		if ( ! isset( $args->theme_location ) || PLS_VSM_MENU_LOCATION !== $args->theme_location ) {
			return $item_output;
		}

		$classes = (array) ( $item->classes ?? array() );
		if ( ! in_array( 'menu-item-has-children', $classes, true ) ) {
			return $item_output;
		}

		$sub_id = 'pls-vsm-sub-' . absint( $item->ID );
		$label  = esc_attr__( 'Toggle submenu', 'pls-vertical-sidebar-menu' );
		$toggle = '<button type="button" class="pls-vsm-submenu-toggle" aria-expanded="false" aria-controls="' . esc_attr( $sub_id ) . '" aria-label="' . $label . '" data-pls-vsm-subid="' . esc_attr( $sub_id ) . '"><i class="icon-angle-down" aria-hidden="true"></i></button>';

		// Append the caret button immediately after the closing </a> of the anchor.
		$updated = preg_replace( '/(<\/a>)/i', '$1' . $toggle, $item_output, 1 );

		return $updated ? $updated : $item_output;
	}
}
```

Note: The submenu `<ul>` id (`aria-controls` target) is set client-side in `script.js` (Task 10) by reading `data-pls-vsm-subid` from the toggle and assigning it to the sibling `.sub-menu` — WordPress's default walker does not let us set the `<ul>` id from this filter without a custom walker, which is out of scope. The ARIA relationship is completed in JS.

- [ ] **Step 2: Lint**

Run (Bash tool):
```bash
cd "d:/KIMSONGROUP/plugins/PLS Vertical Sidebar Menu" && php -l inc/class-submenu.php
```
Expected: `No syntax errors detected`.

- [ ] **Step 3: Checkpoint**

Report: "Task 7 done — caret button injected for parent items; JS completes aria-controls wiring."

---

## Task 8: Integrations (`PLS_VSM_Integrations`)

**Files:**
- Create: `inc/class-integrations.php`

- [ ] **Step 1: Create the integrations class**

Create `inc/class-integrations.php` with:

```php
<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PLS_VSM_Integrations {
	public static function init(): void {
		add_action( 'wp_footer', array( __CLASS__, 'auto_inject' ), 5 );
		add_shortcode( 'pls_vertical_menu', array( __CLASS__, 'shortcode' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_action( 'widgets_init', array( __CLASS__, 'register_widget' ) );
	}

	public static function auto_inject(): void {
		$markup = PLS_VSM_Renderer::render( 'auto' );
		if ( '' === $markup ) {
			return;
		}
		echo $markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes internally.
	}

	public static function shortcode( $atts = array(), $content = '' ): string {
		return PLS_VSM_Renderer::render( 'manual' );
	}

	public static function register_block(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		register_block_type(
			PLS_VSM_PLUGIN_DIR . 'blocks/vertical-sidebar',
			array( 'render_callback' => array( __CLASS__, 'render_block' ) )
		);
	}

	public static function render_block( $attributes = array(), $content = '' ): string {
		return PLS_VSM_Renderer::render( 'manual' );
	}

	public static function register_widget(): void {
		register_widget( 'PLS_VSM_Widget' );
	}
}
```

- [ ] **Step 2: Lint**

Run (Bash tool):
```bash
cd "d:/KIMSONGROUP/plugins/PLS Vertical Sidebar Menu" && php -l inc/class-integrations.php
```
Expected: `No syntax errors detected`.

- [ ] **Step 3: Checkpoint**

Report: "Task 8 done — auto-inject (wp_footer priority 5), shortcode, block, widget all routed through Renderer. All required classes now exist."

---

## Task 9: Renderer updates (preset class, text-domain, render_mode wiring)

The renderer already exists and is mostly correct. This task: (a) add the preset class to the root element, (b) confirm the `render_mode`/`global_inject_enabled` precedence logic, (c) leave the existing logo/menu/clock logic intact.

**Files:**
- Modify: `inc/class-renderer.php`

- [ ] **Step 1: Read the current renderer to confirm anchor lines**

Read `inc/class-renderer.php`. Confirm line 63 contains the `<div id="pls-vsm-root" ...>` opening with `data-submenu-behavior` and `data-default-collapsed` attributes, and that `render()` already implements the `$is_auto` precedence guard (lines 37-47) and the static `$render_state` guard (lines 43-47).

- [ ] **Step 2: Add the preset class to the root element**

In `inc/class-renderer.php`, find the root `<div>` opening tag (around line 63):

```php
			<div id="pls-vsm-root" class="pls-vsm-root" data-submenu-behavior="<?php echo esc_attr( $settings['submenu_behavior'] ); ?>" data-default-collapsed="<?php echo esc_attr( (string) (int) $settings['default_collapsed'] ); ?>">
```

Replace it with (adds the preset class):

```php
			<div id="pls-vsm-root" class="pls-vsm-root pls-vsm-preset-<?php echo esc_attr( $settings['style_preset'] ); ?>" data-submenu-behavior="<?php echo esc_attr( $settings['submenu_behavior'] ); ?>" data-default-collapsed="<?php echo esc_attr( (string) (int) $settings['default_collapsed'] ); ?>">
```

- [ ] **Step 3: Lint**

Run (Bash tool):
```bash
cd "d:/KIMSONGROUP/plugins/PLS Vertical Sidebar Menu" && php -l inc/class-renderer.php
```
Expected: `No syntax errors detected`.

- [ ] **Step 4: Checkpoint**

Report: "Task 9 done — preset class on root; precedence + duplicate guard confirmed present."

---

## Task 10: Settings — add `theme_compat_mode`

**Files:**
- Modify: `inc/class-settings.php`

- [ ] **Step 1: Add the default**

In `inc/class-settings.php`, in `defaults()`, after the `'auth_state' => 'all',` line, add:

```php
			'theme_compat_mode'      => 'auto',
```

- [ ] **Step 2: Add sanitization**

In `sanitize_settings()`, after the `$sanitized['auth_state'] = ...` line, add:

```php
		$sanitized['theme_compat_mode'] = in_array( (string) ( $settings['theme_compat_mode'] ?? '' ), array( 'auto', 'generic', 'flatsome' ), true ) ? (string) $settings['theme_compat_mode'] : $defaults['theme_compat_mode'];
```

- [ ] **Step 3: Add the form control**

In `render_settings_page()`, after the closing `</tr>` of the "Auth visibility" row (the row whose `<th>` is `'Auth visibility'`), add this new row:

```php
						<tr>
							<th scope="row"><?php esc_html_e( 'Theme compatibility', 'pls-vertical-sidebar-menu' ); ?></th>
							<td>
								<select name="pls_vsm_settings[theme_compat_mode]">
									<option value="auto" <?php selected( $settings['theme_compat_mode'], 'auto' ); ?>><?php esc_html_e( 'Auto', 'pls-vertical-sidebar-menu' ); ?></option>
									<option value="generic" <?php selected( $settings['theme_compat_mode'], 'generic' ); ?>><?php esc_html_e( 'Generic', 'pls-vertical-sidebar-menu' ); ?></option>
									<option value="flatsome" <?php selected( $settings['theme_compat_mode'], 'flatsome' ); ?>>Flatsome</option>
								</select>
							</td>
						</tr>
```

- [ ] **Step 4: Lint**

Run (Bash tool):
```bash
cd "d:/KIMSONGROUP/plugins/PLS Vertical Sidebar Menu" && php -l inc/class-settings.php
```
Expected: `No syntax errors detected`.

- [ ] **Step 5: Checkpoint**

Report: "Task 10 done — theme_compat_mode added to defaults, sanitize, and form."

---

## Task 11: Text-domain literals across inc/

i18n tooling requires the text domain to be a **string literal** in `__()/_e()/esc_html__()` etc. The existing `inc/` files pass the `PLS_VSM_TEXT_DOMAIN` constant. Replace every such usage with the literal `'pls-vertical-sidebar-menu'`.

**Files:**
- Modify: `inc/class-settings.php`, `inc/class-icons.php`, `inc/class-renderer.php`

- [ ] **Step 1: Find all constant text-domain usages**

Run (Grep tool): pattern `PLS_VSM_TEXT_DOMAIN`, path `inc/`, output_mode `content`. Note every line in `class-settings.php`, `class-icons.php`, `class-renderer.php` that uses it inside a translation function (`__`, `_e`, `esc_html__`, `esc_html_e`, `esc_attr__`).

- [ ] **Step 2: Replace in each file**

For each occurrence inside a translation function, replace `PLS_VSM_TEXT_DOMAIN` with `'pls-vertical-sidebar-menu'`. Use Edit with `replace_all: true` per file where the surrounding pattern is uniform (e.g. `, PLS_VSM_TEXT_DOMAIN )` → `, 'pls-vertical-sidebar-menu' )`).

Example edit (apply to each file):
- old: `, PLS_VSM_TEXT_DOMAIN )`
- new: `, 'pls-vertical-sidebar-menu' )`

- [ ] **Step 3: Verify none remain in translation calls**

Run (Grep tool): pattern `PLS_VSM_TEXT_DOMAIN`, path `inc/`, output_mode `content`.
Expected: zero matches (the constant is no longer needed anywhere in `inc/`; the only definition is in the bootstrap, which is fine to keep for back-compat but is now unused — leaving it defined is harmless).

- [ ] **Step 4: Lint all three files**

Run (Bash tool):
```bash
cd "d:/KIMSONGROUP/plugins/PLS Vertical Sidebar Menu" && for f in inc/class-settings.php inc/class-icons.php inc/class-renderer.php; do php -l "$f"; done
```
Expected: `No syntax errors detected` for all.

- [ ] **Step 5: Checkpoint**

Report: "Task 11 done — text domains are literals; i18n-scannable."

---

## Task 12: Block definition (`blocks/vertical-sidebar/`)

**Files:**
- Create: `blocks/vertical-sidebar/block.json`
- Create: `blocks/vertical-sidebar/index.js`

- [ ] **Step 1: Create `block.json`**

Create `blocks/vertical-sidebar/block.json` with:

```json
{
	"$schema": "https://schemas.wp.org/trunk/block.json",
	"apiVersion": 3,
	"name": "pls/vertical-sidebar",
	"title": "PLS Vertical Sidebar Menu",
	"category": "widgets",
	"icon": "menu-alt",
	"description": "Renders the PLS vertical sidebar menu (server-side).",
	"supports": { "html": false, "multiple": false },
	"editorScript": "file:./index.js"
}
```

- [ ] **Step 2: Create `index.js`**

Create `blocks/vertical-sidebar/index.js` with:

```js
( function ( blocks, element, blockEditor ) {
	var el = element.createElement;
	var useBlockProps = blockEditor.useBlockProps;

	blocks.registerBlockType( 'pls/vertical-sidebar', {
		edit: function () {
			return el(
				'div',
				useBlockProps( { className: 'pls-vsm-block-placeholder' } ),
				el(
					'p',
					{ style: { padding: '12px', border: '1px dashed #999', borderRadius: '6px', margin: 0 } },
					'PLS Vertical Sidebar Menu — renders on the front end.'
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor );
```

- [ ] **Step 3: Verify JSON is valid**

Run (Bash tool):
```bash
cd "d:/KIMSONGROUP/plugins/PLS Vertical Sidebar Menu" && node -e "JSON.parse(require('fs').readFileSync('blocks/vertical-sidebar/block.json','utf8')); console.log('block.json OK')"
```
Expected: `block.json OK`.

- [ ] **Step 4: Checkpoint**

Report: "Task 12 done — dynamic block defined; PHP render_callback (Task 8) returns the markup; editor shows a placeholder."

---

## Task 13: Frontend JS — persistent state + submenu accordion

**Files:**
- Modify: `assets/script.js`

- [ ] **Step 1: Add persistent-state init and submenu accordion**

In `assets/script.js`, the IIFE currently calls `setSidebarExpanded(false)` near the end (line ~160). Make two changes.

**Change A — persistent collapse state.** Add this helper block immediately after the `var lastFocusedElement = null;` line (line 18):

```js
	var STORAGE_KEY = 'pls_vsm_sidebar_collapsed';

	function readStoredCollapsed() {
		try {
			return window.localStorage.getItem(STORAGE_KEY);
		} catch (e) {
			return null;
		}
	}

	function writeStoredCollapsed(collapsed) {
		try {
			window.localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0');
		} catch (e) {
			/* storage unavailable — ignore */
		}
	}

	function resolveInitialExpanded() {
		var stored = readStoredCollapsed();
		if (stored === '1') { return false; }
		if (stored === '0') { return true; }
		var defaultCollapsed = root.getAttribute('data-default-collapsed') === '1';
		return !defaultCollapsed;
	}
```

Then, inside `setSidebarExpanded`, after the `if (toggleIcon) {...}` block (line ~35, just before the closing `}` of the function), add persistence:

```js
		writeStoredCollapsed(!expanded);
```

Then replace the final `setSidebarExpanded(false);` (line ~160) with:

```js
	setSidebarExpanded(resolveInitialExpanded());
```

**Change B — submenu accordion.** Add this block immediately before the final `setSidebarExpanded(...)` / `setMobileOpen(false)` calls (i.e., before line ~160):

```js
	var submenuBehavior = root.getAttribute('data-submenu-behavior') === 'multiple' ? 'multiple' : 'single';
	var submenuToggles = root.querySelectorAll('.pls-vsm-submenu-toggle');

	function wireSubmenu(toggle) {
		var subId = toggle.getAttribute('data-pls-vsm-subid');
		var li = toggle.closest('li');
		var sub = li ? li.querySelector('.sub-menu') : null;
		if (sub && subId && !sub.id) {
			sub.id = subId;
		}

		function setOpen(open) {
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (li) {
				li.classList.toggle('pls-vsm-submenu-open', open);
			}
		}

		function toggleOpen() {
			var willOpen = toggle.getAttribute('aria-expanded') !== 'true';
			if (willOpen && submenuBehavior === 'single') {
				submenuToggles.forEach(function (other) {
					if (other !== toggle) {
						other.setAttribute('aria-expanded', 'false');
						var otherLi = other.closest('li');
						if (otherLi) { otherLi.classList.remove('pls-vsm-submenu-open'); }
					}
				});
			}
			setOpen(willOpen);
		}

		toggle.addEventListener('click', function (event) {
			event.preventDefault();
			toggleOpen();
		});

		toggle.addEventListener('keydown', function (event) {
			if (event.key === 'Enter' || event.key === ' ') {
				event.preventDefault();
				toggleOpen();
			}
		});
	}

	submenuToggles.forEach(wireSubmenu);
```

Also extend the existing `Escape` handler: in the `document.addEventListener('keydown', ...)` block, the first branch handles `Escape` by closing mobile. Replace that branch:

```js
		if (event.key === 'Escape') {
			setMobileOpen(false);
			return;
		}
```

with one that also closes any open submenu first:

```js
		if (event.key === 'Escape') {
			var openToggle = root.querySelector('.pls-vsm-submenu-toggle[aria-expanded="true"]');
			if (openToggle) {
				openToggle.setAttribute('aria-expanded', 'false');
				var openLi = openToggle.closest('li');
				if (openLi) { openLi.classList.remove('pls-vsm-submenu-open'); }
				return;
			}
			setMobileOpen(false);
			return;
		}
```

- [ ] **Step 2: Syntax-check the JS**

Run (Bash tool):
```bash
cd "d:/KIMSONGROUP/plugins/PLS Vertical Sidebar Menu" && node --check assets/script.js && echo "script.js OK"
```
Expected: `script.js OK`.

- [ ] **Step 3: Checkpoint**

Report: "Task 13 done — persistent collapse state + submenu accordion (single/multiple, keyboard, Esc) wired."

---

## Task 14: Frontend CSS — preset bundles + submenu caret

**Files:**
- Modify: `assets/style.css`

- [ ] **Step 1: Append preset bundles and submenu styles**

Append to the end of `assets/style.css`:

```css
/* ---- Style presets (variable bundles; user colors override via inline :root) ---- */
.pls-vsm-preset-glass .pls-vsm-sidebar,
.pls-vsm-preset-glass .pls-vsm-mobile-panel {
	backdrop-filter: blur(10px);
	background: color-mix(in srgb, var(--pls-vsm-sidebar-bg) 78%, transparent);
}
.pls-vsm-preset-bold .pls-vsm-sidebar,
.pls-vsm-preset-bold .pls-vsm-mobile-panel {
	box-shadow: 0 0 0 2px var(--pls-vsm-active-bg) inset;
}
.pls-vsm-preset-dark {
	--pls-vsm-overlay-bg: rgba(0, 0, 0, 0.7);
	--pls-vsm-shadow-color: rgba(0, 0, 0, 0.5);
}
.pls-vsm-preset-dark .pls-vsm-sidebar,
.pls-vsm-preset-dark .pls-vsm-mobile-panel {
	filter: saturate(0.9);
}

/* ---- Submenu caret toggle ---- */
.pls-vsm-submenu-toggle {
	background: transparent;
	border: 0;
	color: inherit;
	cursor: pointer;
	padding: 6px;
	margin-left: auto;
	display: inline-flex;
	align-items: center;
	transition: transform 0.2s ease;
}
.pls-vsm-submenu-open > a .pls-vsm-item-label,
.pls-vsm-submenu-open > .pls-vsm-submenu-toggle {
	font-weight: 600;
}
.pls-vsm-submenu-open > .pls-vsm-submenu-toggle {
	transform: rotate(180deg);
}
.menu-item-has-children > .sub-menu {
	display: none;
}
.pls-vsm-submenu-open > .sub-menu {
	display: block;
}
```

- [ ] **Step 2: Sanity-check the file is non-empty and CSS braces balance**

Run (Bash tool):
```bash
cd "d:/KIMSONGROUP/plugins/PLS Vertical Sidebar Menu" && node -e "var c=require('fs').readFileSync('assets/style.css','utf8');var o=(c.match(/{/g)||[]).length,x=(c.match(/}/g)||[]).length;if(o!==x){throw new Error('brace mismatch '+o+'/'+x)}console.log('css braces balanced '+o)"
```
Expected: `css braces balanced <n>`.

- [ ] **Step 3: Checkpoint**

Report: "Task 14 done — preset bundles + submenu caret styles added. Note: `color-mix` requires modern browsers; falls back to the solid `--pls-vsm-sidebar-bg` where unsupported."

---

## Task 15: CHANGELOG

**Files:**
- Create: `CHANGELOG.md`

- [ ] **Step 1: Create the changelog**

Create `CHANGELOG.md` with:

```markdown
# Changelog

## 2.0.0 — 2026-06-06

### Added
- Smart display rules (include/exclude by post type, page ID, WooCommerce page, role; auth state).
- Admin Settings page (Settings > PLS Vertical Menu) as the configuration surface.
- Menu-item icon UX (Line Awesome class, uploaded image/SVG via attachment ID, legacy `icon-*` fallback).
- Persistent desktop collapse state (localStorage).
- Submenu accordion behavior with ARIA + keyboard support (single/multiple).
- Style presets: minimal, glass, bold, dark.
- Output via Gutenberg block (`pls/vertical-sidebar`), shortcode `[pls_vertical_menu]`, and widget.

### Changed
- Modular architecture under `inc/`; `pls-vertical-menu.php` is now a thin bootstrap loader.
- Single source of truth: option `pls_vsm_settings`. Customizer is color-only and writes into the shared option.
- Auto-injection now fires on `wp_footer` so manual entrypoints take precedence.

### Fixed
- `inc/` classes were previously never loaded and referenced two non-existent classes — the modular code now boots correctly.
- Duplicate-render guard ensures exactly one sidebar per request across all entrypoints.
- i18n: text domains are now string literals.
- Removed stray `inc/_tool_test.txt`.

### Migration
- One-time idempotent migration of legacy Customizer color options and `pls_vsm_enable_mobile_fab` into `pls_vsm_settings`.
```

- [ ] **Step 2: Checkpoint**

Report: "Task 15 done — CHANGELOG.md created with 2.0.0 entry."

---

## Task 16: Full lint sweep + final verification

**Files:** none (verification only)

- [ ] **Step 1: Lint every PHP file**

Run (Bash tool):
```bash
cd "d:/KIMSONGROUP/plugins/PLS Vertical Sidebar Menu" && for f in pls-vertical-menu.php inc/*.php; do php -l "$f"; done
```
Expected: `No syntax errors detected` for all 11 PHP files (bootstrap + 10 inc/ classes).

- [ ] **Step 2: Syntax-check JS + JSON**

Run (Bash tool):
```bash
cd "d:/KIMSONGROUP/plugins/PLS Vertical Sidebar Menu" && node --check assets/script.js && node --check blocks/vertical-sidebar/index.js && node -e "JSON.parse(require('fs').readFileSync('blocks/vertical-sidebar/block.json','utf8'))" && echo "JS/JSON OK"
```
Expected: `JS/JSON OK`.

- [ ] **Step 3: Confirm no dangling references**

Run (Grep tool): pattern `PLS_VSM_Assets|PLS_VSM_Integrations|PLS_VSM_Customizer|PLS_VSM_Submenu|PLS_VSM_Widget`, output_mode `files_with_matches`.
Expected: each class appears in its own `inc/class-*.php` definition file AND in `pls-vertical-menu.php` (require) / `inc/class-plugin.php` (call). No reference to a class without a matching `class X` definition.

Run (Grep tool): pattern `class PLS_VSM_Assets|class PLS_VSM_Integrations|class PLS_VSM_Customizer|class PLS_VSM_Submenu|class PLS_VSM_Widget`, output_mode `content`.
Expected: exactly one definition line each.

- [ ] **Step 4: Manual functional checklist (requires a WordPress install — document, do not block)**

Record this checklist in the final report for the user to run on a live WP site (no automated harness exists):
1. Activate plugin → no fatal error, no "class not found".
2. Settings > PLS Vertical Menu renders; save round-trips all keys incl. `theme_compat_mode`.
3. Customizer color change persists and shows in Settings page (shared `pls_vsm_settings[colors]`).
4. Assign a menu to "PLS Vertical Menu" location → sidebar renders on front end.
5. Shortcode `[pls_vertical_menu]` on a page → exactly one sidebar (no duplicate with auto-inject).
6. Block inserted → renders once on front end.
7. Collapse sidebar, reload → state persists (localStorage).
8. Parent menu item → caret toggles submenu; single vs multiple honored; Esc closes; ARIA `aria-expanded` flips.
9. Menu item icon (Line Awesome / uploaded image) renders; SVG via `<img>`.
10. Style preset switch changes appearance; manual color override still wins.
11. Mobile: FAB opens off-canvas, focus moves in, traps, returns on close.

- [ ] **Step 5: Final checkpoint**

Report: "Task 16 done — all PHP/JS/JSON lint clean, no dangling class references. Manual WP checklist handed to user."

---

## Self-Review (completed during authoring)

**Spec coverage:** §4 bootstrap → Task 2. §5 data model / theme_compat_mode → Task 10. §6 Customizer convergence → Task 4. §7 migration → already implemented, verified in Task 16 checklist #3 (no code change needed; idempotent code exists in class-settings.php). §8 render model/duplicate guard → Tasks 8 + 9. §9 class responsibilities → Tasks 3–9. §10 frontend JS → Task 13. §10 CSS presets → Task 14. §11 block → Task 12. §12 security → preserved (escaping intact in Renderer/Assets; SVG via `<img>` in existing Icons; nonce/capability in existing Icons). §13 testing → Task 16. §14 changelog → Task 15. §15 acceptance → Task 16 checklist. Stray file removal → Task 1.

**Placeholder scan:** No TBD/TODO; every code step shows full code; lint commands have expected output.

**Type/name consistency:** `PLS_VSM_Renderer::render($context)` with `'auto'|'manual'` used consistently (Tasks 6, 8, 9). `filter_menu_item_output` (priority 10) vs `filter_submenu_toggle` (priority 11) — distinct names, both registered in Task 3. `hex_to_rgba` defined once in `PLS_VSM_Assets` (Task 5), not referenced elsewhere. `data-submenu-behavior` / `data-default-collapsed` / `data-pls-vsm-subid` consistent between Renderer (Task 9), Submenu (Task 7), and script.js (Task 13). Storage key `pls_vsm_sidebar_collapsed` matches spec §10.

**Note on migration:** The existing `maybe_migrate_legacy_options()` reads legacy single options that the OLD single-file class used to write. Since we are deleting that class, no legacy data will be newly created, but pre-existing dev data (if any) still migrates. No code change required — confirmed harmless.
