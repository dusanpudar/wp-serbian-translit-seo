<?php
/**
 * Automatic Serbian SEO slug & media filename transliteration hooks.
 *
 * @package CyrilLat_SEO
 */

namespace CyrilLatSeo;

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

		if ( 'save' !== $context ) {
			return $title;
		}

		$source = '' !== $raw_title ? $raw_title : $title;
		if ( ! preg_match( '/[А-Яа-яЂђЈјЉљЊњЋћЏџČčĆćĐđŠšŽž]/u', $source ) ) {
			return $title;
		}

		$dj_as_dj = ! empty( $settings['dj_as_dj'] );
		$sep      = ( '_' === ( $settings['slug_separator'] ?? '-' ) ) ? '_' : '-';
		$slug     = Transliterator::to_seo_slug( wp_strip_all_tags( $source ), $dj_as_dj, $sep );

		return '' !== $slug ? $slug : $title;
	}

	/**
	 * Transliterate uploaded media filenames containing Serbian characters to clean ASCII.
	 */
	public static function filter_sanitize_file_name( string $filename ): string {
		$settings = Admin_Settings::get_settings();
		if ( empty( $settings['enable_seo_slugs'] ) || empty( $settings['transliterate_media'] ) ) {
			return $filename;
		}

		// Restrict to upload requests and filenames containing Serbian characters.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! doing_action( 'wp_handle_upload_prefilter' ) && empty( $_FILES ) ) {
			return $filename;
		}

		$info = pathinfo( $filename );
		$name = $info['filename'] ?? $filename;
		if ( ! preg_match( '/[А-Яа-яЂђЈјЉљЊњЋћЏџČčĆćĐđŠšŽž]/u', $name ) ) {
			return $filename;
		}
		$ext  = isset( $info['extension'] ) && '' !== $info['extension'] ? '.' . strtolower( $info['extension'] ) : '';

		$dj_as_dj = ! empty( $settings['dj_as_dj'] );
		$sep      = ( '_' === ( $settings['slug_separator'] ?? '-' ) ) ? '_' : '-';
		$clean    = Transliterator::to_seo_slug( $name, $dj_as_dj, $sep );

		return '' !== $clean ? $clean . $ext : $filename;
	}
}
