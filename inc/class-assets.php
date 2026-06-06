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
