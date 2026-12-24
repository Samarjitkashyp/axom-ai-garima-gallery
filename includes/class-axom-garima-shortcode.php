<?php
/**
 * Shortcode & Frontend Renderer for Axom AI Garima Gallery.
 *
 * @package Axom_AI_Garima_Gallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Axom_Garima_Shortcode {

	/**
	 * Initialize hooks.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'register_assets' ) );
		add_shortcode( 'axom_garima_gallery', array( __CLASS__, 'render_gallery' ) );
	}

	/**
	 * Register frontend CSS & JS (enqueued only when gallery is rendered).
	 */
	public static function register_assets() {
		wp_register_style(
			'axom-garima-frontend',
			AXOM_GARIMA_URL . 'assets/css/frontend.css',
			array(),
			AXOM_GARIMA_VERSION
		);

		wp_register_script(
			'axom-garima-frontend',
			AXOM_GARIMA_URL . 'assets/js/frontend.js',
			array(),
			AXOM_GARIMA_VERSION,
			true
		);

		$settings = Axom_Garima_Settings::get_all();
		if ( ! empty( $settings['custom_css'] ) ) {
			wp_add_inline_style( 'axom-garima-frontend', $settings['custom_css'] );
		}

		wp_localize_script(
			'axom-garima-frontend',
			'AxomGarimaConfig',
			array(
				'showCaption' => ! empty( $settings['lightbox_show_caption'] ) ? 1 : 0,
				'showCounter' => ! empty( $settings['lightbox_show_counter'] ) ? 1 : 0,
			)
		);
	}

	/**
	 * Render gallery shortcode.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_gallery( $atts ) {
		$atts = shortcode_atts(
			array(
				'id' => 0,
			),
			$atts,
			'axom_garima_gallery'
		);

		$gallery_id = absint( $atts['id'] );
		if ( ! $gallery_id ) {
			return '';
		}

		$gallery = Axom_Garima_DB::get_gallery( $gallery_id );
		if ( ! $gallery ) {
			return '';
		}

		$items = Axom_Garima_DB::get_gallery_items( $gallery_id );
		if ( empty( $items ) ) {
			return '';
		}

		wp_enqueue_style( 'axom-garima-frontend' );
		wp_enqueue_script( 'axom-garima-frontend' );

		$settings    = Axom_Garima_Settings::get_all();
		$is_lazy     = ! empty( $settings['enable_lazyload'] );
		$layout      = $gallery->layout;
		$effect      = $gallery->hover_effect;
		$is_lightbox = ! empty( $gallery->enable_lightbox );
		$show_cap    = ! empty( $gallery->show_caption );

		$extra_settings = ! empty( $gallery->settings ) ? json_decode( $gallery->settings, true ) : array();
		if ( ! is_array( $extra_settings ) ) {
			$extra_settings = array();
		}
		$slider_width = ! empty( $extra_settings['slider_width'] ) ? trim( $extra_settings['slider_width'] ) : '100%';
		if ( is_numeric( $slider_width ) ) {
			$slider_width .= 'px';
		}

		$slider_height_mode = ( isset( $extra_settings['slider_height_mode'] ) && 'custom' === $extra_settings['slider_height_mode'] ) ? 'custom' : 'default';
		if ( 'custom' === $slider_height_mode && ! empty( $extra_settings['slider_height'] ) ) {
			$h_num         = min( 600, max( 200, absint( $extra_settings['slider_height'] ) ) );
			$slider_height = $h_num . 'px';
		} else {
			$slider_height = '400px';
		}

		$slider_arrow_color = ! empty( $extra_settings['slider_arrow_color'] ) ? sanitize_hex_color( $extra_settings['slider_arrow_color'] ) : '#ffffff';
		$slider_arrow_bg    = ! empty( $extra_settings['slider_arrow_bg'] ) ? sanitize_hex_color( $extra_settings['slider_arrow_bg'] ) : '#111827';
		if ( ! $slider_arrow_color ) {
			$slider_arrow_color = '#ffffff';
		}
		if ( ! $slider_arrow_bg ) {
			$slider_arrow_bg = '#111827';
		}

		$inline_vars = sprintf(
			'--axom-cols-desktop:%d;--axom-cols-tablet:%d;--axom-cols-mobile:%d;--axom-gap:%dpx;--axom-slider-width:%s;--axom-slider-height:%s;--axom-slider-arrow-color:%s;--axom-slider-arrow-bg:%s;',
			absint( $gallery->columns_desktop ),
			absint( $gallery->columns_tablet ),
			absint( $gallery->columns_mobile ),
			absint( $gallery->gap ),
			esc_attr( $slider_width ),
			esc_attr( $slider_height ),
			esc_attr( $slider_arrow_color ),
			esc_attr( $slider_arrow_bg )
		);
		$inline_vars = apply_filters( 'axom_garima_shortcode_inline_vars', $inline_vars, $gallery, $extra_settings );
		$extra_attrs = apply_filters( 'axom_garima_shortcode_wrapper_attrs', '', $gallery, $extra_settings );

		ob_start();
		?>
		<div class="axom-garima-gallery axom-layout-<?php echo esc_attr( $layout ); ?> axom-effect-<?php echo esc_attr( $effect ); ?>"
			id="axom-garima-<?php echo esc_attr( $gallery_id ); ?>"
			style="<?php echo esc_attr( $inline_vars ); ?>"
			data-lightbox="<?php echo $is_lightbox ? '1' : '0'; ?>" <?php echo wp_kses_data( $extra_attrs ); ?>>

			<?php if ( 'slider' === $gallery->layout ) : ?>
				<button type="button" class="axom-slider-btn axom-slider-prev" aria-label="<?php esc_attr_e( 'Previous', 'axom-ai-garima-gallery' ); ?>">&#10094;</button>
				<div class="axom-slider-track">
			<?php endif; ?>

			<?php foreach ( $items as $item ) :
				$img_src  = wp_get_attachment_image_url( $item->attachment_id, $gallery->image_size );
				$full_src = wp_get_attachment_image_url( $item->attachment_id, 'full' );
				if ( ! $img_src ) {
					continue;
				}
				$alt      = ! empty( $item->alt_text ) ? $item->alt_text : $item->title;
				$caption  = $item->caption;
				$is_video = ! empty( $item->custom_link ) && ( false !== strpos( $item->custom_link, 'youtube.com' ) || false !== strpos( $item->custom_link, 'youtu.be' ) || false !== strpos( $item->custom_link, 'vimeo.com' ) || preg_match( '/\.(mp4|webm|ogg)(\?.*)?$/i', $item->custom_link ) );
				?>
				<figure class="axom-garima-item">
					<?php if ( $is_video ) : ?>
						<a href="javascript:void(0);"
							class="axom-garima-link axom-video-trigger"
							data-title="<?php echo esc_attr( $item->title ); ?>"
							data-caption="<?php echo esc_attr( wp_strip_all_tags( $caption ) ); ?>"
							data-video-url="<?php echo esc_url( $item->custom_link ); ?>">
							<img src="<?php echo esc_url( $img_src ); ?>" alt="<?php echo esc_attr( $alt ); ?>" <?php if ( $is_lazy ) : ?>loading="lazy"<?php endif; ?> />
						</a>
					<?php elseif ( $is_lightbox && $full_src ) : ?>
						<a href="<?php echo esc_url( $full_src ); ?>"
							class="axom-garima-link axom-lightbox-trigger"
							data-title="<?php echo esc_attr( $item->title ); ?>"
							data-caption="<?php echo esc_attr( wp_strip_all_tags( $caption ) ); ?>">
							<img src="<?php echo esc_url( $img_src ); ?>" alt="<?php echo esc_attr( $alt ); ?>" <?php if ( $is_lazy ) : ?>loading="lazy"<?php endif; ?> />
						</a>
					<?php elseif ( ! empty( $item->custom_link ) ) : ?>
						<a href="<?php echo esc_url( $item->custom_link ); ?>" class="axom-garima-link" target="_blank" rel="noopener noreferrer">
							<img src="<?php echo esc_url( $img_src ); ?>" alt="<?php echo esc_attr( $alt ); ?>" <?php if ( $is_lazy ) : ?>loading="lazy"<?php endif; ?> />
						</a>
					<?php else : ?>
						<div class="axom-garima-link">
							<img src="<?php echo esc_url( $img_src ); ?>" alt="<?php echo esc_attr( $alt ); ?>" <?php if ( $is_lazy ) : ?>loading="lazy"<?php endif; ?> />
						</div>
					<?php endif; ?>

					<?php if ( $show_cap && ! empty( $caption ) ) : ?>
						<figcaption class="axom-garima-caption">
							<span class="axom-garima-desc"><?php echo wp_kses_post( $caption ); ?></span>
						</figcaption>
					<?php endif; ?>
				</figure>
			<?php endforeach; ?>

			<?php if ( 'slider' === $gallery->layout ) : ?>
				</div>
				<button type="button" class="axom-slider-btn axom-slider-next" aria-label="<?php esc_attr_e( 'Next', 'axom-ai-garima-gallery' ); ?>">&#10095;</button>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}
}
