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
		$block_dir = PLS_VSM_PLUGIN_DIR . 'blocks/vertical-sidebar';
		if ( ! file_exists( $block_dir . '/block.json' ) ) {
			return;
		}
		register_block_type(
			$block_dir,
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
