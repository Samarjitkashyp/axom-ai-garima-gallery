<?php
/**
 * Gutenberg Block Support for Axom AI Garima Gallery.
 *
 * @package Axom_AI_Garima_Gallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Axom_Garima_Gutenberg {

	/**
	 * Initialize hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_block' ) );
	}

	/**
	 * Register Gutenberg block type.
	 */
	public static function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'axom-garima-gutenberg-block',
			AXOM_GARIMA_URL . 'assets/js/gutenberg-block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
			AXOM_GARIMA_VERSION,
			true
		);

		$galleries = Axom_Garima_DB::get_galleries();
		$options   = array(
			array(
				'label' => __( '— Select a Gallery —', 'axom-ai-garima-gallery' ),
				'value' => 0,
			),
		);

		foreach ( $galleries as $g ) {
			$options[] = array(
				'label' => sprintf( '#%d — %s (%s)', $g->id, $g->title, ucfirst( $g->layout ) ),
				'value' => (int) $g->id,
			);
		}

		wp_localize_script(
			'axom-garima-gutenberg-block',
			'AxomGarimaBlockData',
			array(
				'galleries' => $options,
				'createUrl' => admin_url( 'admin.php?page=axom-garima-gallery-edit' ),
			)
		);

		register_block_type(
			'axom-ai-garima-gallery/gallery',
			array(
				'api_version'     => 2,
				'editor_script'   => 'axom-garima-gutenberg-block',
				'editor_style'    => 'axom-garima-frontend',
				'render_callback' => array( __CLASS__, 'render_block' ),
				'attributes'      => array(
					'galleryId' => array(
						'type'    => 'integer',
						'default' => 0,
					),
				),
			)
		);
	}

	/**
	 * Server-side render callback for Gutenberg block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_block( $attributes ) {
		$gallery_id = isset( $attributes['galleryId'] ) ? absint( $attributes['galleryId'] ) : 0;

		if ( ! $gallery_id ) {
			if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
				return '<div style="padding:24px;border:2px dashed #ccc;text-align:center;border-radius:6px;background:#fafafa;">' .
					'<strong>' . esc_html__( 'Axom AI Garima Gallery', 'axom-ai-garima-gallery' ) . '</strong><br/>' .
					esc_html__( 'Please select a gallery from the Block Settings sidebar on the right.', 'axom-ai-garima-gallery' ) .
				'</div>';
			}
			return '';
		}

		return Axom_Garima_Shortcode::render_gallery( array( 'id' => $gallery_id ) );
	}
}
