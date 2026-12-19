<?php
/**
 * Uninstall cleanup for WP Serbian Translit & SEO.
 *
 * @package WP_Serbian_Translit_SEO
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$wp_sr_translit_settings = get_option( 'wp_sr_translit_settings', array() );
if ( ! is_array( $wp_sr_translit_settings ) || ! isset( $wp_sr_translit_settings['delete_data_on_uninstall'] ) || ! empty( $wp_sr_translit_settings['delete_data_on_uninstall'] ) ) {
	delete_option( 'wp_sr_translit_settings' );
}
