<?php
/**
 * WP Admin settings page and bulk SEO slug regeneration tool.
 *
 * @package WP_Serbian_Translit_SEO
 */

namespace WpSerbianTranslitSeo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Admin_Settings {

	public const OPTION_NAME = 'wp_sr_translit_settings';
	public const MENU_SLUG   = 'wp-serbian-translit-seo';

	/**
	 * Default plugin options.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'enable_seo_slugs'       => 1,
			'dj_as_dj'               => 1,
			'enable_frontend_toggle' => 1,
			'show_floating_toggle'   => 1,
			'default_script'         => 'lat',
		);
	}

	/**
	 * Get merged plugin settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings(): array {
		$saved = get_option( self::OPTION_NAME, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::defaults() );
	}

	/**
	 * Register WordPress admin hooks.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_action( 'admin_post_wp_sr_bulk_slugs', array( __CLASS__, 'handle_bulk_slugs' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WP_SR_TRANSLIT_FILE ), array( __CLASS__, 'add_action_link' ) );
	}

	/**
	 * Add a direct Settings link on the Plugins screen.
	 *
	 * @param string[] $links Existing plugin action links.
	 * @return string[]
	 */
	public static function add_action_link( array $links ): array {
		$url  = admin_url( 'options-general.php?page=' . self::MENU_SLUG );
		$link = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'wp-serbian-translit-seo' ) . '</a>';
		array_unshift( $links, $link );
		return $links;
	}

	/**
	 * Add Settings -> Serbian Translit submenu page.
	 */
	public static function register_menu(): void {
		add_options_page(
			__( 'Serbian Translit & SEO', 'wp-serbian-translit-seo' ),
			__( 'Serbian Translit', 'wp-serbian-translit-seo' ),
			'manage_options',
			self::MENU_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Register option group and sanitize callback.
	 */
	public static function register_settings(): void {
		register_setting(
			'wp_sr_translit_group',
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Sanitize incoming settings payload.
	 *
	 * @param mixed $input Raw form values.
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( mixed $input ): array {
		if ( ! is_array( $input ) ) {
			return self::defaults();
		}

		$script = isset( $input['default_script'] ) && 'cir' === $input['default_script'] ? 'cir' : 'lat';

		return array(
			'enable_seo_slugs'       => empty( $input['enable_seo_slugs'] ) ? 0 : 1,
			'dj_as_dj'               => empty( $input['dj_as_dj'] ) ? 0 : 1,
			'enable_frontend_toggle' => empty( $input['enable_frontend_toggle'] ) ? 0 : 1,
			'show_floating_toggle'   => empty( $input['show_floating_toggle'] ) ? 0 : 1,
			'default_script'         => $script,
		);
	}

	/**
	 * Enqueue admin stylesheet only on the plugin settings page.
	 */
	public static function enqueue_admin_assets( string $hook_suffix ): void {
		if ( 'settings_page_' . self::MENU_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'wp-sr-translit-admin',
			WP_SR_TRANSLIT_URL . 'assets/css/admin.css',
			array(),
			WP_SR_TRANSLIT_VERSION
		);

		wp_enqueue_script(
			'wp-sr-translit-admin',
			WP_SR_TRANSLIT_URL . 'assets/js/admin.js',
			array(),
			WP_SR_TRANSLIT_VERSION,
			true
		);
	}

	/**
	 * Handle bulk SEO slug regeneration for existing published/draft posts & pages.
	 */
	public static function handle_bulk_slugs(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'wp-serbian-translit-seo' ) );
		}

		check_admin_referer( 'wp_sr_bulk_slugs_action', 'wp_sr_bulk_nonce' );

		$settings = self::get_settings();
		$dj_as_dj = ! empty( $settings['dj_as_dj'] );

		$posts = get_posts(
			array(
				'post_type'      => array( 'post', 'page' ),
				'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);

		$updated = 0;
		foreach ( $posts as $post_id ) {
			if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
				continue;
			}
			$post = get_post( $post_id );
			if ( ! $post || '' === $post->post_title ) {
				continue;
			}

			$new_slug = Transliterator::to_seo_slug( wp_strip_all_tags( $post->post_title ), $dj_as_dj );
			if ( '' !== $new_slug && $new_slug !== $post->post_name ) {
				$unique = wp_unique_post_slug(
					$new_slug,
					$post->ID,
					$post->post_status,
					$post->post_type,
					$post->post_parent
				);
				wp_update_post(
					array(
						'ID'        => $post->ID,
						'post_name' => $unique,
					)
				);
				++$updated;
			}
		}

		$redirect = add_query_arg(
			array(
				'page'         => self::MENU_SLUG,
				'bulk_updated' => $updated,
			),
			admin_url( 'options-general.php' )
		);

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Render Settings -> Serbian Translit page.
	 */
	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = self::get_settings();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$bulk_updated = isset( $_GET['bulk_updated'] ) ? absint( $_GET['bulk_updated'] ) : null;
		$logo_url = WP_SR_TRANSLIT_URL . 'assets/img/logo.jpg';
		?>
		<div class="wrap wp-sr-admin">
			<header class="wp-sr-hero">
				<div class="wp-sr-hero__brand">
					<img class="wp-sr-hero__logo" src="<?php echo esc_url( $logo_url ); ?>" width="60" height="60" alt="WP Serbian Translit &amp; SEO logo">
					<div>
						<h1><?php esc_html_e( 'WP Serbian Translit & SEO', 'wp-serbian-translit-seo' ); ?></h1>
						<p class="wp-sr-subtitle">
							<?php esc_html_e( 'Serbian Cyrillic <-> Latin script switching and clean ASCII SEO URL slugs.', 'wp-serbian-translit-seo' ); ?>
						</p>
					</div>
				</div>
				<div class="wp-sr-hero__meta">
					<span class="wp-sr-pill wp-sr-pill--lime">v<?php echo esc_html( WP_SR_TRANSLIT_VERSION ); ?></span>
					<span class="wp-sr-pill"><?php echo ! empty( $settings['enable_seo_slugs'] ) ? esc_html__( 'SEO Slugs: On', 'wp-serbian-translit-seo' ) : esc_html__( 'SEO Slugs: Off', 'wp-serbian-translit-seo' ); ?></span>
				</div>
			</header>

			<?php if ( null !== $bulk_updated ) : ?>
				<div class="notice notice-success is-dismissible">
					<p>
						<?php
						printf(
							/* translators: %d: number of updated post slugs */
							esc_html__( 'Bulk regeneration complete. Updated %d post/page slug(s).', 'wp-serbian-translit-seo' ),
							(int) $bulk_updated
						);
						?>
					</p>
				</div>
			<?php endif; ?>

			<div class="wp-sr-grid">
				<form method="post" action="options.php" class="wp-sr-card">
					<?php settings_fields( 'wp_sr_translit_group' ); ?>
					<h2><?php esc_html_e( 'Transliteration & SEO Settings', 'wp-serbian-translit-seo' ); ?></h2>
					<p class="wp-sr-card-desc"><?php esc_html_e( 'Control URL slug generation and how visitors switch scripts on your site.', 'wp-serbian-translit-seo' ); ?></p>

					<div class="wp-sr-row">
						<div class="wp-sr-row__info">
							<strong><?php esc_html_e( 'Automatic SEO URL Slugs', 'wp-serbian-translit-seo' ); ?></strong>
							<span><?php esc_html_e( 'Transliterate post, page, taxonomy, and uploaded media filenames to clean ASCII.', 'wp-serbian-translit-seo' ); ?></span>
						</div>
						<label class="wp-sr-switch">
							<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[enable_seo_slugs]" value="1" <?php checked( 1, (int) $settings['enable_seo_slugs'] ); ?>>
							<span class="wp-sr-switch__track"></span>
						</label>
					</div>

					<div class="wp-sr-row">
						<div class="wp-sr-row__info">
							<strong><?php esc_html_e( 'Convert đ to dj', 'wp-serbian-translit-seo' ); ?></strong>
							<span><?php esc_html_e( 'Use Serbian standard "dj" in URLs (e.g. Đorđe -> djordje) instead of "d".', 'wp-serbian-translit-seo' ); ?></span>
						</div>
						<label class="wp-sr-switch">
							<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[dj_as_dj]" value="1" <?php checked( 1, (int) $settings['dj_as_dj'] ); ?>>
							<span class="wp-sr-switch__track"></span>
						</label>
					</div>

					<div class="wp-sr-row">
						<div class="wp-sr-row__info">
							<strong><?php esc_html_e( 'Frontend Script Switcher', 'wp-serbian-translit-seo' ); ?></strong>
							<span><?php esc_html_e( 'Enable Cyrillic <-> Latin content switching for visitors (preserves code & HTML).', 'wp-serbian-translit-seo' ); ?></span>
						</div>
						<label class="wp-sr-switch">
							<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[enable_frontend_toggle]" value="1" <?php checked( 1, (int) $settings['enable_frontend_toggle'] ); ?>>
							<span class="wp-sr-switch__track"></span>
						</label>
					</div>

					<div class="wp-sr-row">
						<div class="wp-sr-row__info">
							<strong><?php esc_html_e( 'Floating Lat / Ћир Pill', 'wp-serbian-translit-seo' ); ?></strong>
							<span><?php esc_html_e( 'Show a sleek floating switcher pill in the bottom-right corner of the site.', 'wp-serbian-translit-seo' ); ?></span>
						</div>
						<label class="wp-sr-switch">
							<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[show_floating_toggle]" value="1" <?php checked( 1, (int) $settings['show_floating_toggle'] ); ?>>
							<span class="wp-sr-switch__track"></span>
						</label>
					</div>

					<div class="wp-sr-row">
						<div class="wp-sr-row__info">
							<strong><label for="wp_sr_default_script"><?php esc_html_e( 'Default Visitor Script', 'wp-serbian-translit-seo' ); ?></label></strong>
							<span><?php esc_html_e( 'Initial script shown before a visitor chooses their preference.', 'wp-serbian-translit-seo' ); ?></span>
						</div>
						<select id="wp_sr_default_script" class="wp-sr-select" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[default_script]">
							<option value="lat" <?php selected( 'lat', $settings['default_script'] ); ?>><?php esc_html_e( 'Latin (Latinica)', 'wp-serbian-translit-seo' ); ?></option>
							<option value="cir" <?php selected( 'cir', $settings['default_script'] ); ?>><?php esc_html_e( 'Cyrillic (Ћирилица)', 'wp-serbian-translit-seo' ); ?></option>
						</select>
					</div>

					<div class="wp-sr-actions">
						<button type="submit" class="wp-sr-btn wp-sr-btn--primary"><?php esc_html_e( 'Save Settings', 'wp-serbian-translit-seo' ); ?></button>
					</div>
				</form>

				<div class="wp-sr-stack">
					<div class="wp-sr-card">
						<h2><?php esc_html_e( 'Live Slug & Script Preview', 'wp-serbian-translit-seo' ); ?></h2>
						<p class="wp-sr-card-desc"><?php esc_html_e( 'Test how a title converts before publishing.', 'wp-serbian-translit-seo' ); ?></p>
						<input type="text" id="wpSrPreviewInput" class="wp-sr-input" value="Ђорђе и Љубица у Чачку" aria-label="<?php esc_attr_e( 'Test title', 'wp-serbian-translit-seo' ); ?>">
						<div class="wp-sr-preview-box">
							<div class="wp-sr-preview-item"><span>SEO Slug</span><code id="wpSrPreviewSlug">/djordje-i-ljubica-u-cacku</code></div>
							<div class="wp-sr-preview-item"><span>Latin</span><code id="wpSrPreviewLat">Đorđe i Ljubica u Čačku</code></div>
							<div class="wp-sr-preview-item"><span>Ћирилица</span><code id="wpSrPreviewCir">Ђорђе и Љубица у Чачку</code></div>
						</div>
					</div>

					<div class="wp-sr-card">
						<h2><?php esc_html_e( 'Bulk SEO Slug Tool', 'wp-serbian-translit-seo' ); ?></h2>
						<p class="wp-sr-card-desc">
							<?php esc_html_e( 'Regenerate URL slugs for all existing posts and pages using the current transliteration rules.', 'wp-serbian-translit-seo' ); ?>
						</p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="wp_sr_bulk_slugs">
							<?php wp_nonce_field( 'wp_sr_bulk_slugs_action', 'wp_sr_bulk_nonce' ); ?>
							<button type="submit" class="wp-sr-btn wp-sr-btn--secondary"><?php esc_html_e( 'Regenerate All Slugs', 'wp-serbian-translit-seo' ); ?></button>
						</form>
					</div>

					<div class="wp-sr-card">
						<h2><?php esc_html_e( 'Shortcode Usage', 'wp-serbian-translit-seo' ); ?></h2>
						<p class="wp-sr-card-desc"><?php esc_html_e( 'Place the switcher anywhere in posts, pages, or block templates:', 'wp-serbian-translit-seo' ); ?></p>
						<code class="wp-sr-shortcode">[sr_script_toggle]</code>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
