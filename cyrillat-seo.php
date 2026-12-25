<?php
/**
 * Plugin Name:       CyrilLat SEO
 * Plugin URI:        https://github.com/dusanpudar/wp-serbian-translit-seo
 * Description:       Serbian Cyrillic and Latin frontend switcher and automatic ASCII SEO slug transliteration (đ to dj).
 * Version:           1.0.2
 * Requires at least: 6.2
 * Requires PHP:      8.1
 * Author:            Dušan Pudar
 * Author URI:        https://pudar.me
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cyrillat-seo
 */

namespace CyrilLatSeo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CYRLAT_VERSION', '1.0.2' );
define( 'CYRLAT_FILE', __FILE__ );
define( 'CYRLAT_PATH', plugin_dir_path( __FILE__ ) );
define( 'CYRLAT_URL', plugin_dir_url( __FILE__ ) );

require_once CYRLAT_PATH . 'includes/class-transliterator.php';
require_once CYRLAT_PATH . 'includes/class-admin-settings.php';
require_once CYRLAT_PATH . 'includes/class-slug-handler.php';
require_once CYRLAT_PATH . 'includes/class-frontend-toggle.php';

/**
 * Seed default options on activation.
 */
function activate(): void {
	if ( false === get_option( Admin_Settings::OPTION_NAME, false ) ) {
		add_option( Admin_Settings::OPTION_NAME, Admin_Settings::defaults() );
	}
}
register_activation_hook( __FILE__, __NAMESPACE__ . '\\activate' );

/**
 * Bootstrap plugin modules.
 */
function boot(): void {
	Admin_Settings::init();
	Slug_Handler::init();
	Frontend_Toggle::init();
}
add_action( 'plugins_loaded', __NAMESPACE__ . '\\boot' );
