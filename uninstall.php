<?php
/**
 * Uninstall cleanup for WP Serbian Translit & SEO.
 *
 * @package WP_Serbian_Translit_SEO
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wp_sr_translit_settings' );
