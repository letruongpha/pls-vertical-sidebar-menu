<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PLS_VSM_Settings {
	private const OPTION_KEY   = 'pls_vsm_settings';
	private const MIGRATE_FLAG = 'pls_vsm_migrated_v2';

	public static function init(): void {
		add_action( 'admin_init', array( __CLASS__, 'maybe_migrate_legacy_options' ), 5 );
		add_action( 'admin_menu', array( __CLASS__, 'register_settings_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
	}

	public static function defaults(): array {
		return array(
			'render_mode'            => 'hybrid',
			'global_inject_enabled'  => 1,
			'mobile_fab_enabled'     => 1,
			'default_collapsed'      => 1,
			'submenu_behavior'       => 'single',
			'style_preset'           => 'minimal',
			'auth_state'             => 'all',
			'theme_compat_mode'      => 'auto',
			'include_post_types'     => array(),
			'include_page_ids'       => array(),
			'include_woo_pages'      => array(),
			'exclude_page_ids'       => array(),
			'exclude_roles'          => array(),
			'colors'                 => array(
				'sidebar_bg_color'             => '#1e5db8',
				'text_icon_color'              => '#ffffff',
				'active_hover_bg_color'        => '#37b24d',
				'active_hover_text_icon_color' => '#ffffff',
				'toggle_bg_color'              => '#37b24d',
			),
		);
	}

	public static function get(): array {
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$settings = wp_parse_args( $saved, self::defaults() );
		if ( ! isset( $settings['colors'] ) || ! is_array( $settings['colors'] ) ) {
			$settings['colors'] = self::defaults()['colors'];
		} else {
			$settings['colors'] = wp_parse_args( $settings['colors'], self::defaults()['colors'] );
		}

		return self::sanitize_settings( $settings );
	}

	public static function register_settings_page(): void {
		add_options_page(
			__( 'PLS Vertical Menu', 'pls-vertical-sidebar-menu' ),
			__( 'PLS Vertical Menu', 'pls-vertical-sidebar-menu' ),
			'manage_options',
			'pls-vsm-settings',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	public static function register_settings(): void {
		register_setting(
			'pls_vsm_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
			)
		);
	}

	public static function sanitize_settings( $settings ): array {
		$defaults = self::defaults();
		$settings = is_array( $settings ) ? $settings : array();

		$sanitized = array();
		$sanitized['render_mode']           = in_array( (string) ( $settings['render_mode'] ?? '' ), array( 'hybrid', 'manual' ), true ) ? (string) $settings['render_mode'] : $defaults['render_mode'];
		$sanitized['global_inject_enabled'] = ! empty( $settings['global_inject_enabled'] ) ? 1 : 0;
		$sanitized['mobile_fab_enabled']    = ! empty( $settings['mobile_fab_enabled'] ) ? 1 : 0;
		$sanitized['default_collapsed']     = ! empty( $settings['default_collapsed'] ) ? 1 : 0;
		$sanitized['submenu_behavior']      = in_array( (string) ( $settings['submenu_behavior'] ?? '' ), array( 'single', 'multiple' ), true ) ? (string) $settings['submenu_behavior'] : $defaults['submenu_behavior'];
		$sanitized['style_preset']          = in_array( (string) ( $settings['style_preset'] ?? '' ), array( 'minimal', 'glass', 'bold', 'dark' ), true ) ? (string) $settings['style_preset'] : $defaults['style_preset'];
		$sanitized['auth_state']            = in_array( (string) ( $settings['auth_state'] ?? '' ), array( 'all', 'logged_in', 'guest' ), true ) ? (string) $settings['auth_state'] : $defaults['auth_state'];
		$sanitized['theme_compat_mode'] = in_array( (string) ( $settings['theme_compat_mode'] ?? '' ), array( 'auto', 'generic', 'flatsome' ), true ) ? (string) $settings['theme_compat_mode'] : $defaults['theme_compat_mode'];
		$sanitized['include_post_types']    = self::sanitize_string_array( $settings['include_post_types'] ?? array() );
		$sanitized['include_page_ids']      = self::sanitize_id_array( $settings['include_page_ids'] ?? array() );
		$sanitized['include_woo_pages']     = self::sanitize_string_array( $settings['include_woo_pages'] ?? array() );
		$sanitized['exclude_page_ids']      = self::sanitize_id_array( $settings['exclude_page_ids'] ?? array() );
		$sanitized['exclude_roles']         = self::sanitize_string_array( $settings['exclude_roles'] ?? array() );

		$colors             = isset( $settings['colors'] ) && is_array( $settings['colors'] ) ? $settings['colors'] : array();
		$sanitized['colors'] = array();
		foreach ( $defaults['colors'] as $key => $default_color ) {
			$color = sanitize_hex_color( isset( $colors[ $key ] ) ? (string) $colors[ $key ] : $default_color );
			$sanitized['colors'][ $key ] = $color ? $color : $default_color;
		}

		return $sanitized;
	}

	private static function sanitize_string_array( $value ): array {
		if ( is_string( $value ) ) {
			$value = preg_split( '/\s*,\s*/', $value );
		}
		if ( ! is_array( $value ) ) {
			return array();
		}
		$clean = array();
		foreach ( $value as $item ) {
			$item = sanitize_key( (string) $item );
			if ( '' !== $item ) {
				$clean[] = $item;
			}
		}
		return array_values( array_unique( $clean ) );
	}

	private static function sanitize_id_array( $value ): array {
		if ( is_string( $value ) ) {
			$value = preg_split( '/\s*,\s*/', $value );
		}
		if ( ! is_array( $value ) ) {
			return array();
		}
		$clean = array();
		foreach ( $value as $item ) {
			$id = absint( $item );
			if ( $id > 0 ) {
				$clean[] = $id;
			}
		}
		return array_values( array_unique( $clean ) );
	}

	public static function maybe_migrate_legacy_options(): void {
		if ( (int) get_option( self::MIGRATE_FLAG, 0 ) === 1 ) {
			return;
		}
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$current = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $current ) ) {
			$current = array();
		}

		$settings = wp_parse_args( $current, self::defaults() );

		$legacy_map = array(
			'sidebar_bg_color'             => 'pls_vsm_sidebar_bg_color',
			'text_icon_color'              => 'pls_vsm_text_icon_color',
			'active_hover_bg_color'        => 'pls_vsm_active_hover_bg_color',
			'active_hover_text_icon_color' => 'pls_vsm_active_hover_text_icon_color',
			'toggle_bg_color'              => 'pls_vsm_toggle_bg_color',
		);

		foreach ( $legacy_map as $new_key => $legacy_key ) {
			$legacy_val = get_option( $legacy_key, '' );
			$color      = sanitize_hex_color( (string) $legacy_val );
			if ( $color ) {
				$settings['colors'][ $new_key ] = $color;
			}
		}

		$legacy_mobile_fab = get_option( 'pls_vsm_enable_mobile_fab', null );
		if ( null !== $legacy_mobile_fab ) {
			$settings['mobile_fab_enabled'] = ! empty( $legacy_mobile_fab ) ? 1 : 0;
		}

		$sanitized = self::sanitize_settings( $settings );
		$updated   = update_option( self::OPTION_KEY, $sanitized, false );
		if ( false !== $updated || ! empty( get_option( self::OPTION_KEY ) ) ) {
			update_option( self::MIGRATE_FLAG, 1, false );
		}
	}

	public static function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings   = self::get();
		$post_types = get_post_types( array( 'public' => true ), 'objects' );
		$roles      = wp_roles()->roles;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'PLS Vertical Sidebar Menu', 'pls-vertical-sidebar-menu' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'pls_vsm_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="pls-vsm-render-mode"><?php esc_html_e( 'Render mode', 'pls-vertical-sidebar-menu' ); ?></label></th>
						<td>
							<select id="pls-vsm-render-mode" name="pls_vsm_settings[render_mode]">
								<option value="hybrid" <?php selected( $settings['render_mode'], 'hybrid' ); ?>><?php esc_html_e( 'Hybrid', 'pls-vertical-sidebar-menu' ); ?></option>
								<option value="manual" <?php selected( $settings['render_mode'], 'manual' ); ?>><?php esc_html_e( 'Manual only', 'pls-vertical-sidebar-menu' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Global auto inject', 'pls-vertical-sidebar-menu' ); ?></th>
						<td><label><input type="checkbox" name="pls_vsm_settings[global_inject_enabled]" value="1" <?php checked( $settings['global_inject_enabled'], 1 ); ?>> <?php esc_html_e( 'Enable auto inject on frontend', 'pls-vertical-sidebar-menu' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Auth visibility', 'pls-vertical-sidebar-menu' ); ?></th>
						<td>
							<select name="pls_vsm_settings[auth_state]">
								<option value="all" <?php selected( $settings['auth_state'], 'all' ); ?>><?php esc_html_e( 'All users', 'pls-vertical-sidebar-menu' ); ?></option>
								<option value="logged_in" <?php selected( $settings['auth_state'], 'logged_in' ); ?>><?php esc_html_e( 'Logged-in only', 'pls-vertical-sidebar-menu' ); ?></option>
								<option value="guest" <?php selected( $settings['auth_state'], 'guest' ); ?>><?php esc_html_e( 'Guests only', 'pls-vertical-sidebar-menu' ); ?></option>
							</select>
						</td>
					</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Theme compatibility', 'pls-vertical-sidebar-menu' ); ?></th>
							<td>
								<select name="pls_vsm_settings[theme_compat_mode]">
									<option value="auto" <?php selected( $settings['theme_compat_mode'], 'auto' ); ?>><?php esc_html_e( 'Auto', 'pls-vertical-sidebar-menu' ); ?></option>
									<option value="generic" <?php selected( $settings['theme_compat_mode'], 'generic' ); ?>><?php esc_html_e( 'Generic', 'pls-vertical-sidebar-menu' ); ?></option>
									<option value="flatsome" <?php selected( $settings['theme_compat_mode'], 'flatsome' ); ?>>Flatsome</option>
								</select>
							</td>
						</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Include post types', 'pls-vertical-sidebar-menu' ); ?></th>
						<td>
							<?php foreach ( $post_types as $post_type ) : ?>
								<label style="display:inline-block;margin-right:12px;"><input type="checkbox" name="pls_vsm_settings[include_post_types][]" value="<?php echo esc_attr( $post_type->name ); ?>" <?php checked( in_array( $post_type->name, $settings['include_post_types'], true ) ); ?>> <?php echo esc_html( $post_type->labels->singular_name ); ?></label>
							<?php endforeach; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="pls-vsm-include-pages"><?php esc_html_e( 'Include page IDs', 'pls-vertical-sidebar-menu' ); ?></label></th>
						<td><input id="pls-vsm-include-pages" class="regular-text" type="text" name="pls_vsm_settings[include_page_ids]" value="<?php echo esc_attr( implode( ',', $settings['include_page_ids'] ) ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Include Woo pages', 'pls-vertical-sidebar-menu' ); ?></th>
						<td>
							<?php foreach ( array( 'shop', 'cart', 'checkout', 'account' ) as $woo_key ) : ?>
								<label style="display:inline-block;margin-right:12px;"><input type="checkbox" name="pls_vsm_settings[include_woo_pages][]" value="<?php echo esc_attr( $woo_key ); ?>" <?php checked( in_array( $woo_key, $settings['include_woo_pages'], true ) ); ?>> <?php echo esc_html( ucfirst( $woo_key ) ); ?></label>
							<?php endforeach; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="pls-vsm-exclude-pages"><?php esc_html_e( 'Exclude page IDs', 'pls-vertical-sidebar-menu' ); ?></label></th>
						<td><input id="pls-vsm-exclude-pages" class="regular-text" type="text" name="pls_vsm_settings[exclude_page_ids]" value="<?php echo esc_attr( implode( ',', $settings['exclude_page_ids'] ) ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Exclude roles', 'pls-vertical-sidebar-menu' ); ?></th>
						<td>
							<?php foreach ( $roles as $role_key => $role_data ) : ?>
								<label style="display:inline-block;margin-right:12px;"><input type="checkbox" name="pls_vsm_settings[exclude_roles][]" value="<?php echo esc_attr( $role_key ); ?>" <?php checked( in_array( $role_key, $settings['exclude_roles'], true ) ); ?>> <?php echo esc_html( $role_data['name'] ); ?></label>
							<?php endforeach; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Style preset', 'pls-vertical-sidebar-menu' ); ?></th>
						<td>
							<select name="pls_vsm_settings[style_preset]">
								<option value="minimal" <?php selected( $settings['style_preset'], 'minimal' ); ?>>minimal</option>
								<option value="glass" <?php selected( $settings['style_preset'], 'glass' ); ?>>glass</option>
								<option value="bold" <?php selected( $settings['style_preset'], 'bold' ); ?>>bold</option>
								<option value="dark" <?php selected( $settings['style_preset'], 'dark' ); ?>>dark</option>
							</select>
						</td>
					</tr>
					<?php foreach ( $settings['colors'] as $color_key => $color_value ) : ?>
						<tr>
							<th scope="row"><label for="pls-vsm-color-<?php echo esc_attr( $color_key ); ?>"><?php echo esc_html( ucwords( str_replace( '_', ' ', $color_key ) ) ); ?></label></th>
							<td><input id="pls-vsm-color-<?php echo esc_attr( $color_key ); ?>" type="text" class="regular-text" name="pls_vsm_settings[colors][<?php echo esc_attr( $color_key ); ?>]" value="<?php echo esc_attr( $color_value ); ?>"></td>
						</tr>
					<?php endforeach; ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Mobile FAB enabled', 'pls-vertical-sidebar-menu' ); ?></th>
						<td><label><input type="checkbox" name="pls_vsm_settings[mobile_fab_enabled]" value="1" <?php checked( $settings['mobile_fab_enabled'], 1 ); ?>> <?php esc_html_e( 'Show mobile open button', 'pls-vertical-sidebar-menu' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Default desktop state', 'pls-vertical-sidebar-menu' ); ?></th>
						<td><label><input type="checkbox" name="pls_vsm_settings[default_collapsed]" value="1" <?php checked( $settings['default_collapsed'], 1 ); ?>> <?php esc_html_e( 'Collapsed by default', 'pls-vertical-sidebar-menu' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Submenu behavior', 'pls-vertical-sidebar-menu' ); ?></th>
						<td>
							<select name="pls_vsm_settings[submenu_behavior]">
								<option value="single" <?php selected( $settings['submenu_behavior'], 'single' ); ?>><?php esc_html_e( 'Single open accordion', 'pls-vertical-sidebar-menu' ); ?></option>
								<option value="multiple" <?php selected( $settings['submenu_behavior'], 'multiple' ); ?>><?php esc_html_e( 'Allow multiple open', 'pls-vertical-sidebar-menu' ); ?></option>
							</select>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
