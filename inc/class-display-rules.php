<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PLS_VSM_Display_Rules {
	public static function frontend_context_allowed(): bool {
		if ( is_admin() || wp_doing_ajax() || is_feed() || is_embed() ) {
			return false;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}
		return true;
	}

	public static function should_render(): bool {
		if ( ! self::frontend_context_allowed() ) {
			return false;
		}

		$settings = PLS_VSM_Settings::get();
		$auth     = $settings['auth_state'];
		if ( 'logged_in' === $auth && ! is_user_logged_in() ) {
			return false;
		}
		if ( 'guest' === $auth && is_user_logged_in() ) {
			return false;
		}

		if ( is_page( $settings['exclude_page_ids'] ) ) {
			return false;
		}

		if ( is_user_logged_in() && ! empty( $settings['exclude_roles'] ) ) {
			$user = wp_get_current_user();
			if ( $user instanceof WP_User && array_intersect( $settings['exclude_roles'], $user->roles ) ) {
				return false;
			}
		}

		$has_includes = ! empty( $settings['include_post_types'] ) || ! empty( $settings['include_page_ids'] ) || ! empty( $settings['include_woo_pages'] );
		if ( ! $has_includes ) {
			return true;
		}

		if ( ! empty( $settings['include_page_ids'] ) && is_page( $settings['include_page_ids'] ) ) {
			return true;
		}

		if ( ! empty( $settings['include_post_types'] ) ) {
			foreach ( $settings['include_post_types'] as $post_type ) {
				if ( is_singular( $post_type ) || is_post_type_archive( $post_type ) ) {
					return true;
				}
			}
		}

		if ( ! empty( $settings['include_woo_pages'] ) ) {
			foreach ( $settings['include_woo_pages'] as $woo_page ) {
				if ( self::is_woo_page( $woo_page ) ) {
					return true;
				}
			}
		}

		return false;
	}

	private static function is_woo_page( string $page ): bool {
		if ( ! function_exists( 'is_woocommerce' ) ) {
			return false;
		}

		switch ( $page ) {
			case 'shop':
				return function_exists( 'is_shop' ) && is_shop();
			case 'cart':
				return function_exists( 'is_cart' ) && is_cart();
			case 'checkout':
				return function_exists( 'is_checkout' ) && is_checkout();
			case 'account':
				return function_exists( 'is_account_page' ) && is_account_page();
			default:
				return false;
		}
	}
}
