<?php
/**
 * Automatic Serbian SEO slug & media filename transliteration hooks.
 *
 * @package WP_Serbian_Translit_SEO
 */

namespace WpSerbianTranslitSeo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Slug_Handler {

	/**
	 * Register WordPress hooks.
	 */
	public static function init(): void {
		add_filter( 'sanitize_title', array( __CLASS__, 'filter_sanitize_title' ), 9, 3 );
		add_filter( 'sanitize_file_name', array( __CLASS__, 'filter_sanitize_file_name' ), 9 );
	}

	/**
	 * Transliterate Serbian Cyrillic and Latin diacritics when WordPress generates slugs.
	 *
	 * @param string $title     Sanitized title.
	 * @param string $raw_title Raw title before sanitization.
	 * @param string $context   Sanitization context ('save', 'query', 'display').
	 */
	public static function filter_sanitize_title( string $title, string $raw_title = '', string $context = 'display' ): string {
		$settings = Admin_Settings::get_settings();
		if ( empty( $settings['enable_seo_slugs'] ) ) {
			return $title;
		}

		if ( 'query' === $context ) {
			return $title;
		}

		$source = '' !== $raw_title ? $raw_title : $title;
		// Preserve non-save identifiers (e.g. CSS classes or internal keys with underscores) unless they contain Serbian letters.
		if ( 'save' !== $context && ! preg_match( '/[А-Яа-яЂђЈјЉљЊњЋћЏџČčĆćĐđŠšŽž]/u', $source ) ) {
			return $title;
		}

		$dj_as_dj = ! empty( $settings['dj_as_dj'] );
		$sep      = ( '_' === ( $settings['slug_separator'] ?? '-' ) ) ? '_' : '-';
		$slug     = Transliterator::to_seo_slug( wp_strip_all_tags( $source ), $dj_as_dj, $sep );

		return '' !== $slug ? $slug : $title;
	}

	/**
	 * Transliterate uploaded media filenames to clean ASCII.
	 */
	public static function filter_sanitize_file_name( string $filename ): string {
		$settings = Admin_Settings::get_settings();
		if ( empty( $settings['enable_seo_slugs'] ) || empty( $settings['transliterate_media'] ) ) {
			return $filename;
		}

		$info = pathinfo( $filename );
		$name = $info['filename'] ?? $filename;
		$ext  = isset( $info['extension'] ) && '' !== $info['extension'] ? '.' . strtolower( $info['extension'] ) : '';

		$dj_as_dj = ! empty( $settings['dj_as_dj'] );
		$sep      = ( '_' === ( $settings['slug_separator'] ?? '-' ) ) ? '_' : '-';
		$clean    = Transliterator::to_seo_slug( $name, $dj_as_dj, $sep );

		return '' !== $clean ? $clean . $ext : $filename;
	}
}
