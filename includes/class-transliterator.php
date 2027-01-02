<?php
/**
 * Core Serbian Cyrillic <-> Latin transliteration and SEO slug engine.
 *
 * @package CyrilLat_SEO
 */

namespace CyrilLatSeo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Transliterator {

	/**
	 * Cyrillic to Latin character map (ordered for single-pass strtr).
	 *
	 * @var array<string, string>
	 */
	private const CYR_TO_LAT = array(
		'А' => 'A',  'Б' => 'B',  'В' => 'V',  'Г' => 'G',  'Д' => 'D',
		'Ђ' => 'Đ',  'Е' => 'E',  'Ж' => 'Ž',  'З' => 'Z',  'И' => 'I',
		'Ј' => 'J',  'К' => 'K',  'Л' => 'L',  'Љ' => 'Lj', 'М' => 'M',
		'Н' => 'N',  'Њ' => 'Nj', 'О' => 'O',  'П' => 'P',  'Р' => 'R',
		'С' => 'S',  'Т' => 'T',  'Ћ' => 'Ć',  'У' => 'U',  'Ф' => 'F',
		'Х' => 'H',  'Ц' => 'C',  'Ч' => 'Č',  'Џ' => 'Dž', 'Ш' => 'Š',
		'а' => 'a',  'б' => 'b',  'в' => 'v',  'г' => 'g',  'д' => 'd',
		'ђ' => 'đ',  'е' => 'e',  'ж' => 'ž',  'з' => 'z',  'и' => 'i',
		'ј' => 'j',  'к' => 'k',  'л' => 'l',  'љ' => 'lj', 'м' => 'm',
		'н' => 'n',  'њ' => 'nj', 'о' => 'o',  'п' => 'p',  'р' => 'r',
		'с' => 's',  'т' => 't',  'ћ' => 'ć',  'у' => 'u',  'ф' => 'f',
		'х' => 'h',  'ц' => 'c',  'ч' => 'č',  'џ' => 'dž', 'ш' => 'š',
	);

	/**
	 * Latin to Cyrillic character map (digraphs listed first for longest-match strtr).
	 *
	 * @var array<string, string>
	 */
	private const LAT_TO_CYR = array(
		'DŽ' => 'Џ', 'Dž' => 'Џ', 'dž' => 'џ',
		'LJ' => 'Љ', 'Lj' => 'Љ', 'lj' => 'љ',
		'NJ' => 'Њ', 'Nj' => 'Њ', 'nj' => 'њ',
		'A'  => 'А', 'B'  => 'Б', 'V'  => 'В', 'G'  => 'Г', 'D'  => 'Д',
		'Đ'  => 'Ђ', 'E'  => 'Е', 'Ž'  => 'Ж', 'Z'  => 'З', 'I'  => 'И',
		'J'  => 'Ј', 'K'  => 'К', 'L'  => 'Л', 'M'  => 'М', 'N'  => 'Н',
		'O'  => 'О', 'P'  => 'П', 'R'  => 'Р', 'S'  => 'С', 'T'  => 'Т',
		'Ć'  => 'Ћ', 'U'  => 'У', 'F'  => 'Ф', 'H'  => 'Х', 'C'  => 'Ц',
		'Č'  => 'Ч', 'Š'  => 'Ш',
		'a'  => 'а', 'b'  => 'б', 'v'  => 'в', 'g'  => 'г', 'd'  => 'д',
		'đ'  => 'ђ', 'e'  => 'е', 'ž'  => 'ж', 'z'  => 'з', 'i'  => 'и',
		'j'  => 'ј', 'k'  => 'к', 'l'  => 'л', 'm'  => 'м', 'n'  => 'н',
		'o'  => 'о', 'p'  => 'п', 'r'  => 'р', 's'  => 'с', 't'  => 'т',
		'ć'  => 'ћ', 'u'  => 'у', 'f'  => 'ф', 'h'  => 'х', 'c'  => 'ц',
		'č'  => 'ч', 'š'  => 'ш',
	);

	/**
	 * Convert Serbian Cyrillic text to Latin, preserving all-caps digraphs (e.g. ЉУБАВ -> LJUBAV).
	 */
	public static function cyrillic_to_latin( string $text ): string {
		if ( '' === $text ) {
			return '';
		}

		// Promote uppercase digraphs followed/preceded by uppercase Cyrillic letters (e.g. ЉУ -> LJU).
		$replaced = preg_replace_callback(
			'/(?:([ЉЊЏ])(?=[А-ЯЂЈЉЊЋЏШЧЖ]))|(?:(?<=[А-ЯЂЈЉЊЋЏШЧЖ])([ЉЊЏ]))/u',
			static function ( array $m ): string {
				$ch = $m[1] !== '' ? $m[1] : $m[2];
				return match ( $ch ) {
					'Љ' => 'LJ',
					'Њ' => 'NJ',
					'Џ' => 'DŽ',
					default => $ch,
				};
			},
			$text
		);
		if ( is_string( $replaced ) ) {
			$text = $replaced;
		}

		return strtr( $text, self::CYR_TO_LAT );
	}

