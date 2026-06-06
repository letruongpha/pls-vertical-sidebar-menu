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
