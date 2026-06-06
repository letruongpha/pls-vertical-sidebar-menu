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
