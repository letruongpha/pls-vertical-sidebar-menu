# PLS Vertical Sidebar Menu — Design Spec (Features 1-6)

**Date:** 2026-03-17
**Status:** Approved for planning
**Scope:** Implement feature set 1-6 only (exclude analytics and developer API)

## 1) Context

Current plugin (`pls-vertical-menu.php`) is a single-file implementation with CSS/JS assets. It already supports:
- Global vertical sidebar rendering (desktop + mobile off-canvas)
- Menu location registration
- Basic icon extraction via menu classes/meta
- Customizer color settings
- Mobile FAB toggle

The next iteration expands this into a modular architecture and adds six approved capabilities.

## 2) Goals

1. Add **smart display rules** (basic include/exclude conditions).
2. Add **admin icon UX** for menu items (Line Awesome + SVG/image upload).
3. Persist sidebar **collapsed/expanded state** across visits.
4. Add robust **submenu accordion behavior** (desktop/mobile, ARIA, keyboard).
5. Add **Block + Shortcode + Widget** output modes.
6. Add **style presets + dark mode preset**.

## 3) Non-goals

- No click analytics/reporting (old idea #7).
- No public developer extension API/hooks package (old idea #8).
- No large architectural rewrite to full service container pattern.
- No automatic OS color-scheme detection / auto dark-mode switching in this phase.

## 4) Confirmed Decisions

- Implementation approach: **Incremental Modular**.
- Config surface: **Admin settings page** (not Customizer-only).
- Existing Customizer values: **one-time migration** to new option model.
- Output modes: **Block + Shortcode + Widget** (all three).
- Global rendering behavior: **Hybrid** (keep auto-inject with toggle to disable).
- Icon source: **Line Awesome + upload SVG/image**, with legacy fallback.
- Code organization: **incremental modularization** (moderate modularization under `inc/`, no service-container rewrite).
- Theme scope: **theme-agnostic** with Flatsome compatibility retained.
- Must create/update **CHANGELOG.md** in plugin root.

## 5) Architecture

## 5.1 File Structure (target)

```text
pls-vertical-menu.php
inc/
  class-plugin.php
  class-settings.php
  class-display-rules.php
  class-renderer.php
  class-icons.php
  class-assets.php
  class-integrations.php
  class-widget.php
  class-submenu.php
assets/
  style.css
  script.js
  admin.css (optional)
  admin.js (optional)
blocks/
  vertical-sidebar/
    block.json
    index.js
CHANGELOG.md
```

## 5.2 Responsibilities

- **Bootstrap (`pls-vertical-menu.php`)**: constants, includes, boot plugin class.
- **Plugin orchestrator**: central hook registration.
- **Settings**: admin page, sanitize/save, migration trigger.
- **Display rules**: context evaluation for whether sidebar should render.
- **Renderer**: single source of markup output for all render entrypoints.
- **Icons**: admin UI for menu item icon fields + runtime icon resolution.
- **Assets**: enqueue frontend/admin assets conditionally.
- **Integrations**: global injection + shortcode + block + widget registration.
- **Submenu**: behavior rules and client-side submenu UX wiring.

## 6) Data Model

Primary option (array): `pls_vsm_settings`

Proposed keys:
- `render_mode`: `hybrid|manual`
- `global_inject_enabled`: `0|1`
- `display_rules`: structured array for include/exclude/auth/woocommerce pages
- `style_preset`: `minimal|glass|bold|dark`
- `colors`: map of CSS color values
- `mobile_fab_enabled`: `0|1`
- `default_collapsed`: `0|1`
- `submenu_behavior`: `single|multiple`
- `theme_compat_mode`: `auto|generic|flatsome`

Menu item meta for icons:
- `_pls_vsm_icon_type`: `lineawesome|svg|legacy_class`
- `_pls_vsm_icon_value`: class name or attachment ID or legacy class token (no raw external URL storage)
- `_pls_vsm_icon_label`: optional accessibility label

## 7) Migration

One-time migration from legacy Customizer options to `pls_vsm_settings`:
- Trigger: first load of settings page (or early admin init guard)
- Writes mapped values once
- Use an explicit key-mapping table (legacy Customizer key -> new `pls_vsm_settings` key) in code and tests.
- Migration must be idempotent: re-running does not alter already-migrated values unexpectedly.
- If migration fails, do not set `pls_vsm_migrated_v2`; keep safe defaults and retry on next eligible admin load.
- Sets flag option: `pls_vsm_migrated_v2 = 1`
- New settings become the source of truth after migration

Fallback policy:
- If migration not yet run and new option missing, use safe defaults
- No permanent two-way sync with Customizer

## 8) Feature Specifications

## 8.1 Feature 1 — Smart Display Rules (Basic)

Conditions:
- Include: post types, specific page IDs, WooCommerce pages
- Exclude: page IDs, roles
- Auth state: all / logged-in only / guest only

Evaluation:
1. Run hard exclusions first (admin/ajax/feed/embed/rest, plugin-specified exclusions)
2. Apply configured exclude rules
3. Apply include rules (if include lists are non-empty)
4. If no explicit rule configured, render by default

## 8.2 Feature 2 — Icon UX in Admin Menu Editor

- Add custom controls to nav menu item edit form.
- Icon source options: Line Awesome class or uploaded SVG/image (with legacy fallback).
- Save values as menu item meta.
- Render pipeline resolves icon by priority:
  1) new meta fields
  2) legacy `icon-*` class parsing
  3) default fallback icon

