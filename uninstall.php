<?php
/**
 * Uninstall cleanup for WP Serbian Translit & SEO.
 *
 * @package WP_Serbian_Translit_SEO
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$settings = get_option( 'wp_sr_translit_settings', array() );
if ( ! is_array( $settings ) || ! isset( $settings['delete_data_on_uninstall'] ) || ! empty( $settings['delete_data_on_uninstall'] ) ) {
	delete_option( 'wp_sr_translit_settings' );
}
