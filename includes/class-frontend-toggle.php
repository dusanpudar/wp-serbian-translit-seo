<?php
/**
 * Frontend Cyrillic <-> Latin script switcher, shortcode, and floating widget.
 *
 * @package WP_Serbian_Translit_SEO
 */

namespace WpSerbianTranslitSeo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Frontend_Toggle {

	public const COOKIE_NAME = 'wp_sr_script';
	public const QUERY_ARG   = 'pismo';

	/**
	 * Cached active script for the current request.
	 *
	 * @var string|null
	 */
	private static ?string $active_script = null;

	/**
	 * Register frontend hooks and shortcode.
	 */
	public static function init(): void {
		add_shortcode( 'sr_script_toggle', array( __CLASS__, 'render_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'wp_footer', array( __CLASS__, 'render_floating_toggle' ) );

		if ( is_admin() || wp_is_json_request() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_feed() ) {
			return;
		}

		add_filter( 'the_title', array( __CLASS__, 'filter_post_title' ), 20 );
		add_filter( 'the_content', array( __CLASS__, 'filter_html' ), 20 );
		add_filter( 'the_excerpt', array( __CLASS__, 'filter_html' ), 20 );
		add_filter( 'widget_text', array( __CLASS__, 'filter_html' ), 20 );
		add_filter( 'wp_nav_menu_items', array( __CLASS__, 'filter_html' ), 20 );
		add_filter( 'document_title_parts', array( __CLASS__, 'filter_title_parts' ), 20 );
	}

	/**
	 * Resolve active script ('lat' or 'cir') from query param, cookie, or default setting.
	 */
	public static function get_active_script(): string {
		if ( null !== self::$active_script ) {
			return self::$active_script;
		}

		$settings = Admin_Settings::get_settings();
		$default  = ( 'cir' === ( $settings['default_script'] ?? 'lat' ) ) ? 'cir' : 'lat';

		// Allow explicit query parameter (?pismo=cir or ?pismo=lat).
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET[ self::QUERY_ARG ] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$q = sanitize_key( wp_unslash( $_GET[ self::QUERY_ARG ] ) );
			if ( 'cir' === $q || 'lat' === $q ) {
				self::$active_script = $q;
				return $q;
			}
		}

		if ( isset( $_COOKIE[ self::COOKIE_NAME ] ) ) {
			$c = sanitize_key( wp_unslash( $_COOKIE[ self::COOKIE_NAME ] ) );
			if ( 'cir' === $c || 'lat' === $c ) {
				self::$active_script = $c;
				return $c;
			}
		}

		self::$active_script = $default;
		return $default;
	}

	/**
	 * Check if frontend transliteration is enabled.
	 */
	private static function is_enabled(): bool {
		if ( is_admin() || wp_is_json_request() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_feed() ) {
			return false;
		}
		$settings = Admin_Settings::get_settings();
		return ! empty( $settings['enable_frontend_toggle'] );
	}

	/**
	 * Transliterate post/page titles when enabled.
	 */
	public static function filter_post_title( string $text ): string {
		if ( ! self::is_enabled() ) {
			return $text;
		}
		$settings = Admin_Settings::get_settings();
		if ( empty( $settings['transliterate_titles'] ) ) {
			return $text;
		}
		return Transliterator::convert( $text, self::get_active_script() );
	}

	/**
	 * Transliterate HTML fragment safely when content transliteration is enabled.
	 */
	public static function filter_html( string $html ): string {
		if ( ! self::is_enabled() ) {
			return $html;
		}
		$settings = Admin_Settings::get_settings();
		if ( empty( $settings['transliterate_content'] ) ) {
			return $html;
		}
		return Transliterator::transliterate_html( $html, self::get_active_script() );
	}

	/**
	 * Transliterate document <title> parts.
	 *
	 * @param array<string, string> $parts Document title parts.
	 * @return array<string, string>
	 */
	public static function filter_title_parts( array $parts ): array {
		if ( ! self::is_enabled() ) {
			return $parts;
		}
		$settings = Admin_Settings::get_settings();
		if ( empty( $settings['transliterate_titles'] ) ) {
			return $parts;
		}
		$script = self::get_active_script();
		foreach ( $parts as $key => $val ) {
			$parts[ $key ] = Transliterator::convert( (string) $val, $script );
		}
		return $parts;
	}

	/**
	 * Enqueue toggle CSS and JS on the frontend.
	 */
	public static function enqueue_assets(): void {
		if ( ! self::is_enabled() ) {
			return;
		}

		wp_enqueue_style(
			'wp-sr-translit-toggle',
			WP_SR_TRANSLIT_URL . 'assets/css/toggle.css',
			array(),
			WP_SR_TRANSLIT_VERSION
		);

		wp_enqueue_script(
			'wp-sr-translit-toggle',
			WP_SR_TRANSLIT_URL . 'assets/js/toggle.js',
			array(),
			WP_SR_TRANSLIT_VERSION,
			true
		);

		wp_localize_script(
			'wp-sr-translit-toggle',
			'wpSrTranslitConfig',
			array(
				'cookieName' => self::COOKIE_NAME,
				'queryArg'   => self::QUERY_ARG,
				'active'     => self::get_active_script(),
			)
		);
	}

	/**
	 * Render [sr_script_toggle] shortcode.
	 *
	 * @param array<string, string>|string $atts Shortcode attributes (WP passes '' when empty).
	 */
	public static function render_shortcode( array|string $atts = array() ): string {
		if ( ! self::is_enabled() ) {
			return '';
		}

		$atts = shortcode_atts(
			array(
				'lat_label' => 'Lat',
				'cir_label' => 'Ћир',
				'class'     => '',
			),
			is_array( $atts ) ? $atts : array(),
			'sr_script_toggle'
		);

		return self::build_toggle_markup(
			sanitize_text_field( $atts['lat_label'] ),
			sanitize_text_field( $atts['cir_label'] ),
			sanitize_html_class( $atts['class'] )
		);
	}

	/**
	 * Render floating toggle pill in footer when enabled in settings.
	 */
	public static function render_floating_toggle(): void {
		$settings = Admin_Settings::get_settings();
		if ( empty( $settings['enable_frontend_toggle'] ) || empty( $settings['show_floating_toggle'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo self::build_toggle_markup( 'Lat', 'Ћир', 'is-floating' );
	}

	/**
	 * Build accessible toggle button HTML.
	 */
	private static function build_toggle_markup( string $lat_label, string $cir_label, string $extra_class = '' ): string {
		$active = self::get_active_script();
		$lat_url = add_query_arg( self::QUERY_ARG, 'lat' );
		$cir_url = add_query_arg( self::QUERY_ARG, 'cir' );

		$classes = trim( 'wp-sr-toggle ' . $extra_class );

		ob_start();
		?>
		<nav class="<?php echo esc_attr( $classes ); ?>" aria-label="<?php esc_attr_e( 'Script switcher', 'wp-serbian-translit-seo' ); ?>">
			<a href="<?php echo esc_url( $lat_url ); ?>"
			   class="wp-sr-toggle__btn<?php echo 'lat' === $active ? ' is-active' : ''; ?>"
			   data-sr-script="lat"
			   aria-current="<?php echo 'lat' === $active ? 'true' : 'false'; ?>">
				<?php echo esc_html( $lat_label ); ?>
			</a>
			<a href="<?php echo esc_url( $cir_url ); ?>"
			   class="wp-sr-toggle__btn<?php echo 'cir' === $active ? ' is-active' : ''; ?>"
			   data-sr-script="cir"
			   aria-current="<?php echo 'cir' === $active ? 'true' : 'false'; ?>">
				<?php echo esc_html( $cir_label ); ?>
			</a>
		</nav>
		<?php
		return (string) ob_get_clean();
	}
}
