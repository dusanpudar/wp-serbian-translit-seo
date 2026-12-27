<?php
/**
 * Targeted Serbian SEO slug & media filename transliteration hooks.
 *
 * @package CyrilLat_SEO
 */

namespace CyrilLatSeo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Slug_Handler {

	/**
	 * Register targeted WordPress hooks (avoids global sanitize_title side effects).
	 */
	public static function init(): void {
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'filter_post_data_slug' ), 9, 2 );
		add_filter( 'pre_term_slug', array( __CLASS__, 'filter_term_slug' ), 9, 2 );
		add_filter( 'sanitize_file_name', array( __CLASS__, 'filter_sanitize_file_name' ), 9 );
	}

	/**
	 * Transliterate post/page/CPT slugs when saving posts, without affecting user nicenames or unrelated plugins.
	 *
	 * @param array $data    Slashed post data array.
	 * @param array $postarr Unsanitized post data array.
	 * @return array
	 */
	public static function filter_post_data_slug( array $data, array $postarr ): array {
		$settings = Admin_Settings::get_settings();
		if ( empty( $settings['enable_seo_slugs'] ) ) {
			return $data;
		}

		if ( isset( $data['post_status'] ) && 'auto-draft' === $data['post_status'] ) {
			return $data;
		}

		$raw_name  = wp_unslash( (string) ( $data['post_name'] ?? '' ) );
		$raw_title = wp_unslash( (string) ( $data['post_title'] ?? '' ) );
		$source    = '' !== $raw_name ? rawurldecode( $raw_name ) : $raw_title;

		if ( '' === $source || ! preg_match( '/[А-Яа-яЂђЈјЉљЊњЋћЏџČčĆćĐđŠšŽž]/u', $source ) ) {
			return $data;
		}

		$dj_as_dj = ! empty( $settings['dj_as_dj'] );
		$sep      = ( '_' === ( $settings['slug_separator'] ?? '-' ) ) ? '_' : '-';
		$slug     = Transliterator::to_seo_slug( wp_strip_all_tags( $source ), $dj_as_dj, $sep );

		if ( '' !== $slug ) {
			$data['post_name'] = wp_slash( $slug );
		}

		return $data;
	}

	/**
	 * Transliterate taxonomy term slugs (categories, tags, custom taxonomies) before saving.
	 *
	 * @param string $slug     Requested or auto-generated term slug.
	 * @param string $taxonomy Taxonomy name.
	 * @return string
	 */
	public static function filter_term_slug( string $slug, string $taxonomy = '' ): string {
		$settings = Admin_Settings::get_settings();
		if ( empty( $settings['enable_seo_slugs'] ) ) {
			return $slug;
		}

		$decoded = rawurldecode( $slug );
		if ( '' === $decoded || ! preg_match( '/[А-Яа-яЂђЈјЉљЊњЋћЏџČčĆćĐđŠšŽž]/u', $decoded ) ) {
			return $slug;
		}

		$dj_as_dj = ! empty( $settings['dj_as_dj'] );
		$sep      = ( '_' === ( $settings['slug_separator'] ?? '-' ) ) ? '_' : '-';
		$clean    = Transliterator::to_seo_slug( $decoded, $dj_as_dj, $sep );

		return '' !== $clean ? $clean : $slug;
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
		$ext = isset( $info['extension'] ) && '' !== $info['extension'] ? '.' . strtolower( $info['extension'] ) : '';

		$dj_as_dj = ! empty( $settings['dj_as_dj'] );
		$sep      = ( '_' === ( $settings['slug_separator'] ?? '-' ) ) ? '_' : '-';
		$clean    = Transliterator::to_seo_slug( $name, $dj_as_dj, $sep );

		return '' !== $clean ? $clean . $ext : $filename;
	}
}
