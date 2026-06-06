<div align="center">

# PLS Vertical Sidebar Menu

**A fixed vertical sidebar menu for WordPress & Flatsome — desktop collapse/expand, mobile off-canvas, icons, presets, display rules.**

[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B?logo=wordpress&logoColor=white)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](LICENSE)
[![Version](https://img.shields.io/badge/version-2.0.0-37b24d.svg)](CHANGELOG.md)

Made with care by **[Pha Le Solution](https://phalesolution.com)** · 🌐 [phalesolution.com](https://phalesolution.com)

</div>

---

## ✨ Overview

**PLS Vertical Sidebar Menu** turns any WordPress menu into a sleek, fixed vertical sidebar. It collapses to an icon rail on desktop, slides in as an off-canvas panel on mobile, and is fully configurable from a single admin settings page. Built theme-agnostic, with first-class compatibility for the **Flatsome** theme.

> One source of truth, one render path, zero duplicate output — wired the right way.

---

## 🚀 Features

| | Feature | Description |
|---|---|---|
| 🧭 | **Smart display rules** | Show/hide by post type, page ID, WooCommerce page, user role, or auth state (all / logged-in / guests). |
| 🎨 | **Style presets + colors** | `minimal`, `glass`, `bold`, `dark` presets. Fine-tune 5 colors via the Customizer (live preview) or the settings page. |
| 🖼️ | **Per-item icons** | Line Awesome classes, uploaded image/SVG (via attachment ID), with automatic legacy `icon-*` fallback. |
| 💾 | **Persistent state** | Remembers the desktop collapsed/expanded state across visits (localStorage). |
| 📂 | **Submenu accordion** | Accessible caret toggles — `single` or `multiple` open, full ARIA + keyboard (Enter / Space / Esc). |
| 📱 | **Mobile off-canvas** | Floating action button, overlay, focus trap, and focus restoration on close. |
| 🧩 | **3 output modes** | Auto-inject (hybrid), `[pls_vertical_menu]` shortcode, Gutenberg block, **and** a widget. |
| 🕒 | **Live clock** | Optional timezone-aware clock strip in the sidebar footer. |

---

## 📦 Installation

### From a release / ZIP

1. Download or clone this repository.
2. Copy the plugin folder into `wp-content/plugins/pls-vertical-sidebar-menu/`.
3. In WordPress, go to **Plugins → Installed Plugins** and activate **PLS Vertical Sidebar Menu**.

### Via Git

```bash
cd wp-content/plugins
git clone https://github.com/letruongpha/pls-vertical-sidebar-menu.git
```

**Requirements:** WordPress 6.0+ · PHP 7.4+

---

## 🛠️ Usage

### 1. Assign a menu

Go to **Appearance → Menus**, create (or pick) a menu, and assign it to the **“PLS Vertical Menu”** location.

### 2. Configure

Open **Settings → PLS Vertical Menu** to control:

- Render mode (`hybrid` / `manual`) and global auto-inject
- Display rules (include/exclude pages, post types, Woo pages, roles, auth state)
- Style preset, colors, mobile FAB, default collapsed state, submenu behavior

Colors also live under **Appearance → Customize → PLS Vertical Menu Colors** with live preview — both write to the same option, so they never drift apart.

### 3. Output options

| Mode | How |
|------|-----|
| **Automatic** | Enabled by default (hybrid). The sidebar injects on the front end. |
| **Shortcode** | `[pls_vertical_menu]` |
| **Block** | Insert the **“PLS Vertical Sidebar Menu”** block in the editor. |
| **Widget** | Add the **“PLS Vertical Menu”** widget to a widget area. |

A built-in guard ensures **exactly one sidebar renders per request**, regardless of how many entrypoints are present.

### 4. Per-item icons

While editing a menu item, set the **PLS Icon Type** (Line Awesome / image / legacy) and value. SVG/image icons are stored as attachment IDs and rendered via `<img>` for safety.

---

## 🏗️ Architecture

Modular, single-responsibility classes under `inc/`, booted by a thin loader:

```
pls-vertical-menu.php          # bootstrap: constants + requires + boot
inc/
  class-plugin.php             # orchestrator (central hook registration)
  class-settings.php           # admin settings page, sanitize, migration
  class-display-rules.php      # "should this render here?" logic
  class-renderer.php           # single source of markup for all entrypoints
  class-icons.php              # menu-item icon admin UI + runtime resolution
  class-customizer.php         # color-only Customizer → pls_vsm_settings[colors]
  class-assets.php             # conditional enqueue, inline color vars, presets, clock
  class-integrations.php       # auto-inject + shortcode + block + widget
  class-submenu.php            # submenu caret + ARIA scaffolding
  class-widget.php             # WP_Widget wrapper
blocks/vertical-sidebar/       # dynamic Gutenberg block (block.json + index.js)
assets/                        # style.css + script.js
```

**Single source of truth:** the option `pls_vsm_settings`. Every render entrypoint funnels through `PLS_VSM_Renderer::render()`.

---

## 🔐 Security

- All output escaped (`esc_attr` / `esc_html` / `esc_url`); menus rendered through core `wp_nav_menu()`.
- Settings sanitized with enum allowlists, `absint`, `sanitize_key`, `sanitize_hex_color`.
- Admin actions gated by capability checks + nonces.
- Icons stored as attachment IDs and output via `<img>` — no inline/untrusted SVG.

---

## 🤝 Contributing

Issues and pull requests are welcome. Please keep changes focused and run a PHP lint (`php -l`) on touched files before submitting.

---

## 📋 Changelog

See [CHANGELOG.md](CHANGELOG.md). Latest: **2.0.0** — modular architecture, display rules, settings page, icons, presets, persistent state, submenu accordion, block/shortcode/widget.

---

## 📄 License

Licensed under the **GNU General Public License v2.0 or later** — see [LICENSE](LICENSE).

---

## 👤 Author

<div align="center">

### Pha Le Solution

🌐 **Website:** [phalesolution.com](https://phalesolution.com)
💻 **GitHub:** [@letruongpha](https://github.com/letruongpha) — *check out my other plugins & products*

<sub>Crafted with ❤️ for the WordPress community.</sub>

</div>
