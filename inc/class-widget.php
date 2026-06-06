<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PLS_VSM_Widget extends WP_Widget {
	public function __construct() {
		parent::__construct(
			'pls_vsm_widget',
			__( 'PLS Vertical Menu', 'pls-vertical-sidebar-menu' ),
			array( 'description' => __( 'Renders the PLS vertical sidebar menu.', 'pls-vertical-sidebar-menu' ) )
		);
	}

	public function widget( $args, $instance ): void {
		$markup = PLS_VSM_Renderer::render( 'manual' );
		if ( '' === $markup ) {
			return;
		}
		echo $markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes internally.
	}

	public function form( $instance ): void {
		echo '<p>' . esc_html__( 'Outputs the PLS vertical sidebar menu. No options.', 'pls-vertical-sidebar-menu' ) . '</p>';
	}

	public function update( $new_instance, $old_instance ): array {
		return array();
	}
}
