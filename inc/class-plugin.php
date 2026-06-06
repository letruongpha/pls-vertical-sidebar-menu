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
