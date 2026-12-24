<?php
/**
 * Database handler for Axom AI Garima Gallery.
 *
 * Creates and manages custom database tables:
 * - {$wpdb->prefix}axom_garima_galleries
 * - {$wpdb->prefix}axom_garima_gallery_items
 *
 * @package Axom_AI_Garima_Gallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Axom_Garima_DB {

	/**
	 * Galleries table name (without prefix).
	 */
	const GALLERIES_TABLE = 'axom_garima_galleries';

	/**
	 * Gallery items table name (without prefix).
	 */
	const ITEMS_TABLE = 'axom_garima_gallery_items';

	/**
	 * Get full galleries table name.
	 *
	 * @return string
	 */
	public static function galleries_table() {
		global $wpdb;
		return $wpdb->prefix . self::GALLERIES_TABLE;
	}

	/**
	 * Get full gallery items table name.
	 *
	 * @return string
	 */
	public static function items_table() {
		global $wpdb;
		return $wpdb->prefix . self::ITEMS_TABLE;
	}

	/**
	 * Plugin activation: create custom database tables and default options.
	 */
	public static function activate() {
		self::create_tables();
		update_option( 'axom_garima_db_version', AXOM_GARIMA_DB_VERSION );

		if ( false === get_option( 'axom_garima_settings' ) ) {
			update_option( 'axom_garima_settings', Axom_Garima_Settings::get_defaults() );
		}
	}

	/**
	 * Plugin deactivation hook.
	 */
	public static function deactivate() {
		// Intentionally keep data on deactivation; cleanup happens on uninstall if enabled.
	}

	/**
	 * Upgrade database tables if version changed.
	 */
	public static function maybe_upgrade() {
		$installed_ver = get_option( 'axom_garima_db_version' );
		if ( AXOM_GARIMA_DB_VERSION !== $installed_ver ) {
			self::create_tables();
			update_option( 'axom_garima_db_version', AXOM_GARIMA_DB_VERSION );
		}
	}

	/**
	 * Create custom tables using dbDelta.
	 */
	public static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$galleries_table = self::galleries_table();
		$items_table     = self::items_table();

		$sql_galleries = "CREATE TABLE {$galleries_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			title varchar(255) NOT NULL DEFAULT '',
			layout varchar(50) NOT NULL DEFAULT 'grid',
			columns_desktop tinyint(2) unsigned NOT NULL DEFAULT 3,
			columns_tablet tinyint(2) unsigned NOT NULL DEFAULT 2,
			columns_mobile tinyint(2) unsigned NOT NULL DEFAULT 1,
			gap smallint(4) unsigned NOT NULL DEFAULT 16,
			image_size varchar(64) NOT NULL DEFAULT 'large',
			enable_lightbox tinyint(1) NOT NULL DEFAULT 1,
			show_caption tinyint(1) NOT NULL DEFAULT 1,
			hover_effect varchar(32) NOT NULL DEFAULT 'zoom',
			settings longtext NULL,
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY layout (layout)
		) {$charset_collate};";

		$sql_items = "CREATE TABLE {$items_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			gallery_id bigint(20) unsigned NOT NULL,
			attachment_id bigint(20) unsigned NOT NULL,
			title varchar(255) NOT NULL DEFAULT '',
			caption text NULL,
			alt_text varchar(255) NOT NULL DEFAULT '',
			custom_link varchar(500) NOT NULL DEFAULT '',
			sort_order int(11) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY gallery_id (gallery_id),
			KEY sort_order (sort_order)
		) {$charset_collate};";

		dbDelta( $sql_galleries );
		dbDelta( $sql_items );
	}

	/**
	 * Get all galleries with item counts.
	 *
	 * @return array
	 */
	public static function get_galleries() {
		global $wpdb;
		$g_table = self::galleries_table();
		$i_table = self::items_table();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$results = $wpdb->get_results(
			"SELECT g.*, COUNT(i.id) AS item_count,
			 (SELECT i2.attachment_id FROM {$i_table} AS i2 WHERE i2.gallery_id = g.id ORDER BY i2.sort_order ASC, i2.id ASC LIMIT 1) AS cover_attachment_id
			 FROM {$g_table} AS g
			 LEFT JOIN {$i_table} AS i ON g.id = i.gallery_id
			 GROUP BY g.id
			 ORDER BY g.id DESC"
		);

		return is_array( $results ) ? $results : array();
	}

	/**
	 * Query galleries with search, layout filter, and pagination for AJAX table.
	 *
	 * @param array $args Query arguments.
	 * @return array
	 */
	public static function query_galleries( $args = array() ) {
		global $wpdb;
		$g_table = self::galleries_table();
		$i_table = self::items_table();

		$search   = isset( $args['search'] ) ? sanitize_text_field( $args['search'] ) : '';
		$layout   = isset( $args['layout'] ) ? sanitize_key( $args['layout'] ) : '';
		$page     = isset( $args['page'] ) ? max( 1, absint( $args['page'] ) ) : 1;
		$per_page = isset( $args['per_page'] ) ? min( 50, max( 1, absint( $args['per_page'] ) ) ) : 10;

		$where  = array( '1=1' );
		$params = array();

		if ( '' !== $search ) {
			$where[]  = 'g.title LIKE %s';
			$params[] = '%' . $wpdb->esc_like( $search ) . '%';
		}

		if ( in_array( $layout, array( 'grid', 'masonry', 'slider' ), true ) ) {
			$where[]  = 'g.layout = %s';
			$params[] = $layout;
		}

		$where_sql = implode( ' AND ', $where );

		$count_sql = "SELECT COUNT(*) FROM {$g_table} AS g WHERE {$where_sql}";
		if ( ! empty( $params ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$total = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) );
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$total = (int) $wpdb->get_var( $count_sql );
		}

		$total_pages = max( 1, (int) ceil( $total / $per_page ) );
		if ( $page > $total_pages ) {
			$page = $total_pages;
		}
		$offset = ( $page - 1 ) * $per_page;

		$data_sql = "SELECT g.*, COUNT(i.id) AS item_count,
			(SELECT i2.attachment_id FROM {$i_table} AS i2 WHERE i2.gallery_id = g.id ORDER BY i2.sort_order ASC, i2.id ASC LIMIT 1) AS cover_attachment_id
			FROM {$g_table} AS g
			LEFT JOIN {$i_table} AS i ON g.id = i.gallery_id
			WHERE {$where_sql}
			GROUP BY g.id
			ORDER BY g.id DESC
			LIMIT %d OFFSET %d";

		$query_params = array_merge( $params, array( $per_page, $offset ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$items = $wpdb->get_results( $wpdb->prepare( $data_sql, $query_params ) );

		// Global stats.
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total_galleries = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$g_table}" );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total_images    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$i_table}" );

		return array(
			'items'           => is_array( $items ) ? $items : array(),
			'total'           => $total,
			'page'            => $page,
			'per_page'        => $per_page,
			'total_pages'     => $total_pages,
			'total_galleries' => $total_galleries,
			'total_images'    => $total_images,
		);
	}

	/**
	 * Get single gallery by ID.
	 *
	 * @param int $gallery_id Gallery ID.
	 * @return object|null
	 */
	public static function get_gallery( $gallery_id ) {
		global $wpdb;
		$g_table = self::galleries_table();

		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$g_table} WHERE id = %d",
				absint( $gallery_id )
			)
		);
	}

	/**
	 * Get items for a gallery ordered by sort_order.
	 *
	 * @param int $gallery_id Gallery ID.
	 * @return array
	 */
	public static function get_gallery_items( $gallery_id ) {
		global $wpdb;
		$i_table = self::items_table();

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$i_table} WHERE gallery_id = %d ORDER BY sort_order ASC, id ASC",
				absint( $gallery_id )
			)
		);

		return is_array( $results ) ? $results : array();
	}

	/**
	 * Query galleries with search, layout filter, and pagination for AJAX table.
	 *
	 * @param array $args Query arguments.
	 * @return array
	 */
	public static function query_galleries( $args = array() ) {
		global $wpdb;
		$g_table = self::galleries_table();
		$i_table = self::items_table();

		$search   = isset( $args['search'] ) ? sanitize_text_field( $args['search'] ) : '';
		$layout   = isset( $args['layout'] ) ? sanitize_key( $args['layout'] ) : '';
		$page     = isset( $args['page'] ) ? max( 1, absint( $args['page'] ) ) : 1;
		$per_page = isset( $args['per_page'] ) ? min( 50, max( 1, absint( $args['per_page'] ) ) ) : 10;

		$where  = array( '1=1' );
		$params = array();

		if ( '' !== $search ) {
			$where[]  = 'g.title LIKE %s';
			$params[] = '%' . $wpdb->esc_like( $search ) . '%';
		}

		if ( in_array( $layout, array( 'grid', 'masonry', 'slider' ), true ) ) {
			$where[]  = 'g.layout = %s';
			$params[] = $layout;
		}

		$where_sql = implode( ' AND ', $where );

		$count_sql = "SELECT COUNT(*) FROM {$g_table} AS g WHERE {$where_sql}";
		if ( ! empty( $params ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$total = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) );
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$total = (int) $wpdb->get_var( $count_sql );
		}

		$total_pages = max( 1, (int) ceil( $total / $per_page ) );
		if ( $page > $total_pages ) {
			$page = $total_pages;
		}
		$offset = ( $page - 1 ) * $per_page;

		$data_sql = "SELECT g.*, COUNT(i.id) AS item_count,
			(SELECT i2.attachment_id FROM {$i_table} AS i2 WHERE i2.gallery_id = g.id ORDER BY i2.sort_order ASC, i2.id ASC LIMIT 1) AS cover_attachment_id
			FROM {$g_table} AS g
			LEFT JOIN {$i_table} AS i ON g.id = i.gallery_id
			WHERE {$where_sql}
			GROUP BY g.id
			ORDER BY g.id DESC
			LIMIT %d OFFSET %d";

		$query_params = array_merge( $params, array( $per_page, $offset ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$items = $wpdb->get_results( $wpdb->prepare( $data_sql, $query_params ) );

		// Global stats.
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total_galleries = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$g_table}" );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total_images    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$i_table}" );

		return array(
			'items'           => is_array( $items ) ? $items : array(),
			'total'           => $total,
			'page'            => $page,
			'per_page'        => $per_page,
			'total_pages'     => $total_pages,
			'total_galleries' => $total_galleries,
			'total_images'    => $total_images,
		);
	}

	/**
	 * Insert or update a gallery and its items.
	 *
	 * @param array $data  Gallery fields.
	 * @param array $items Array of item arrays.
	 * @return int|false Gallery ID on success, false on failure.
	 */
	public static function save_gallery( $data, $items = array() ) {
		global $wpdb;

		$g_table    = self::galleries_table();
		$i_table    = self::items_table();
		$gallery_id = ! empty( $data['id'] ) ? absint( $data['id'] ) : 0;
		$now        = current_time( 'mysql' );

		$allowed_layouts = array( 'grid', 'masonry', 'slider' );
		$allowed_effects = array( 'none', 'zoom', 'fade', 'lift' );

		$extra_settings = array(
			'slider_width'       => '100%',
			'slider_height_mode' => 'default',
			'slider_height'      => '400px',
			'slider_arrow_color' => '#ffffff',
			'slider_arrow_bg'    => '#111827',
		);
		if ( isset( $data['settings'] ) && is_array( $data['settings'] ) ) {
			if ( ! empty( $data['settings']['slider_width'] ) ) {
				$extra_settings['slider_width'] = sanitize_text_field( $data['settings']['slider_width'] );
			}
			$h_mode = ( isset( $data['settings']['slider_height_mode'] ) && 'custom' === $data['settings']['slider_height_mode'] ) ? 'custom' : 'default';
			$extra_settings['slider_height_mode'] = $h_mode;

			if ( 'custom' === $h_mode && isset( $data['settings']['slider_height'] ) ) {
				$h_num = absint( $data['settings']['slider_height'] );
				$h_num = min( 600, max( 200, $h_num ) );
				$extra_settings['slider_height'] = $h_num . 'px';
			} else {
				$extra_settings['slider_height'] = '400px';
			}

			if ( ! empty( $data['settings']['slider_arrow_color'] ) ) {
				$arrow_color = sanitize_hex_color( $data['settings']['slider_arrow_color'] );
				if ( $arrow_color ) {
					$extra_settings['slider_arrow_color'] = $arrow_color;
				}
			}
			if ( ! empty( $data['settings']['slider_arrow_bg'] ) ) {
				$arrow_bg = sanitize_hex_color( $data['settings']['slider_arrow_bg'] );
				if ( $arrow_bg ) {
					$extra_settings['slider_arrow_bg'] = $arrow_bg;
				}
			}
		}

		$record = array(
			'title'           => isset( $data['title'] ) ? sanitize_text_field( $data['title'] ) : __( 'Untitled Gallery', 'axom-ai-garima-gallery' ),
			'layout'          => ( isset( $data['layout'] ) && in_array( $data['layout'], $allowed_layouts, true ) ) ? $data['layout'] : 'grid',
			'columns_desktop' => isset( $data['columns_desktop'] ) ? min( 6, max( 1, absint( $data['columns_desktop'] ) ) ) : 3,
			'columns_tablet'  => isset( $data['columns_tablet'] ) ? min( 4, max( 1, absint( $data['columns_tablet'] ) ) ) : 2,
			'columns_mobile'  => isset( $data['columns_mobile'] ) ? min( 2, max( 1, absint( $data['columns_mobile'] ) ) ) : 1,
			'gap'             => isset( $data['gap'] ) ? min( 60, absint( $data['gap'] ) ) : 16,
			'image_size'      => isset( $data['image_size'] ) ? sanitize_key( $data['image_size'] ) : 'large',
			'enable_lightbox' => ! empty( $data['enable_lightbox'] ) ? 1 : 0,
			'show_caption'    => ! empty( $data['show_caption'] ) ? 1 : 0,
			'hover_effect'    => ( isset( $data['hover_effect'] ) && in_array( $data['hover_effect'], $allowed_effects, true ) ) ? $data['hover_effect'] : 'zoom',
			'settings'        => wp_json_encode( $extra_settings ),
			'updated_at'      => $now,
		);

		$formats = array( '%s', '%s', '%d', '%d', '%d', '%d', '%s', '%d', '%d', '%s', '%s', '%s' );

		if ( $gallery_id > 0 ) {
			$updated = $wpdb->update(
				$g_table,
				$record,
				array( 'id' => $gallery_id ),
				$formats,
				array( '%d' )
			);
			if ( false === $updated ) {
				return false;
			}
		} else {
			$record['created_by'] = get_current_user_id();
			$record['created_at'] = $now;
			$formats[]            = '%d';
			$formats[]            = '%s';

			$inserted = $wpdb->insert( $g_table, $record, $formats );
			if ( false === $inserted ) {
				return false;
			}
			$gallery_id = (int) $wpdb->insert_id;
		}

		// Replace gallery items in order.
		$wpdb->delete( $i_table, array( 'gallery_id' => $gallery_id ), array( '%d' ) );

		if ( is_array( $items ) && ! empty( $items ) ) {
			$order = 0;
			foreach ( $items as $item ) {
				$attachment_id = isset( $item['attachment_id'] ) ? absint( $item['attachment_id'] ) : 0;
				if ( $attachment_id <= 0 ) {
					continue;
				}
				$wpdb->insert(
					$i_table,
					array(
						'gallery_id'    => $gallery_id,
						'attachment_id' => $attachment_id,
						'title'         => isset( $item['title'] ) ? sanitize_text_field( $item['title'] ) : '',
						'caption'       => isset( $item['caption'] ) ? wp_kses_post( $item['caption'] ) : '',
						'alt_text'      => isset( $item['alt_text'] ) ? sanitize_text_field( $item['alt_text'] ) : '',
						'custom_link'   => isset( $item['custom_link'] ) ? esc_url_raw( $item['custom_link'] ) : '',
						'sort_order'    => $order,
						'created_at'    => $now,
					),
					array( '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%s' )
				);
				$order++;
			}
		}

		return $gallery_id;
	}

	/**
	 * Delete a gallery and its items.
	 *
	 * @param int $gallery_id Gallery ID.
	 * @return bool
	 */
	public static function delete_gallery( $gallery_id ) {
		global $wpdb;
		$gallery_id = absint( $gallery_id );
		if ( $gallery_id <= 0 ) {
			return false;
		}

		$wpdb->delete( self::items_table(), array( 'gallery_id' => $gallery_id ), array( '%d' ) );
		$deleted = $wpdb->delete( self::galleries_table(), array( 'id' => $gallery_id ), array( '%d' ) );

		return false !== $deleted;
	}
}