	/**
	 * Convert Serbian Latin text to Cyrillic.
	 */
	public static function latin_to_cyrillic( string $text ): string {
		if ( '' === $text ) {
			return '';
		}

		return strtr( $text, self::LAT_TO_CYR );
	}

	/**
	 * Transliterate plain text to target script ('lat' or 'cir').
	 */
	public static function convert( string $text, string $target = 'lat' ): string {
		if ( 'cir' === $target ) {
			return self::latin_to_cyrillic( $text );
		}
		return self::cyrillic_to_latin( $text );
	}

	/**
	 * Transliterate visible text inside an HTML fragment without altering tags, attributes,
	 * HTML entities, or protected tags such as <script>, <style>, <code>, and <pre>.
	 *
	 * @param string   $html      Input HTML.
	 * @param string   $target    Target script ('lat' or 'cir').
	 * @param string[] $skip_tags Tag names whose inner content should remain untouched.
	 */
	public static function transliterate_html(
		string $html,
		string $target = 'lat',
		array $skip_tags = array( 'script', 'style', 'code', 'pre', 'textarea', 'noscript', 'svg' )
	): string {
		if ( '' === $html ) {
			return '';
		}

		// Match HTML comments and genuine open/close tags so stray `<` comparisons (e.g. `a < b` in JS or text) never swallow closing tags.
		$tokens = preg_split( '/(<!--[\s\S]*?-->|<\/?[a-zA-Z][a-zA-Z0-9:-]*(?:[^>"\']|"[^"]*"|\'[^\']*\')*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
		if ( ! is_array( $tokens ) ) {
			return self::convert( $html, $target );
		}

		$skip_set   = array_flip( array_map( 'strtolower', $skip_tags ) );
		$skip_depth = 0;
		$out        = '';

		foreach ( $tokens as $token ) {
			if ( '' === $token ) {
				continue;
			}

			if ( '<' === $token[0] && '>' === substr( $token, -1 ) ) {
				if ( preg_match( '/^<\s*(\/?)\s*([a-zA-Z][a-zA-Z0-9:-]*)/', $token, $m ) ) {
					$tag      = strtolower( $m[2] );
					$is_close = '/' === $m[1];
					$is_self  = (bool) preg_match( '/\/\s*>$/', $token );

					if ( isset( $skip_set[ $tag ] ) && ! $is_self ) {
						if ( $is_close ) {
							$skip_depth = max( 0, $skip_depth - 1 );
						} else {
							++$skip_depth;
						}
					}
				}
				$out .= $token;
				continue;
			}

			if ( $skip_depth > 0 ) {
				$out .= $token;
				continue;
			}

			// Preserve HTML entities like &nbsp; or &#8211; while transliterating text around them.
			$parts = preg_split( '/(&[a-zA-Z0-9#]+;)/', $token, -1, PREG_SPLIT_DELIM_CAPTURE );
			if ( ! is_array( $parts ) ) {
				$out .= self::convert( $token, $target );
				continue;
			}

			foreach ( $parts as $part ) {
				if ( '' === $part ) {
					continue;
				}
				if ( '&' === $part[0] && ';' === substr( $part, -1 ) && preg_match( '/^&[a-zA-Z0-9#]+;$/', $part ) ) {
					$out .= $part;
				} else {
					$out .= self::convert( $part, $target );
				}
			}
		}

		return $out;
	}

	/**
	 * Transliterate Serbian Cyrillic or Latin text into an ASCII-safe SEO URL slug.
	 *
	 * @param string $text      Raw title or slug.
	 * @param bool   $dj_as_dj  Whether to transliterate đ/Đ as "dj" (true) or "d" (false).
	 * @param string $separator Word separator ('-' or '_').
	 */
	public static function to_seo_slug( string $text, bool $dj_as_dj = true, string $separator = '-' ): string {
		if ( '' === $text ) {
			return '';
		}

		$sep   = '_' === $separator ? '_' : '-';
		$latin = self::cyrillic_to_latin( $text );

		$ascii_map = array(
			'Đ' => $dj_as_dj ? 'dj' : 'd',
			'đ' => $dj_as_dj ? 'dj' : 'd',
			'Ž' => 'z',
			'ž' => 'z',
			'Č' => 'c',
			'č' => 'c',
			'Ć' => 'c',
			'ć' => 'c',
			'Š' => 's',
			'š' => 's',
		);

		$ascii = strtr( $latin, $ascii_map );
		$ascii = function_exists( 'mb_strtolower' ) ? mb_strtolower( $ascii, 'UTF-8' ) : strtolower( $ascii );
		$ascii = (string) preg_replace( '/[^a-z0-9]+/', $sep, $ascii );

		return trim( $ascii, $sep );
	}

	/**
	 * Detect dominant Serbian script in a string.
	 */
	public static function detect_script( string $text ): string {
		$has_cyr = (bool) preg_match( '/[А-Яа-яЂђЈјЉљЊњЋћЏџ]/u', $text );
		$has_lat = (bool) preg_match( '/[A-Za-zČčĆćĐđŠšŽž]/u', $text );

		if ( $has_cyr && $has_lat ) {
			return 'mixed';
		}
		if ( $has_cyr ) {
			return 'cyr';
		}
		if ( $has_lat ) {
			return 'lat';
		}
		return 'neutral';
	}
}
