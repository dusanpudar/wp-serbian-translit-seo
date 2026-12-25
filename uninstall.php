<?php
/**
 * Uninstall cleanup for CyrilLat SEO.
 *
 * @package CyrilLat_SEO
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$cyrlat_settings = get_option( 'cyrlat_settings', array() );
if ( ! is_array( $cyrlat_settings ) || ! isset( $cyrlat_settings['delete_data_on_uninstall'] ) || ! empty( $cyrlat_settings['delete_data_on_uninstall'] ) ) {
	delete_option( 'cyrlat_settings' );
}
