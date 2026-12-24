<?php
/**
 * Plugin Name: Axom AI Garima Gallery
 * Plugin URI:  https://axomai.com/garima-gallery
 * Description: Professional responsive image gallery plugin with Grid, Masonry & Slider layouts, built-in Lightbox, custom database tables, Classic Editor & Gutenberg block support, and dedicated settings.
 * Version:     1.1.3
 * Author:      Axom AI
 * Text Domain: axom-ai-garima-gallery
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Axom_AI_Garima_Gallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AXOM_GARIMA_VERSION', '1.1.3' );
define( 'AXOM_GARIMA_DB_VERSION', '1.0.0' );
define( 'AXOM_GARIMA_FILE', __FILE__ );
define( 'AXOM_GARIMA_DIR', plugin_dir_path( __FILE__ ) );
define( 'AXOM_GARIMA_URL', plugin_dir_url( __FILE__ ) );

if ( ! function_exists( 'axom_garima_is_pro' ) ) {
	/**
	 * Check whether Axom AI Garima Premium is active.
	 *
	 * @return bool
	 */
	function axom_garima_is_pro() {
		return (bool) apply_filters( 'axom_garima_is_pro', false );
	}
}

require_once AXOM_GARIMA_DIR . 'includes/class-axom-garima-db.php';
require_once AXOM_GARIMA_DIR . 'includes/class-axom-garima-settings.php';
require_once AXOM_GARIMA_DIR . 'includes/class-axom-garima-admin.php';
require_once AXOM_GARIMA_DIR . 'includes/class-axom-garima-shortcode.php';
require_once AXOM_GARIMA_DIR . 'includes/class-axom-garima-gutenberg.php';

/**
 * Main plugin class.
 */
final class Axom_Garima_Gallery {

	/**
	 * Singleton instance.
	 *
	 * @var Axom_Garima_Gallery|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return Axom_Garima_Gallery
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'plugins_loaded', array( 'Axom_Garima_DB', 'maybe_upgrade' ) );

		Axom_Garima_Settings::init();
		Axom_Garima_Admin::init();
		Axom_Garima_Shortcode::init();
		Axom_Garima_Gutenberg::init();
	}

	/**
	 * Load plugin translations.
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'axom-ai-garima-gallery',
			false,
			dirname( plugin_basename( __FILE__ ) ) . '/languages'
		);
	}
}

register_activation_hook( __FILE__, array( 'Axom_Garima_DB', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Axom_Garima_DB', 'deactivate' ) );

Axom_Garima_Gallery::instance();