## 8.3 Feature 3 — Persistent Sidebar State

- Persist desktop collapsed state in localStorage key: `pls_vsm_sidebar_collapsed`.
- Initial render state precedence:
  1) localStorage if present
  2) `default_collapsed` setting
- Preserve existing toggle interactions.

## 8.4 Feature 4 — Submenu Accordion UX

- Add explicit caret/toggle controls for submenu items.
- Keyboard support: Enter/Space toggle, Esc closes contextually.
- ARIA: `aria-expanded`, `aria-controls`, unique submenu IDs.
- Behavior mode: `single` (default mobile) or `multiple` open submenus.

## 8.5 Feature 5 — Block + Shortcode + Widget

- Add dynamic Gutenberg block for server-side output.
- Add shortcode `[pls_vertical_menu]`.
- Add widget for legacy/widgetized sidebars.
- All entrypoints call unified `Renderer::render()`.
- Duplicate output guard ensures only one rendered sidebar per request when needed.

## 8.6 Feature 6 — Style Presets + Dark Mode

Presets:
- `minimal`, `glass`, `bold`, `dark`

Behavior:
- Preset applies CSS variable bundle.
- User may override colors manually after preset selection.
- `dark` preset is explicit (not auto OS-scheme detection in this phase).

## 9) Rendering Model (Hybrid)

- Keep global auto-injection enabled by default.
- Provide admin toggle to disable global injection (manual mode usage).
- In hybrid mode, support manual render entrypoints while preventing duplicate HTML output.
- Render precedence (deterministic):
  1) If `render_mode=manual`, disable auto-injection and render only via manual entrypoints.
  2) If `render_mode=hybrid` and `global_inject_enabled=1`, auto-injection is eligible.
  3) If a manual entrypoint (block/shortcode/widget) renders first in the same request, auto-injection MUST be skipped.
  4) If auto-injection renders first, subsequent manual entrypoints in the same request MUST no-op.

## 10) Security, Compatibility, Accessibility, Performance

Security:
- Strict sanitization/validation on all settings and menu meta.
- Escape all rendered output (`esc_attr`, `esc_html`, `wp_kses` as needed).
- Capability checks + nonce on admin save actions.
- For icon uploads, enforce strict mime/extension allowlist and capability checks (`upload_files` + nonce).
- SVG handling must use sanitization/allowlist before output; untrusted inline SVG is forbidden.
- Prefer attachment ID storage over raw URLs; validate attachment ownership/type at render time.

Compatibility:
- Theme-agnostic defaults.
- Keep Flatsome-specific compatibility behavior where useful without hard dependency.

Accessibility:
- Maintain/extend ARIA labels and dialog semantics.
- Ensure submenu controls are keyboard-operable and screen-reader-friendly.
- Off-canvas/mobile panel must implement focus management: move focus into panel on open, trap focus while open, and return focus to invoking control on close.

Performance:
- Conditional asset loading only when sidebar can render.
- Avoid duplicate rendering and unnecessary DOM output.

## 11) Testing Plan

1. Migration from legacy Customizer values.
2. Display rules matrix (post type/page/role/auth/Woo pages).
3. Render mode matrix (hybrid/manual + global + block/shortcode/widget).
4. Responsive/UX checks (desktop collapse persistence, mobile off-canvas).
5. Submenu behavior checks (single/multiple + keyboard + ARIA).
6. Theme compatibility sanity (Flatsome + one generic theme).
7. Missing menu/icon fallback behavior.
8. Icon UX tests: admin field rendering/save, sanitize/validate by icon type, SVG/image security constraints, legacy fallback priority.
9. Style preset tests: each preset variable bundle, manual color override precedence, explicit dark preset behavior (no OS auto detection).
10. Duplicate-render tests: all entrypoint combinations in one request (auto + block/shortcode/widget) with precedence/no-op assertions.
11. Migration idempotency/error-path tests: partial/missing legacy values, rerun safety, migrated flag correctness.

## 12) Release Notes and Changelog

Create `CHANGELOG.md` in plugin root and add new version entry, including:
- Added: features 1-6
- Changed: modular architecture and settings flow
- Fixed: duplicate-render guards/fallback handling (as applicable)
- Migration notes: Customizer → new settings option one-time migration

## 13) Acceptance Criteria

- All features 1-6 implemented and configurable in admin settings.
- Existing sites retain usable behavior after update.
- No duplicate sidebar output in hybrid/manual combinations.
- Accessibility and keyboard behavior remain functional.
- Changelog file exists and reflects this release scope.
