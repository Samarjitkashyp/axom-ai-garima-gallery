<?php
/**
 * Plugin Settings handler for Axom AI Garima Gallery.
 *
 * @package Axom_AI_Garima_Gallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Axom_Garima_Settings {

	/**
	 * Option key in wp_options.
	 */
	const OPTION_NAME = 'axom_garima_settings';

	/**
	 * Initialize hooks.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
	}

	/**
	 * Default plugin settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'default_layout'           => 'grid',
			'default_columns'          => 3,
			'default_gap'              => 16,
			'default_image_size'       => 'large',
			'enable_lightbox'          => 1,
			'lightbox_show_caption'    => 1,
			'lightbox_show_counter'    => 1,
			'enable_lazyload'          => 1,
			'custom_css'               => '',
			'delete_data_on_uninstall' => 0,
		);
	}

	/**
	 * Get merged plugin settings.
	 *
	 * @return array
	 */
	public static function get_all() {
		$saved = get_option( self::OPTION_NAME, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Register settings with WordPress Settings API.
	 */
	public static function register_settings() {
		register_setting(
			'axom_garima_settings_group',
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => self::get_defaults(),
			)
		);
	}

	/**
	 * Sanitize settings on save.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function sanitize_settings( $input ) {
		if ( ! is_array( $input ) ) {
			return self::get_defaults();
		}

		$allowed_layouts = array( 'grid', 'masonry', 'slider' );

		$sanitized = array(
			'default_layout'           => ( isset( $input['default_layout'] ) && in_array( $input['default_layout'], $allowed_layouts, true ) ) ? $input['default_layout'] : 'grid',
			'default_columns'          => isset( $input['default_columns'] ) ? min( 6, max( 1, absint( $input['default_columns'] ) ) ) : 3,
			'default_gap'              => isset( $input['default_gap'] ) ? min( 60, absint( $input['default_gap'] ) ) : 16,
			'default_image_size'       => isset( $input['default_image_size'] ) ? sanitize_key( $input['default_image_size'] ) : 'large',
			'enable_lightbox'          => ! empty( $input['enable_lightbox'] ) ? 1 : 0,
			'lightbox_show_caption'    => ! empty( $input['lightbox_show_caption'] ) ? 1 : 0,
			'lightbox_show_counter'    => ! empty( $input['lightbox_show_counter'] ) ? 1 : 0,
			'enable_lazyload'          => ! empty( $input['enable_lazyload'] ) ? 1 : 0,
			'custom_css'               => isset( $input['custom_css'] ) ? wp_strip_all_tags( $input['custom_css'] ) : '',
			'delete_data_on_uninstall' => ! empty( $input['delete_data_on_uninstall'] ) ? 1 : 0,
		);

		return apply_filters( 'axom_garima_sanitize_global_settings', $sanitized, $input );
	}

	/**
	 * Render the Settings page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'axom-ai-garima-gallery' ) );
		}

		$settings    = self::get_all();
		$image_sizes = get_intermediate_image_sizes();
		$image_sizes[] = 'full';
		?>
		<div class="wrap axom-garima-wrap">
			<div class="axom-garima-header">
				<div>
					<h1><?php esc_html_e( 'Gallery Settings', 'axom-ai-garima-gallery' ); ?></h1>
					<p class="axom-subtitle"><?php esc_html_e( 'Configure global defaults, lightbox behavior, performance options, and database cleanup.', 'axom-ai-garima-gallery' ); ?></p>
				</div>
				<div class="axom-header-actions">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=axom-garima-gallery' ) ); ?>" class="button axom-btn-ghost">
						&larr; <?php esc_html_e( 'All Galleries', 'axom-ai-garima-gallery' ); ?>
					</a>
				</div>
			</div>

			<?php settings_errors(); ?>

			<div class="axom-settings-layout">
				<div class="axom-settings-main">
					<form method="post" action="options.php" class="axom-garima-settings-form">
				<?php settings_fields( 'axom_garima_settings_group' ); ?>

				<!-- Card 1: Default Gallery Settings -->
				<div class="axom-garima-card">
					<div class="axom-card-head">
						<h2><?php esc_html_e( 'Default Gallery Settings', 'axom-ai-garima-gallery' ); ?></h2>
						<span class="axom-subtitle"><?php esc_html_e( 'Pre-filled defaults applied whenever you create a new gallery.', 'axom-ai-garima-gallery' ); ?></span>
					</div>

					<div class="axom-controls-row axom-settings-row-4">
						<div class="axom-sidebar-field">
							<label for="axom-default-layout"><?php esc_html_e( 'Default Layout', 'axom-ai-garima-gallery' ); ?></label>
							<select id="axom-default-layout" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[default_layout]" class="axom-input">
								<option value="grid" <?php selected( $settings['default_layout'], 'grid' ); ?>><?php esc_html_e( 'Grid', 'axom-ai-garima-gallery' ); ?></option>
								<option value="masonry" <?php selected( $settings['default_layout'], 'masonry' ); ?>><?php esc_html_e( 'Masonry', 'axom-ai-garima-gallery' ); ?></option>
								<option value="slider" <?php selected( $settings['default_layout'], 'slider' ); ?>><?php esc_html_e( 'Slider / Carousel', 'axom-ai-garima-gallery' ); ?></option>
							</select>
						</div>

						<div class="axom-sidebar-field">
							<label for="axom-default-columns"><?php esc_html_e( 'Default Desktop Cols', 'axom-ai-garima-gallery' ); ?></label>
							<input type="number" id="axom-default-columns" min="1" max="6" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[default_columns]" value="<?php echo esc_attr( $settings['default_columns'] ); ?>" class="axom-input" />
						</div>

						<div class="axom-sidebar-field">
							<label for="axom-default-gap"><?php esc_html_e( 'Default Gap (px)', 'axom-ai-garima-gallery' ); ?></label>
							<input type="number" id="axom-default-gap" min="0" max="60" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[default_gap]" value="<?php echo esc_attr( $settings['default_gap'] ); ?>" class="axom-input" />
						</div>

						<div class="axom-sidebar-field">
							<label for="axom-default-size"><?php esc_html_e( 'Default Image Size', 'axom-ai-garima-gallery' ); ?></label>
							<select id="axom-default-size" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[default_image_size]" class="axom-input">
								<?php foreach ( array_unique( $image_sizes ) as $size ) : ?>
									<option value="<?php echo esc_attr( $size ); ?>" <?php selected( $settings['default_image_size'], $size ); ?>>
										<?php echo esc_html( ucwords( str_replace( array( '-', '_' ), ' ', $size ) ) ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>
				</div>

				<!-- Card 2: Lightbox & Performance -->
				<div class="axom-garima-card">
					<div class="axom-card-head">
						<h2><?php esc_html_e( 'Lightbox & Performance', 'axom-ai-garima-gallery' ); ?></h2>
						<span class="axom-subtitle"><?php esc_html_e( 'Control popup lightbox behavior and image loading performance across all galleries.', 'axom-ai-garima-gallery' ); ?></span>
					</div>

					<div class="axom-toggles-grid axom-settings-toggles">
						<div class="axom-toggle-box">
							<div>
								<span class="axom-toggle-label"><?php esc_html_e( 'Enable Lightbox by Default', 'axom-ai-garima-gallery' ); ?></span>
								<small class="axom-toggle-desc"><?php esc_html_e( 'Open full-size images in the built-in responsive lightbox', 'axom-ai-garima-gallery' ); ?></small>
							</div>
							<label class="axom-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[enable_lightbox]" value="1" <?php checked( $settings['enable_lightbox'], 1 ); ?> />
								<span class="axom-slider-pill"></span>
							</label>
						</div>

						<div class="axom-toggle-box">
							<div>
								<span class="axom-toggle-label"><?php esc_html_e( 'Lightbox Captions', 'axom-ai-garima-gallery' ); ?></span>
								<small class="axom-toggle-desc"><?php esc_html_e( 'Show image title and caption inside the lightbox', 'axom-ai-garima-gallery' ); ?></small>
							</div>
							<label class="axom-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[lightbox_show_caption]" value="1" <?php checked( $settings['lightbox_show_caption'], 1 ); ?> />
								<span class="axom-slider-pill"></span>
							</label>
						</div>

						<div class="axom-toggle-box">
							<div>
								<span class="axom-toggle-label"><?php esc_html_e( 'Lightbox Counter', 'axom-ai-garima-gallery' ); ?></span>
								<small class="axom-toggle-desc"><?php esc_html_e( 'Display image index counter (e.g., 1 / 12)', 'axom-ai-garima-gallery' ); ?></small>
							</div>
							<label class="axom-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[lightbox_show_counter]" value="1" <?php checked( $settings['lightbox_show_counter'], 1 ); ?> />
								<span class="axom-slider-pill"></span>
							</label>
						</div>

						<div class="axom-toggle-box">
							<div>
								<span class="axom-toggle-label"><?php esc_html_e( 'Native Lazy Loading', 'axom-ai-garima-gallery' ); ?></span>
								<small class="axom-toggle-desc"><?php esc_html_e( 'Add loading="lazy" to gallery images for faster page loads', 'axom-ai-garima-gallery' ); ?></small>
							</div>
							<label class="axom-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[enable_lazyload]" value="1" <?php checked( $settings['enable_lazyload'], 1 ); ?> />
								<span class="axom-slider-pill"></span>
							</label>
						</div>
					</div>

					<?php
					$is_pro  = axom_garima_is_pro();
					$pro_cls = $is_pro ? '' : 'axom-pro-locked axom-pro-trigger';
					?>
					<div class="axom-pro-divider">
						<span><?php echo $is_pro ? esc_html__( 'Pro Lightbox & Protection Features (Unlocked)', 'axom-ai-garima-gallery' ) : esc_html__( 'Pro Lightbox & Protection Features', 'axom-ai-garima-gallery' ); ?></span>
					</div>

					<div class="axom-toggles-grid axom-settings-toggles">
						<div class="axom-toggle-box <?php echo esc_attr( $pro_cls ); ?>" data-feature="<?php esc_attr_e( 'Lightbox Zoom & Fullscreen', 'axom-ai-garima-gallery' ); ?>">
							<div>
								<span class="axom-toggle-label"><?php esc_html_e( 'Zoom & Fullscreen', 'axom-ai-garima-gallery' ); ?> <?php echo Axom_Garima_Admin::pro_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								<small class="axom-toggle-desc"><?php esc_html_e( 'Add zoom in/out and fullscreen buttons in lightbox', 'axom-ai-garima-gallery' ); ?></small>
							</div>
							<label class="axom-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[pro_lightbox_zoom]" value="1" <?php checked( ! empty( $settings['pro_lightbox_zoom'] ) ); ?> <?php disabled( ! $is_pro, true ); ?> />
								<span class="axom-slider-pill"></span>
							</label>
						</div>

						<div class="axom-toggle-box <?php echo esc_attr( $pro_cls ); ?>" data-feature="<?php esc_attr_e( 'Lightbox Download & Thumbnails', 'axom-ai-garima-gallery' ); ?>">
							<div>
								<span class="axom-toggle-label"><?php esc_html_e( 'Download & Thumbnail Strip', 'axom-ai-garima-gallery' ); ?> <?php echo Axom_Garima_Admin::pro_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								<small class="axom-toggle-desc"><?php esc_html_e( 'Show image download button & bottom thumbnails', 'axom-ai-garima-gallery' ); ?></small>
							</div>
							<label class="axom-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[pro_lightbox_download]" value="1" <?php checked( ! empty( $settings['pro_lightbox_download'] ) ); ?> <?php disabled( ! $is_pro, true ); ?> />
								<span class="axom-slider-pill"></span>
							</label>
						</div>

						<div class="axom-toggle-box <?php echo esc_attr( $pro_cls ); ?>" data-feature="<?php esc_attr_e( 'Mobile Touch Swipe', 'axom-ai-garima-gallery' ); ?>">
							<div>
								<span class="axom-toggle-label"><?php esc_html_e( 'Mobile Touch Swipe', 'axom-ai-garima-gallery' ); ?> <?php echo Axom_Garima_Admin::pro_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								<small class="axom-toggle-desc"><?php esc_html_e( 'Swipe left/right gestures on mobile lightbox', 'axom-ai-garima-gallery' ); ?></small>
							</div>
							<label class="axom-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[pro_lightbox_swipe]" value="1" <?php checked( ! empty( $settings['pro_lightbox_swipe'] ) ); ?> <?php disabled( ! $is_pro, true ); ?> />
								<span class="axom-slider-pill"></span>
							</label>
						</div>

						<div class="axom-toggle-box <?php echo esc_attr( $pro_cls ); ?>" data-feature="<?php esc_attr_e( 'Right-Click & Watermark Protection', 'axom-ai-garima-gallery' ); ?>">
							<div>
								<span class="axom-toggle-label"><?php esc_html_e( 'Right-Click & Watermark', 'axom-ai-garima-gallery' ); ?> <?php echo Axom_Garima_Admin::pro_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								<small class="axom-toggle-desc"><?php esc_html_e( 'Protect gallery photos from right-click saving', 'axom-ai-garima-gallery' ); ?></small>
							</div>
							<label class="axom-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[pro_right_click_protect]" value="1" <?php checked( ! empty( $settings['pro_right_click_protect'] ) ); ?> <?php disabled( ! $is_pro, true ); ?> />
								<span class="axom-slider-pill"></span>
							</label>
						</div>
					</div>
				</div>

				<!-- Card 3: Custom CSS & Database -->
				<div class="axom-garima-card">
					<div class="axom-card-head">
						<h2><?php esc_html_e( 'Custom CSS & Database', 'axom-ai-garima-gallery' ); ?></h2>
						<span class="axom-subtitle"><?php esc_html_e( 'Add custom styling and manage custom database table retention.', 'axom-ai-garima-gallery' ); ?></span>
					</div>

					<div class="axom-display-section">
						<label for="axom-custom-css" class="axom-field-label"><?php esc_html_e( 'Custom CSS', 'axom-ai-garima-gallery' ); ?></label>
						<textarea id="axom-custom-css" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[custom_css]" rows="5" class="axom-textarea" placeholder=".axom-garima-gallery .axom-garima-item { border-radius: 12px; }"><?php echo esc_textarea( $settings['custom_css'] ); ?></textarea>
						<small class="axom-toggle-desc" style="margin-top:6px;"><?php esc_html_e( 'Optional CSS applied to all Axom AI Garima Gallery containers on the frontend.', 'axom-ai-garima-gallery' ); ?></small>
					</div>

					<div class="axom-db-panel">
						<div class="axom-db-info">
							<span class="axom-field-label" style="margin-bottom:6px;"><?php esc_html_e( 'Active Custom Database Tables', 'axom-ai-garima-gallery' ); ?></span>
							<div class="axom-db-badges">
								<code><?php echo esc_html( Axom_Garima_DB::galleries_table() ); ?></code>
								<code><?php echo esc_html( Axom_Garima_DB::items_table() ); ?></code>
							</div>
						</div>

						<div class="axom-toggle-box" style="margin-top:14px;">
							<div>
								<span class="axom-toggle-label"><?php esc_html_e( 'Delete Data on Uninstall', 'axom-ai-garima-gallery' ); ?></span>
								<small class="axom-toggle-desc"><?php esc_html_e( 'Remove custom database tables and plugin settings if the plugin is deleted.', 'axom-ai-garima-gallery' ); ?></small>
							</div>
							<label class="axom-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[delete_data_on_uninstall]" value="1" <?php checked( $settings['delete_data_on_uninstall'], 1 ); ?> />
								<span class="axom-slider-pill"></span>
							</label>
						</div>

						<div class="axom-toggle-box <?php echo esc_attr( $pro_cls ); ?>" style="margin-top:12px;" data-feature="<?php esc_attr_e( 'Dedicated Elementor Widget', 'axom-ai-garima-gallery' ); ?>">
							<div>
								<span class="axom-toggle-label"><?php esc_html_e( 'Elementor Widget Integration', 'axom-ai-garima-gallery' ); ?> <?php echo Axom_Garima_Admin::pro_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								<small class="axom-toggle-desc"><?php esc_html_e( 'Drag-and-drop Garima Gallery widget inside Elementor Page Builder', 'axom-ai-garima-gallery' ); ?></small>
							</div>
							<label class="axom-switch">
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[pro_elementor_widget]" value="1" <?php checked( ! empty( $settings['pro_elementor_widget'] ) ); ?> <?php disabled( ! $is_pro, true ); ?> />
								<span class="axom-slider-pill"></span>
							</label>
						</div>
					</div>
				</div>

				<!-- Save Bar -->
				<div class="axom-garima-card axom-publish-bar">
					<div class="axom-publish-left">
						<p class="axom-hint-text" style="margin:0;"><?php esc_html_e( 'Changes take effect immediately after saving.', 'axom-ai-garima-gallery' ); ?></p>
					</div>
					<div class="axom-publish-right">
						<button type="submit" class="button button-primary axom-btn-primary axom-btn-save">
							<span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Save Settings', 'axom-ai-garima-gallery' ); ?>
						</button>
					</div>
				</div>
					</form>
				</div>

				<!-- Right Sidebar: Author & Other Plugins -->
				<aside class="axom-settings-sidebar">
					<div class="axom-garima-card axom-author-card">
						<div class="axom-author-head">
							<div class="axom-author-avatar">SK</div>
							<div>
								<h3 class="axom-author-name"><?php esc_html_e( 'Samarjit Kashyap', 'axom-ai-garima-gallery' ); ?></h3>
								<span class="axom-author-role"><?php esc_html_e( 'Founder, Axom AI · WordPress Developer', 'axom-ai-garima-gallery' ); ?></span>
							</div>
						</div>

						<p class="axom-author-bio">
							<?php esc_html_e( 'Building fast, lightweight, and secure WordPress plugins and AI-powered web tools focused on clean UI and zero bloat.', 'axom-ai-garima-gallery' ); ?>
						</p>

						<div class="axom-author-social">
							<a href="https://github.com/Samarjitkashyp" target="_blank" rel="noopener noreferrer" class="axom-social-pill">
								<span class="dashicons dashicons-admin-site-alt3"></span> GitHub
							</a>
							<a href="https://x.com/Samarjitkashyp" target="_blank" rel="noopener noreferrer" class="axom-social-pill">
								<span class="dashicons dashicons-share"></span> X / Twitter
							</a>
							<a href="https://aiaxom.co.in/" target="_blank" rel="noopener noreferrer" class="axom-social-pill">
								<span class="dashicons dashicons-admin-links"></span> Website
							</a>
						</div>
					</div>

					<div class="axom-garima-card axom-other-plugins-card">
						<div class="axom-card-head" style="margin-bottom:12px;padding-bottom:10px;">
							<h2><?php esc_html_e( 'Other Plugins & Projects', 'axom-ai-garima-gallery' ); ?></h2>
							<span class="axom-subtitle"><?php esc_html_e( 'More tools crafted by Axom AI', 'axom-ai-garima-gallery' ); ?></span>
						</div>

						<div class="axom-plugin-list">
							<a href="https://github.com/Samarjitkashyp/axom-ai-garima-gallery" target="_blank" rel="noopener noreferrer" class="axom-plugin-item">
								<span class="axom-plugin-icon"><span class="dashicons dashicons-format-gallery"></span></span>
								<div class="axom-plugin-info">
									<strong><?php esc_html_e( 'Axom AI Garima Gallery', 'axom-ai-garima-gallery' ); ?></strong>
									<small><?php esc_html_e( 'Open-source responsive gallery plugin on GitHub', 'axom-ai-garima-gallery' ); ?></small>
								</div>
								<span class="dashicons dashicons-external axom-plugin-ext"></span>
							</a>

							<a href="https://github.com/Samarjitkashyp/axom-ai-garima-gallery-premium" target="_blank" rel="noopener noreferrer" class="axom-plugin-item">
								<span class="axom-plugin-icon axom-plugin-icon-pro"><span class="dashicons dashicons-star-filled"></span></span>
								<div class="axom-plugin-info">
									<strong><?php esc_html_e( 'Axom AI Garima Premium', 'axom-ai-garima-gallery' ); ?></strong>
									<small><?php esc_html_e( 'Video galleries, clone, JSON backup & Elementor', 'axom-ai-garima-gallery' ); ?></small>
								</div>
								<span class="dashicons dashicons-external axom-plugin-ext"></span>
							</a>

							<a href="https://profiles.wordpress.org/samarjitkashyps/" target="_blank" rel="noopener noreferrer" class="axom-plugin-item">
								<span class="axom-plugin-icon axom-plugin-icon-alt"><span class="dashicons dashicons-admin-tools"></span></span>
								<div class="axom-plugin-info">
									<strong><?php esc_html_e( 'More WordPress Tools', 'axom-ai-garima-gallery' ); ?></strong>
									<small><?php esc_html_e( 'Explore repositories & updates on GitHub', 'axom-ai-garima-gallery' ); ?></small>
								</div>
								<span class="dashicons dashicons-external axom-plugin-ext"></span>
							</a>
						</div>
					</div>
				</aside>
			</div>
		</div>
		<?php
	}
}
