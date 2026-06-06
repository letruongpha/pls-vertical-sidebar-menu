<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PLS_VSM_Renderer {
	private static $render_state = '';

	public static function filter_menu_item_output( string $item_output, WP_Post $item, int $depth, stdClass $args ): string {
		if ( ! isset( $args->theme_location ) || PLS_VSM_MENU_LOCATION !== $args->theme_location ) {
			return $item_output;
		}

		$icon_html  = PLS_VSM_Icons::get_menu_item_icon_markup( $item );
		$label_html = '<span class="pls-vsm-item-label">' . esc_html( $item->title ) . '</span>';

		$updated_output = preg_replace_callback(
			'/<a\b([^>]*)>(.*?)<\/a>/is',
			static function ( array $matches ) use ( $icon_html, $label_html ) {
				return '<a' . $matches[1] . '>' . $icon_html . $label_html . '</a>';
			},
			$item_output,
			1
		);

		return $updated_output ? $updated_output : $item_output;
	}

	public static function render( string $context = 'manual' ): string {
		if ( ! PLS_VSM_Display_Rules::should_render() ) {
			return '';
		}

		$settings = PLS_VSM_Settings::get();
		$is_auto  = 'auto' === $context;

		if ( $is_auto ) {
			if ( 'manual' === $settings['render_mode'] || 1 !== (int) $settings['global_inject_enabled'] ) {
				return '';
			}
		}

		if ( '' !== self::$render_state ) {
			return '';
		}

		self::$render_state = $is_auto ? 'auto' : 'manual';

		$home_url                = home_url( '/' );
		$menu_markup             = self::get_menu_markup();
		$default_clock           = wp_date( 'H:i:s' );
		$open_label              = __( 'Open vertical menu', 'pls-vertical-sidebar-menu' );
		$collapse_label          = __( 'Collapse vertical menu', 'pls-vertical-sidebar-menu' );
		$mobile_open_label       = __( 'Open navigation menu', 'pls-vertical-sidebar-menu' );
		$mobile_close_label      = __( 'Close navigation menu', 'pls-vertical-sidebar-menu' );
		$desktop_nav_aria_label  = __( 'PLS Vertical Menu', 'pls-vertical-sidebar-menu' );
		$mobile_nav_aria_label   = __( 'PLS Vertical Menu Mobile', 'pls-vertical-sidebar-menu' );
		$fab_enabled             = 1 === (int) $settings['mobile_fab_enabled'];
		$default_collapsed_class = $settings['default_collapsed'] ? 'is-collapsed' : 'is-expanded';

		ob_start();
		?>
		<div id="pls-vsm-root" class="pls-vsm-root pls-vsm-preset-<?php echo esc_attr( $settings['style_preset'] ); ?>" data-submenu-behavior="<?php echo esc_attr( $settings['submenu_behavior'] ); ?>" data-default-collapsed="<?php echo esc_attr( (string) (int) $settings['default_collapsed'] ); ?>">
			<aside id="pls-vsm-sidebar" class="pls-vsm-sidebar <?php echo esc_attr( $default_collapsed_class ); ?>" aria-label="<?php echo esc_attr( $desktop_nav_aria_label ); ?>">
				<div class="pls-vsm-brand">
					<div class="pls-vsm-logo pls-vsm-logo--expanded">
						<?php echo self::get_expanded_logo_markup( $home_url ); ?>
					</div>
					<div class="pls-vsm-logo pls-vsm-logo--collapsed">
						<?php echo self::get_collapsed_logo_markup( $home_url ); ?>
					</div>
				</div>

				<button type="button" class="pls-vsm-toggle" aria-controls="pls-vsm-sidebar" aria-expanded="false" aria-label="<?php echo esc_attr( $open_label ); ?>" data-expand-label="<?php echo esc_attr( $open_label ); ?>" data-collapse-label="<?php echo esc_attr( $collapse_label ); ?>">
					<i class="icon-angle-right" aria-hidden="true"></i>
				</button>

				<nav class="pls-vsm-nav" aria-label="<?php echo esc_attr( $desktop_nav_aria_label ); ?>">
					<?php echo $menu_markup; ?>
				</nav>

				<div class="pls-vsm-time-strip">
					<i class="icon-clock" aria-hidden="true"></i>
					<span data-pls-vsm-clock><?php echo esc_html( $default_clock ); ?></span>
				</div>
			</aside>

			<?php if ( $fab_enabled ) : ?>
				<button type="button" class="pls-vsm-mobile-fab" aria-controls="pls-vsm-mobile-panel" aria-expanded="false" aria-label="<?php echo esc_attr( $mobile_open_label ); ?>">
					<i class="icon-menu" aria-hidden="true"></i>
				</button>
			<?php endif; ?>

			<div class="pls-vsm-mobile-overlay" aria-hidden="true"></div>

			<aside id="pls-vsm-mobile-panel" class="pls-vsm-mobile-panel" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr( $mobile_nav_aria_label ); ?>" aria-hidden="true" tabindex="-1">
				<div class="pls-vsm-mobile-head">
					<div class="pls-vsm-mobile-brand"><?php echo self::get_expanded_logo_markup( $home_url ); ?></div>
					<button type="button" class="pls-vsm-mobile-close" aria-label="<?php echo esc_attr( $mobile_close_label ); ?>"><i class="icon-angle-left" aria-hidden="true"></i></button>
				</div>

				<nav class="pls-vsm-mobile-nav" aria-label="<?php echo esc_attr( $mobile_nav_aria_label ); ?>"><?php echo $menu_markup; ?></nav>

				<div class="pls-vsm-time-strip pls-vsm-time-strip--mobile">
					<i class="icon-clock" aria-hidden="true"></i>
					<span data-pls-vsm-clock><?php echo esc_html( $default_clock ); ?></span>
				</div>
			</aside>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	private static function get_menu_markup(): string {
		$menu = wp_nav_menu(
			array(
				'theme_location' => PLS_VSM_MENU_LOCATION,
				'container'      => false,
				'menu_class'     => 'pls-vsm-menu-list',
				'echo'           => false,
				'fallback_cb'    => false,
			)
		);

		if ( ! $menu ) {
			return sprintf(
				'<ul class="pls-vsm-menu-list"><li class="menu-item pls-vsm-menu-empty"><span class="pls-vsm-menu-empty-label"><i class="pls-vsm-item-icon icon-menu" aria-hidden="true"></i><span class="pls-vsm-item-label">%s</span></span></li></ul>',
				esc_html__( 'Assign a menu to "PLS Vertical Menu" in Appearance > Menus.', 'pls-vertical-sidebar-menu' )
			);
		}

		return $menu;
	}

	private static function get_expanded_logo_markup( string $home_url ): string {
		if ( function_exists( 'has_custom_logo' ) && has_custom_logo() ) {
			$custom_logo = get_custom_logo();
			if ( $custom_logo ) {
				$custom_logo = str_replace( 'custom-logo-link', 'custom-logo-link pls-vsm-logo-link', $custom_logo );
				$custom_logo = str_replace( 'custom-logo"', 'custom-logo pls-vsm-logo-image"', $custom_logo );
				return $custom_logo;
			}
		}

		$site_name        = (string) get_bloginfo( 'name' );
		$flatsome_logo_id = get_theme_mod( 'site_logo', '' );
		if ( is_numeric( $flatsome_logo_id ) ) {
			$logo_id   = absint( $flatsome_logo_id );
			$image_src = wp_get_attachment_image_src( $logo_id, 'large' );
			if ( $image_src && ! empty( $image_src[0] ) ) {
				$image_alt = (string) get_post_meta( $logo_id, '_wp_attachment_image_alt', true );
				$image_alt = '' !== $image_alt ? $image_alt : $site_name;
				return sprintf( '<a class="pls-vsm-logo-link" href="%1$s" aria-label="%2$s"><img class="pls-vsm-logo-image" src="%3$s" alt="%4$s"></a>', esc_url( $home_url ), esc_attr( $site_name ), esc_url( $image_src[0] ), esc_attr( $image_alt ) );
			}
		}

		$flatsome_logo_url = '';
		if ( is_string( $flatsome_logo_id ) && '' !== trim( $flatsome_logo_id ) ) {
			$flatsome_logo_url = trim( $flatsome_logo_id );
		}
		if ( '' === $flatsome_logo_url ) {
			$default_logo_file = trailingslashit( get_template_directory() ) . 'assets/img/logo.png';
			if ( file_exists( $default_logo_file ) ) {
				$flatsome_logo_url = trailingslashit( get_template_directory_uri() ) . 'assets/img/logo.png';
			}
		}
		if ( '' !== $flatsome_logo_url ) {
			return sprintf( '<a class="pls-vsm-logo-link" href="%1$s" aria-label="%2$s"><img class="pls-vsm-logo-image" src="%3$s" alt="%4$s"></a>', esc_url( $home_url ), esc_attr( $site_name ), esc_url( $flatsome_logo_url ), esc_attr( $site_name ) );
		}
		return sprintf( '<a class="pls-vsm-logo-text" href="%1$s">%2$s</a>', esc_url( $home_url ), esc_html( $site_name ) );
	}

	private static function get_collapsed_logo_markup( string $home_url ): string {
		$site_icon_url = get_site_icon_url( 64 );
		if ( $site_icon_url ) {
			return sprintf( '<a class="pls-vsm-logo-icon-link" href="%1$s" aria-label="%2$s"><img class="pls-vsm-logo-icon" src="%3$s" alt="%2$s" width="40" height="40"></a>', esc_url( $home_url ), esc_attr( get_bloginfo( 'name' ) ), esc_url( $site_icon_url ) );
		}

		$site_name = trim( (string) get_bloginfo( 'name' ) );
		$initial   = 'P';
		if ( '' !== $site_name ) {
			if ( function_exists( 'mb_substr' ) ) {
				$initial = mb_substr( $site_name, 0, 1 );
				$initial = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $initial ) : strtoupper( $initial );
			} else {
				$initial = strtoupper( substr( $site_name, 0, 1 ) );
			}
		}
		return sprintf( '<a class="pls-vsm-logo-initial" href="%1$s" aria-label="%2$s">%3$s</a>', esc_url( $home_url ), esc_attr( get_bloginfo( 'name' ) ), esc_html( $initial ) );
	}
}
