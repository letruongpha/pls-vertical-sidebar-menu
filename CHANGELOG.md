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
