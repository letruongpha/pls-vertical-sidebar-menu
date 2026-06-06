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

		$updated = preg_replace( '/(<\/a>)/i', '$1' . $toggle, $item_output, 1 );

		return $updated ? $updated : $item_output;
	}
}
