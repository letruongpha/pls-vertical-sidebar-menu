<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PLS_VSM_Icons {
	public static function init(): void {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_action( 'wp_nav_menu_item_custom_fields', array( __CLASS__, 'render_menu_item_fields' ), 10, 4 );
		add_action( 'wp_update_nav_menu_item', array( __CLASS__, 'save_menu_item_fields' ), 10, 3 );
	}

	public static function enqueue_admin_assets( string $hook ): void {
		if ( 'nav-menus.php' !== $hook ) {
			return;
		}
		wp_enqueue_media();
	}

	public static function render_menu_item_fields( int $item_id, WP_Post $item, int $depth, stdClass $args ): void {
		unset( $depth, $args );
		$icon_type  = get_post_meta( $item_id, '_pls_vsm_icon_type', true );
		$icon_value = get_post_meta( $item_id, '_pls_vsm_icon_value', true );
		if ( ! in_array( $icon_type, array( 'lineawesome', 'svg', 'legacy_class' ), true ) ) {
			$icon_type = 'legacy_class';
		}

		wp_nonce_field( 'pls_vsm_menu_icon', 'pls_vsm_menu_icon_nonce' );
		?>
		<p class="description description-wide pls-vsm-icon-fields">
			<label for="edit-menu-item-pls-vsm-icon-type-<?php echo esc_attr( (string) $item_id ); ?>">
				<?php esc_html_e( 'PLS Icon Type', 'pls-vertical-sidebar-menu' ); ?><br>
				<select id="edit-menu-item-pls-vsm-icon-type-<?php echo esc_attr( (string) $item_id ); ?>" name="menu-item-pls-vsm-icon-type[<?php echo esc_attr( (string) $item_id ); ?>]">
					<option value="lineawesome" <?php selected( $icon_type, 'lineawesome' ); ?>>lineawesome</option>
					<option value="svg" <?php selected( $icon_type, 'svg' ); ?>>svg</option>
					<option value="legacy_class" <?php selected( $icon_type, 'legacy_class' ); ?>>legacy_class</option>
				</select>
			</label>
		</p>
		<p class="description description-wide pls-vsm-icon-fields">
			<label for="edit-menu-item-pls-vsm-icon-value-<?php echo esc_attr( (string) $item_id ); ?>">
				<?php esc_html_e( 'PLS Icon Value (class name or attachment ID)', 'pls-vertical-sidebar-menu' ); ?><br>
				<input type="text" class="widefat" id="edit-menu-item-pls-vsm-icon-value-<?php echo esc_attr( (string) $item_id ); ?>" name="menu-item-pls-vsm-icon-value[<?php echo esc_attr( (string) $item_id ); ?>]" value="<?php echo esc_attr( (string) $icon_value ); ?>">
			</label>
		</p>
		<?php
	}

	public static function save_menu_item_fields( int $menu_id, int $menu_item_db_id, array $args ): void {
		unset( $menu_id, $args );
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		if ( ! isset( $_POST['pls_vsm_menu_icon_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pls_vsm_menu_icon_nonce'] ) ), 'pls_vsm_menu_icon' ) ) {
			return;
		}

		$icon_type_raw  = $_POST['menu-item-pls-vsm-icon-type'][ $menu_item_db_id ] ?? '';
		$icon_value_raw = $_POST['menu-item-pls-vsm-icon-value'][ $menu_item_db_id ] ?? '';
		$icon_type      = in_array( $icon_type_raw, array( 'lineawesome', 'svg', 'legacy_class' ), true ) ? $icon_type_raw : 'legacy_class';
		$icon_value     = self::sanitize_icon_value( $icon_type, $icon_value_raw );

		update_post_meta( $menu_item_db_id, '_pls_vsm_icon_type', $icon_type );
		update_post_meta( $menu_item_db_id, '_pls_vsm_icon_value', $icon_value );
	}

	private static function sanitize_icon_value( string $type, $value ) {
		if ( 'svg' === $type ) {
			$attachment_id = absint( $value );
			if ( $attachment_id <= 0 ) {
				return 0;
			}
			$mime = get_post_mime_type( $attachment_id );
			if ( ! is_string( $mime ) ) {
				return 0;
			}
			if ( 0 !== strpos( $mime, 'image/' ) ) {
				return 0;
			}
			return $attachment_id;
		}

		$raw    = (string) $value;
		$tokens = preg_split( '/\s+/', $raw );
		$clean  = array();
		foreach ( $tokens as $token ) {
			$token = trim( $token );
			if ( '' === $token ) {
				continue;
			}
			if ( preg_match( '/^[a-zA-Z0-9_-]+$/', $token ) ) {
				$clean[] = $token;
			}
		}
		return implode( ' ', array_unique( $clean ) );
	}

	public static function get_menu_item_icon_markup( WP_Post $item ): string {
		$type  = get_post_meta( $item->ID, '_pls_vsm_icon_type', true );
		$value = get_post_meta( $item->ID, '_pls_vsm_icon_value', true );

		if ( 'svg' === $type ) {
			$attachment_id = absint( $value );
			if ( $attachment_id > 0 ) {
				$mime = get_post_mime_type( $attachment_id );
				$url  = wp_get_attachment_url( $attachment_id );
				if ( $url && is_string( $mime ) && 0 === strpos( $mime, 'image/' ) ) {
					return '<img class="pls-vsm-item-icon" src="' . esc_url( $url ) . '" alt="" aria-hidden="true" width="20" height="20">';
				}
			}
		}

		if ( in_array( $type, array( 'lineawesome', 'legacy_class' ), true ) ) {
			$class = self::sanitize_icon_value( $type, $value );
			if ( '' !== $class ) {
				return '<i class="pls-vsm-item-icon ' . esc_attr( $class ) . '" aria-hidden="true"></i>';
			}
		}

		$legacy_class = self::extract_legacy_icon_class( (array) $item->classes );
		if ( '' !== $legacy_class ) {
			return '<i class="pls-vsm-item-icon ' . esc_attr( $legacy_class ) . '" aria-hidden="true"></i>';
		}

		return '<i class="pls-vsm-item-icon icon-angle-right" aria-hidden="true"></i>';
	}

	private static function extract_legacy_icon_class( array $classes ): string {
		foreach ( $classes as $class_name ) {
			$class_name = trim( (string) $class_name );
			if ( preg_match( '/^icon-[a-z0-9_-]+$/i', $class_name ) ) {
				return $class_name;
			}
		}
		return '';
	}
}
