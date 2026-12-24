<?php
/**
 * Uninstall handler for Axom AI Garima Gallery.
 *
 * @package Axom_AI_Garima_Gallery
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$axom_garima_settings = get_option( 'axom_garima_settings', array() );

if ( ! empty( $axom_garima_settings['delete_data_on_uninstall'] ) ) {
	global $wpdb;

	$axom_garima_galleries_table = $wpdb->prefix . 'axom_garima_galleries';
	$axom_garima_items_table     = $wpdb->prefix . 'axom_garima_gallery_items';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$wpdb->query( "DROP TABLE IF EXISTS {$axom_garima_items_table}" );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$wpdb->query( "DROP TABLE IF EXISTS {$axom_garima_galleries_table}" );

	delete_option( 'axom_garima_settings' );
	delete_option( 'axom_garima_db_version' );
}
