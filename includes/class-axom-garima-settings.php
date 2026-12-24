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

		return array(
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
					<h1><?php esc_html_e( 'Axom AI Garima Gallery — Settings', 'axom-ai-garima-gallery' ); ?></h1>
					<p class="description"><?php esc_html_e( 'Configure global defaults, lightbox behavior, performance options, and database settings.', 'axom-ai-garima-gallery' ); ?></p>
				</div>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=axom-garima-gallery' ) ); ?>" class="button button-secondary">
					<?php esc_html_e( 'Back to All Galleries', 'axom-ai-garima-gallery' ); ?>
				</a>
			</div>

			<?php settings_errors(); ?>

			<form method="post" action="options.php" class="axom-garima-settings-form">
				<?php settings_fields( 'axom_garima_settings_group' ); ?>

				<div class="axom-garima-card">
					<h2><?php esc_html_e( 'Default Gallery Settings', 'axom-ai-garima-gallery' ); ?></h2>
					<table class="form-table">
						<tr>
							<th scope="row"><label for="axom-default-layout"><?php esc_html_e( 'Default Layout', 'axom-ai-garima-gallery' ); ?></label></th>
							<td>
								<select id="axom-default-layout" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[default_layout]" class="axom-input" style="max-width:260px;">
									<option value="grid" <?php selected( $settings['default_layout'], 'grid' ); ?>><?php esc_html_e( 'Grid', 'axom-ai-garima-gallery' ); ?></option>
									<option value="masonry" <?php selected( $settings['default_layout'], 'masonry' ); ?>><?php esc_html_e( 'Masonry', 'axom-ai-garima-gallery' ); ?></option>
									<option value="slider" <?php selected( $settings['default_layout'], 'slider' ); ?>><?php esc_html_e( 'Slider / Carousel', 'axom-ai-garima-gallery' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="axom-default-columns"><?php esc_html_e( 'Default Desktop Columns', 'axom-ai-garima-gallery' ); ?></label></th>
							<td>
								<input type="number" id="axom-default-columns" min="1" max="6" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[default_columns]" value="<?php echo esc_attr( $settings['default_columns'] ); ?>" class="small-text" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="axom-default-gap"><?php esc_html_e( 'Default Image Gap (px)', 'axom-ai-garima-gallery' ); ?></label></th>
							<td>
								<input type="number" id="axom-default-gap" min="0" max="60" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[default_gap]" value="<?php echo esc_attr( $settings['default_gap'] ); ?>" class="small-text" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="axom-default-size"><?php esc_html_e( 'Default Image Size', 'axom-ai-garima-gallery' ); ?></label></th>
							<td>
								<select id="axom-default-size" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[default_image_size]" class="axom-input" style="max-width:260px;">
									<?php foreach ( array_unique( $image_sizes ) as $size ) : ?>
										<option value="<?php echo esc_attr( $size ); ?>" <?php selected( $settings['default_image_size'], $size ); ?>>
											<?php echo esc_html( ucwords( str_replace( array( '-', '_' ), ' ', $size ) ) ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
					</table>
				</div>

				<div class="axom-garima-card">
					<h2><?php esc_html_e( 'Lightbox & Performance', 'axom-ai-garima-gallery' ); ?></h2>
					<table class="form-table">
						<tr>
							<th scope="row"><?php esc_html_e( 'Enable Lightbox by Default', 'axom-ai-garima-gallery' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[enable_lightbox]" value="1" <?php checked( $settings['enable_lightbox'], 1 ); ?> />
									<?php esc_html_e( 'Open full-size images in the responsive built-in lightbox.', 'axom-ai-garima-gallery' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Lightbox Captions', 'axom-ai-garima-gallery' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[lightbox_show_caption]" value="1" <?php checked( $settings['lightbox_show_caption'], 1 ); ?> />
									<?php esc_html_e( 'Show image title and caption inside the lightbox.', 'axom-ai-garima-gallery' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Lightbox Counter', 'axom-ai-garima-gallery' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[lightbox_show_counter]" value="1" <?php checked( $settings['lightbox_show_counter'], 1 ); ?> />
									<?php esc_html_e( 'Display image index counter (e.g., 1 / 12).', 'axom-ai-garima-gallery' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Native Lazy Loading', 'axom-ai-garima-gallery' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[enable_lazyload]" value="1" <?php checked( $settings['enable_lazyload'], 1 ); ?> />
									<?php esc_html_e( 'Add loading="lazy" to gallery images for faster page loads.', 'axom-ai-garima-gallery' ); ?>
								</label>
							</td>
						</tr>
					</table>
				</div>

				<div class="axom-garima-card">
					<h2><?php esc_html_e( 'Custom CSS & Database', 'axom-ai-garima-gallery' ); ?></h2>
					<table class="form-table">
						<tr>
							<th scope="row"><label for="axom-custom-css"><?php esc_html_e( 'Custom CSS', 'axom-ai-garima-gallery' ); ?></label></th>
							<td>
								<textarea id="axom-custom-css" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[custom_css]" rows="6" class="large-text code"><?php echo esc_textarea( $settings['custom_css'] ); ?></textarea>
								<p class="description"><?php esc_html_e( 'Optional CSS applied to all Axom AI Garima Gallery containers.', 'axom-ai-garima-gallery' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Database Tables', 'axom-ai-garima-gallery' ); ?></th>
							<td>
								<p><code><?php echo esc_html( Axom_Garima_DB::galleries_table() ); ?></code> &amp; <code><?php echo esc_html( Axom_Garima_DB::items_table() ); ?></code></p>
								<label style="display:inline-block;margin-top:8px;">
									<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[delete_data_on_uninstall]" value="1" <?php checked( $settings['delete_data_on_uninstall'], 1 ); ?> />
									<?php esc_html_e( 'Remove custom database tables and settings if plugin is deleted.', 'axom-ai-garima-gallery' ); ?>
								</label>
							</td>
						</tr>
					</table>
				</div>

				<?php submit_button( __( 'Save Settings', 'axom-ai-garima-gallery' ) ); ?>
			</form>
		</div>
		<?php
	}
}
