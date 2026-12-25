<?php
/**
 * WP Admin settings dashboard, AJAX tools, export/import, and bulk slug utilities.
 *
 * @package CyrilLat_SEO
 */

namespace CyrilLatSeo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Admin_Settings {

	public const OPTION_NAME = 'cyrlat_settings';
	public const MENU_SLUG   = 'cyrillat-seo';
	public const DOCS_URL    = 'https://github.com/dusanpudar/wp-serbian-translit-seo#readme';

	/**
	 * Default plugin options.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'enable_frontend_toggle'   => 1,
			'show_floating_toggle'     => 1,
			'default_script'           => 'lat',
			'transliterate_titles'     => 1,
			'transliterate_content'    => 1,
			'enable_seo_slugs'         => 1,
			'transliterate_media'      => 1,
			'dj_as_dj'                 => 1,
			'slug_separator'           => '-',
			'delete_data_on_uninstall' => 1,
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
	 * Register WordPress admin, AJAX, and post-action hooks.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( CYRLAT_FILE ), array( __CLASS__, 'add_action_link' ) );

		add_action( 'admin_post_cyrlat_bulk_slugs', array( __CLASS__, 'handle_bulk_slugs' ) );
		add_action( 'admin_post_cyrlat_export_settings', array( __CLASS__, 'handle_export_settings' ) );
		add_action( 'admin_post_cyrlat_import_settings', array( __CLASS__, 'handle_import_settings' ) );
		add_action( 'admin_post_cyrlat_reset_settings', array( __CLASS__, 'handle_reset_settings' ) );

		add_action( 'wp_ajax_cyrlat_preview', array( __CLASS__, 'ajax_preview' ) );
		add_action( 'wp_ajax_cyrlat_check_slugs', array( __CLASS__, 'ajax_check_slugs' ) );
	}

	/**
	 * Add a direct Settings link on the Plugins screen.
	 *
	 * @param string[] $links Existing plugin action links.
	 * @return string[]
	 */
	public static function add_action_link( array $links ): array {
		$url  = admin_url( 'options-general.php?page=' . self::MENU_SLUG );
		$link = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'cyrillat-seo' ) . '</a>';
		array_unshift( $links, $link );
		return $links;
	}

	/**
	 * Add Settings -> CyrilLat SEO submenu page.
	 */
	public static function register_menu(): void {
		add_options_page(
			__( 'CyrilLat SEO', 'cyrillat-seo' ),
			__( 'CyrilLat SEO', 'cyrillat-seo' ),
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
			'cyrlat_group',
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Sanitize incoming settings payload, preserving options from other tabs.
	 *
	 * @param mixed $input Raw form values.
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( mixed $input ): array {
		if ( ! is_array( $input ) ) {
			return self::get_settings();
		}

		$current = self::get_settings();
		$tab     = isset( $input['_tab'] ) ? sanitize_key( (string) $input['_tab'] ) : 'all';

		if ( 'general' === $tab || 'all' === $tab ) {
			$current['enable_frontend_toggle'] = empty( $input['enable_frontend_toggle'] ) ? 0 : 1;
			$current['show_floating_toggle']   = empty( $input['show_floating_toggle'] ) ? 0 : 1;
			$current['default_script']         = ( isset( $input['default_script'] ) && 'cir' === $input['default_script'] ) ? 'cir' : 'lat';
		}

		if ( 'transliteration' === $tab || 'all' === $tab ) {
			$current['transliterate_titles']  = empty( $input['transliterate_titles'] ) ? 0 : 1;
			$current['transliterate_content'] = empty( $input['transliterate_content'] ) ? 0 : 1;
		}

		if ( 'seo' === $tab || 'all' === $tab ) {
			$current['enable_seo_slugs']    = empty( $input['enable_seo_slugs'] ) ? 0 : 1;
			$current['transliterate_media'] = empty( $input['transliterate_media'] ) ? 0 : 1;
			$current['dj_as_dj']            = empty( $input['dj_as_dj'] ) ? 0 : 1;
			$current['slug_separator']      = ( isset( $input['slug_separator'] ) && '_' === $input['slug_separator'] ) ? '_' : '-';
		}

		if ( 'advanced' === $tab || 'all' === $tab ) {
			$current['delete_data_on_uninstall'] = empty( $input['delete_data_on_uninstall'] ) ? 0 : 1;
		}

		return $current;
	}

	/**
	 * Enqueue admin stylesheet and script only on the plugin settings page.
	 */
	public static function enqueue_admin_assets( string $hook_suffix ): void {
		if ( 'settings_page_' . self::MENU_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'cyrlat-admin',
			CYRLAT_URL . 'assets/css/admin.css',
			array(),
			CYRLAT_VERSION
		);

		wp_enqueue_script(
			'cyrlat-admin',
			CYRLAT_URL . 'assets/js/admin.js',
			array(),
			CYRLAT_VERSION,
			true
		);

		wp_localize_script(
			'cyrlat-admin',
			'cyrlatAdminConfig',
			array(
				'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
				'previewNonce'    => wp_create_nonce( 'cyrlat_preview_nonce' ),
				'checkNonce'      => wp_create_nonce( 'cyrlat_check_slugs_nonce' ),
				'checkingLabel'   => __( 'Checking...', 'cyrillat-seo' ),
				'checkErrorLabel' => __( 'Could not check existing slugs.', 'cyrillat-seo' ),
				'allCleanLabel'   => __( 'All published and draft post/page slugs already match your SEO rules.', 'cyrillat-seo' ),
				'colTitle'        => __( 'Title', 'cyrillat-seo' ),
				'colCurrent'      => __( 'Current Slug', 'cyrillat-seo' ),
				'colSuggested'    => __( 'Suggested Slug', 'cyrillat-seo' ),
			)
		);
	}

	/**
	 * AJAX: Live transliteration & SEO slug preview using the actual PHP engine.
	 */
	public static function ajax_preview(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'cyrillat-seo' ) ), 403 );
		}

		check_ajax_referer( 'cyrlat_preview_nonce', 'nonce' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw      = isset( $_POST['text'] ) ? wp_unslash( (string) $_POST['text'] ) : '';
		$text     = sanitize_text_field( $raw );
		$settings = self::get_settings();
		$dj_as_dj = ! empty( $settings['dj_as_dj'] );
		$sep      = ( '_' === ( $settings['slug_separator'] ?? '-' ) ) ? '_' : '-';

		wp_send_json_success(
			array(
				'latin'    => Transliterator::cyrillic_to_latin( $text ),
				'cyrillic' => Transliterator::latin_to_cyrillic( $text ),
				'slug'     => Transliterator::to_seo_slug( $text, $dj_as_dj, $sep ),
			)
		);
	}

	/**
	 * AJAX: Scan existing posts and pages for slugs that differ from current SEO rules.
	 */
	public static function ajax_check_slugs(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'cyrillat-seo' ) ), 403 );
		}

		check_ajax_referer( 'cyrlat_check_slugs_nonce', 'nonce' );

		$settings = self::get_settings();
		$dj_as_dj = ! empty( $settings['dj_as_dj'] );
		$sep      = ( '_' === ( $settings['slug_separator'] ?? '-' ) ) ? '_' : '-';

		$posts = get_posts(
			array(
				'post_type'      => array( 'post', 'page' ),
				'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page' => 200,
				'fields'         => 'ids',
			)
		);

		$items = array();
		foreach ( $posts as $post_id ) {
			if ( wp_is_post_revision( $post_id ) ) {
				continue;
			}
			$post = get_post( $post_id );
			if ( ! $post || '' === $post->post_title ) {
				continue;
			}
			$suggested = Transliterator::to_seo_slug( wp_strip_all_tags( $post->post_title ), $dj_as_dj, $sep );
			if ( '' !== $suggested && $suggested !== $post->post_name ) {
				$items[] = array(
					'id'        => $post->ID,
					'title'     => $post->post_title,
					'current'   => $post->post_name,
					'suggested' => $suggested,
				);
			}
		}

		wp_send_json_success( array( 'items' => $items ) );
	}

	/**
	 * Handle bulk SEO slug regeneration for existing published/draft posts & pages.
	 */
	public static function handle_bulk_slugs(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'cyrillat-seo' ) );
		}

		check_admin_referer( 'cyrlat_bulk_slugs_action', 'cyrlat_bulk_nonce' );

		$settings = self::get_settings();
		$dj_as_dj = ! empty( $settings['dj_as_dj'] );
		$sep      = ( '_' === ( $settings['slug_separator'] ?? '-' ) ) ? '_' : '-';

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

			$new_slug = Transliterator::to_seo_slug( wp_strip_all_tags( $post->post_title ), $dj_as_dj, $sep );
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

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'         => self::MENU_SLUG,
					'tab'          => 'tools',
					'bulk_updated' => $updated,
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Handle JSON export of plugin settings.
	 */
	public static function handle_export_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to export settings.', 'cyrillat-seo' ) );
		}

		check_admin_referer( 'cyrlat_export_action', 'cyrlat_export_nonce' );

		$payload = wp_json_encode(
			array(
				'plugin'   => self::MENU_SLUG,
				'version'  => CYRLAT_VERSION,
				'settings' => self::get_settings(),
			),
			JSON_PRETTY_PRINT
		);

		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="cyrillat-seo-settings.json"' );
		header( 'X-Content-Type-Options: nosniff' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $payload;
		exit;
	}

	/**
	 * Handle JSON import of plugin settings.
	 */
	public static function handle_import_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to import settings.', 'cyrillat-seo' ) );
		}

		check_admin_referer( 'cyrlat_import_action', 'cyrlat_import_nonce' );

		$status = 'import_error';
		$err    = isset( $_FILES['import_file']['error'] ) ? (int) $_FILES['import_file']['error'] : UPLOAD_ERR_NO_FILE;
		$size   = isset( $_FILES['import_file']['size'] ) ? (int) $_FILES['import_file']['size'] : 0;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$tmp_name = isset( $_FILES['import_file']['tmp_name'] ) ? (string) $_FILES['import_file']['tmp_name'] : '';
		if ( UPLOAD_ERR_OK === $err && $size > 0 && $size <= 65536 && '' !== $tmp_name && is_uploaded_file( $tmp_name ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$raw  = (string) file_get_contents( $tmp_name );
			$data = json_decode( $raw, true );
			if ( JSON_ERROR_NONE === json_last_error() && is_array( $data ) && isset( $data['settings'] ) && is_array( $data['settings'] ) ) {
				$clean = self::sanitize_settings( array_merge( $data['settings'], array( '_tab' => 'all' ) ) );
				update_option( self::OPTION_NAME, $clean );
				$status = 'import_ok';
			}
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'          => self::MENU_SLUG,
					'tab'           => 'tools',
					'import_status' => $status,
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Reset plugin settings back to defaults.
	 */
	public static function handle_reset_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to reset settings.', 'cyrillat-seo' ) );
		}

		check_admin_referer( 'cyrlat_reset_action', 'cyrlat_reset_nonce' );

		update_option( self::OPTION_NAME, self::defaults() );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'  => self::MENU_SLUG,
					'tab'   => 'advanced',
					'reset' => '1',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Helper to render a toggle switch row.
	 */
	private static function render_toggle_row( string $key, string $title, string $desc, array $settings ): void {
		$checked = ! empty( $settings[ $key ] );
		?>
		<div class="wp-sr-row">
			<div class="wp-sr-row__info">
				<strong><?php echo esc_html( $title ); ?></strong>
				<span><?php echo esc_html( $desc ); ?></span>
			</div>
			<label class="wp-sr-switch">
				<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME . '[' . $key . ']' ); ?>" value="1" <?php checked( $checked ); ?>>
				<span class="wp-sr-switch__track" aria-hidden="true"></span>
			</label>
		</div>
		<?php
	}

	/**
	 * Helper to render a custom-styled dropdown synced with a hidden <select>.
	 *
	 * @param string                $select_id Target <select> element ID.
	 * @param array<string, string> $options   Value => label map.
	 * @param string                $current   Currently selected value.
	 */
	private static function render_dropdown( string $select_id, array $options, string $current ): void {
		$current_label = $options[ $current ] ?? (string) reset( $options );
		?>
		<div class="wp-sr-dropdown" data-target="<?php echo esc_attr( $select_id ); ?>">
			<button type="button" class="wp-sr-dropdown__trigger" aria-haspopup="listbox" aria-expanded="false">
				<span class="wp-sr-dropdown__label"><?php echo esc_html( $current_label ); ?></span>
				<svg class="wp-sr-dropdown__caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6l6-6"/></svg>
			</button>
			<ul class="wp-sr-dropdown__menu" role="listbox" hidden>
				<?php foreach ( $options as $val => $label ) : ?>
					<?php $is_sel = ( (string) $val === $current ); ?>
					<li role="presentation">
						<button type="button"
						        class="wp-sr-dropdown__option<?php echo $is_sel ? ' is-selected' : ''; ?>"
						        role="option"
						        data-value="<?php echo esc_attr( (string) $val ); ?>"
						        data-label="<?php echo esc_attr( $label ); ?>"
						        aria-selected="<?php echo $is_sel ? 'true' : 'false'; ?>">
							<span><?php echo esc_html( $label ); ?></span>
							<svg class="wp-sr-dropdown__check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5l10-10"/></svg>
						</button>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}

	/**
	 * Render Settings -> CyrilLat SEO dashboard.
	 */
	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tabs = array(
			'general'         => array( 'label' => __( 'General', 'cyrillat-seo' ), 'icon' => 'dashicons-admin-generic' ),
			'transliteration' => array( 'label' => __( 'Transliteration', 'cyrillat-seo' ), 'icon' => 'dashicons-translation' ),
			'seo'             => array( 'label' => __( 'SEO & URLs', 'cyrillat-seo' ), 'icon' => 'dashicons-admin-links' ),
			'tools'           => array( 'label' => __( 'Tools', 'cyrillat-seo' ), 'icon' => 'dashicons-admin-tools' ),
			'advanced'        => array( 'label' => __( 'Advanced', 'cyrillat-seo' ), 'icon' => 'dashicons-admin-settings' ),
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		if ( ! isset( $tabs[ $active_tab ] ) ) {
			$active_tab = 'general';
		}

		$settings = self::get_settings();
		$logo_url = CYRLAT_URL . 'assets/img/logo.jpg';

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$bulk_updated = isset( $_GET['bulk_updated'] ) ? absint( $_GET['bulk_updated'] ) : null;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$import_status = isset( $_GET['import_status'] ) ? sanitize_key( wp_unslash( $_GET['import_status'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$was_reset = isset( $_GET['reset'] ) && '1' === $_GET['reset'];
		?>
		<div class="wrap wp-sr-wrap">
			<header class="wp-sr-header">
				<div class="wp-sr-header__brand">
					<img class="wp-sr-header__logo" src="<?php echo esc_url( $logo_url ); ?>" width="44" height="44" alt="CyrilLat SEO">
					<div>
						<div class="wp-sr-header__title-row">
							<span class="wp-sr-header__title"><?php esc_html_e( 'CyrilLat SEO', 'cyrillat-seo' ); ?></span>
							<span class="wp-sr-version">v<?php echo esc_html( CYRLAT_VERSION ); ?></span>
						</div>
						<p class="wp-sr-header__desc"><?php esc_html_e( 'Manage Serbian transliteration and SEO-friendly URLs.', 'cyrillat-seo' ); ?></p>
					</div>
				</div>
				<div class="wp-sr-header__meta">
					<a class="wp-sr-doc-link" href="<?php echo esc_url( self::DOCS_URL ); ?>" target="_blank" rel="noopener noreferrer">
						<span class="dashicons dashicons-book" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Documentation', 'cyrillat-seo' ); ?></span>
					</a>
				</div>
			</header>

			<nav class="wp-sr-nav" aria-label="<?php esc_attr_e( 'Plugin sections', 'cyrillat-seo' ); ?>">
				<?php foreach ( $tabs as $slug => $tab ) : ?>
					<?php
					$url = add_query_arg(
						array(
							'page' => self::MENU_SLUG,
							'tab'  => $slug,
						),
						admin_url( 'options-general.php' )
					);
					?>
					<a href="<?php echo esc_url( $url ); ?>"
					   class="wp-sr-nav__item<?php echo $active_tab === $slug ? ' is-active' : ''; ?>"
					   aria-current="<?php echo $active_tab === $slug ? 'page' : 'false'; ?>">
						<span class="dashicons <?php echo esc_attr( $tab['icon'] ); ?>" aria-hidden="true"></span>
						<span><?php echo esc_html( $tab['label'] ); ?></span>
					</a>
				<?php endforeach; ?>
			</nav>

			<h1 class="screen-reader-text"><?php esc_html_e( 'CyrilLat SEO', 'cyrillat-seo' ); ?></h1>

			<?php if ( null !== $bulk_updated ) : ?>
				<div class="notice notice-success is-dismissible"><p>
					<?php
					/* translators: %d: number of updated post slugs */
					printf( esc_html__( 'Bulk regeneration complete. Updated %d post/page slug(s).', 'cyrillat-seo' ), (int) $bulk_updated );
					?>
				</p></div>
			<?php endif; ?>
			<?php if ( 'import_ok' === $import_status ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings imported successfully.', 'cyrillat-seo' ); ?></p></div>
			<?php elseif ( 'import_error' === $import_status ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Invalid settings file. Please upload a valid JSON export from this plugin.', 'cyrillat-seo' ); ?></p></div>
			<?php endif; ?>
			<?php if ( $was_reset ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'All plugin settings have been restored to defaults.', 'cyrillat-seo' ); ?></p></div>
			<?php endif; ?>

			<div class="wp-sr-body">
				<?php
				if ( 'general' === $active_tab ) {
					self::render_tab_general( $settings );
				} elseif ( 'transliteration' === $active_tab ) {
					self::render_tab_transliteration( $settings );
				} elseif ( 'seo' === $active_tab ) {
					self::render_tab_seo( $settings );
				} elseif ( 'tools' === $active_tab ) {
					self::render_tab_tools();
				} else {
					self::render_tab_advanced( $settings );
				}
				?>
			</div>
		</div>

		<div class="wp-sr-modal" id="wpSrConfirmModal" role="dialog" aria-modal="true" aria-labelledby="wpSrModalTitle" aria-describedby="wpSrModalDesc" hidden>
			<div class="wp-sr-modal__panel">
				<h3 id="wpSrModalTitle"></h3>
				<p id="wpSrModalDesc"></p>
				<div class="wp-sr-modal__actions">
					<button type="button" class="wp-sr-btn wp-sr-btn--secondary" id="wpSrModalCancel"><?php esc_html_e( 'Cancel', 'cyrillat-seo' ); ?></button>
					<button type="button" class="wp-sr-btn wp-sr-btn--primary" id="wpSrModalConfirm"><?php esc_html_e( 'Confirm', 'cyrillat-seo' ); ?></button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Tab 1: General.
	 */
	private static function render_tab_general( array $settings ): void {
		?>
		<div class="wp-sr-card">
			<div class="wp-sr-card__head">
				<h2><?php esc_html_e( 'Current Status', 'cyrillat-seo' ); ?></h2>
				<p><?php esc_html_e( 'Overview of active transliteration and SEO behavior.', 'cyrillat-seo' ); ?></p>
			</div>
			<div class="wp-sr-status-grid">
				<div class="wp-sr-stat">
					<span><?php esc_html_e( 'Frontend Switcher', 'cyrillat-seo' ); ?></span>
					<strong><?php echo ! empty( $settings['enable_frontend_toggle'] ) ? esc_html__( 'Enabled', 'cyrillat-seo' ) : esc_html__( 'Disabled', 'cyrillat-seo' ); ?></strong>
				</div>
				<div class="wp-sr-stat">
					<span><?php esc_html_e( 'Default Visitor Script', 'cyrillat-seo' ); ?></span>
					<strong><?php echo 'cir' === $settings['default_script'] ? esc_html__( 'Cyrillic (Ћирилица)', 'cyrillat-seo' ) : esc_html__( 'Latin (Latinica)', 'cyrillat-seo' ); ?></strong>
				</div>
				<div class="wp-sr-stat">
					<span><?php esc_html_e( 'Automatic SEO Slugs', 'cyrillat-seo' ); ?></span>
					<strong><?php echo ! empty( $settings['enable_seo_slugs'] ) ? esc_html__( 'Enabled for new & saved content', 'cyrillat-seo' ) : esc_html__( 'Disabled', 'cyrillat-seo' ); ?></strong>
				</div>
				<div class="wp-sr-stat">
					<span><?php esc_html_e( 'Shortcode', 'cyrillat-seo' ); ?></span>
					<strong><code>[cyrlat_script_toggle]</code></strong>
				</div>
			</div>
		</div>

		<form method="post" action="options.php" class="wp-sr-card">
			<?php settings_fields( 'cyrlat_group' ); ?>
			<input type="hidden" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[_tab]" value="general">
			<div class="wp-sr-card__head">
				<h2><?php esc_html_e( 'General Settings', 'cyrillat-seo' ); ?></h2>
				<p><?php esc_html_e( 'Enable visitor script switching and choose the default display script.', 'cyrillat-seo' ); ?></p>
			</div>

			<?php
			self::render_toggle_row(
				'enable_frontend_toggle',
				__( 'Enable Frontend Script Switcher', 'cyrillat-seo' ),
				__( 'Allow visitors to switch rendered pages between Cyrillic and Latin using cookies or ?pismo=lat|cir.', 'cyrillat-seo' ),
				$settings
			);
			self::render_toggle_row(
				'show_floating_toggle',
				__( 'Show Floating Lat / Ћир Switcher', 'cyrillat-seo' ),
				__( 'Display a compact floating toggle pill in the bottom-right corner of public pages.', 'cyrillat-seo' ),
				$settings
			);
			?>

			<div class="wp-sr-row">
				<div class="wp-sr-row__info">
					<strong><label for="cyrlat_default_script"><?php esc_html_e( 'Default Visitor Script', 'cyrillat-seo' ); ?></label></strong>
					<span><?php esc_html_e( 'Initial script shown to first-time visitors before they choose a preference.', 'cyrillat-seo' ); ?></span>
				</div>
				<select id="cyrlat_default_script" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[default_script]" hidden>
					<option value="lat" <?php selected( 'lat', $settings['default_script'] ); ?>><?php esc_html_e( 'Latin (Latinica)', 'cyrillat-seo' ); ?></option>
					<option value="cir" <?php selected( 'cir', $settings['default_script'] ); ?>><?php esc_html_e( 'Cyrillic (Ћирилица)', 'cyrillat-seo' ); ?></option>
				</select>
				<?php
				self::render_dropdown(
					'cyrlat_default_script',
					array(
						'lat' => __( 'Latin (Latinica)', 'cyrillat-seo' ),
						'cir' => __( 'Cyrillic (Ћирилица)', 'cyrillat-seo' ),
					),
					(string) $settings['default_script']
				);
				?>
			</div>

			<div class="wp-sr-footer-bar">
				<button type="submit" class="wp-sr-btn wp-sr-btn--primary"><?php esc_html_e( 'Save Changes', 'cyrillat-seo' ); ?></button>
			</div>
		</form>
		<?php
	}

	/**
	 * Tab 2: Transliteration.
	 */
	private static function render_tab_transliteration( array $settings ): void {
		$sample = 'Ћирилични наслов за WordPress — Ђорђе и Љубица';
		$dj     = ! empty( $settings['dj_as_dj'] );
		$sep    = ( '_' === ( $settings['slug_separator'] ?? '-' ) ) ? '_' : '-';
		?>
		<form method="post" action="options.php" class="wp-sr-card">
			<?php settings_fields( 'cyrlat_group' ); ?>
			<input type="hidden" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[_tab]" value="transliteration">
			<div class="wp-sr-card__head">
				<h2><?php esc_html_e( 'Content Transliteration Scope', 'cyrillat-seo' ); ?></h2>
				<p><?php esc_html_e( 'Choose which frontend elements are converted when Cyrillic <-> Latin switching is active.', 'cyrillat-seo' ); ?></p>
			</div>

			<?php
			self::render_toggle_row(
				'transliterate_titles',
				__( 'Transliterate Post & Page Titles', 'cyrillat-seo' ),
				__( 'Convert post headings and browser document <title> tags to the active visitor script.', 'cyrillat-seo' ),
				$settings
			);
			self::render_toggle_row(
				'transliterate_content',
				__( 'Transliterate Content, Excerpts & Menus', 'cyrillat-seo' ),
				__( 'Convert visible text while automatically skipping HTML attributes, entities, <script>, <style>, <code>, and <pre>.', 'cyrillat-seo' ),
				$settings
			);
			?>

			<div class="wp-sr-footer-bar">
				<button type="submit" class="wp-sr-btn wp-sr-btn--primary"><?php esc_html_e( 'Save Changes', 'cyrillat-seo' ); ?></button>
			</div>
		</form>

		<div class="wp-sr-card">
			<div class="wp-sr-card__head">
				<h2><?php esc_html_e( 'Live PHP Transliteration Preview', 'cyrillat-seo' ); ?></h2>
				<p><?php esc_html_e( 'Runs directly through the plugin\'s PHP Transliterator engine (digraphs Љ/Њ/Џ, Đ/đ, Č/č, Ć/ć, Ž/ž, Š/š).', 'cyrillat-seo' ); ?></p>
			</div>
			<div class="wp-sr-preview-controls">
				<input type="text" id="cyrlatPreviewInput" class="wp-sr-input wp-sr-input--full" value="<?php echo esc_attr( $sample ); ?>" aria-label="<?php esc_attr_e( 'Input text to preview', 'cyrillat-seo' ); ?>">
				<button type="button" id="cyrlatPreviewBtn" class="wp-sr-btn wp-sr-btn--secondary"><?php esc_html_e( 'Run Preview', 'cyrillat-seo' ); ?></button>
			</div>
			<div class="wp-sr-preview-grid">
				<div class="wp-sr-preview-cell">
					<span><?php esc_html_e( 'Latin Output', 'cyrillat-seo' ); ?></span>
					<code id="cyrlatPreviewLat"><?php echo esc_html( Transliterator::cyrillic_to_latin( $sample ) ); ?></code>
				</div>
				<div class="wp-sr-preview-cell">
					<span><?php esc_html_e( 'Cyrillic Output', 'cyrillat-seo' ); ?></span>
					<code id="cyrlatPreviewCir"><?php echo esc_html( Transliterator::latin_to_cyrillic( $sample ) ); ?></code>
				</div>
				<div class="wp-sr-preview-cell">
					<span><?php esc_html_e( 'SEO Slug', 'cyrillat-seo' ); ?></span>
					<code id="cyrlatPreviewSlug">/<?php echo esc_html( Transliterator::to_seo_slug( $sample, $dj, $sep ) ); ?></code>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Tab 3: SEO & URLs.
	 */
	private static function render_tab_seo( array $settings ): void {
		?>
		<form method="post" action="options.php" class="wp-sr-card">
			<?php settings_fields( 'cyrlat_group' ); ?>
			<input type="hidden" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[_tab]" value="seo">
			<div class="wp-sr-card__head">
				<h2><?php esc_html_e( 'SEO & Permalink Rules', 'cyrillat-seo' ); ?></h2>
				<p><?php esc_html_e( 'Enforces lowercase ASCII URLs for new and edited content. Existing published URLs remain untouched unless you run the Bulk tool.', 'cyrillat-seo' ); ?></p>
			</div>

			<?php
			self::render_toggle_row(
				'enable_seo_slugs',
				__( 'Automatic SEO URL Slugs', 'cyrillat-seo' ),
				__( 'Transliterate Cyrillic and Serbian Latin characters into clean lowercase ASCII permalinks on save.', 'cyrillat-seo' ),
				$settings
			);
			self::render_toggle_row(
				'transliterate_media',
				__( 'Transliterate Uploaded Media Filenames', 'cyrillat-seo' ),
				__( 'Convert Serbian characters in uploaded image and document filenames to ASCII (prevents percent-encoded URLs).', 'cyrillat-seo' ),
				$settings
			);
			self::render_toggle_row(
				'dj_as_dj',
				__( 'Normalize Đ / đ as "dj"', 'cyrillat-seo' ),
				__( 'Recommended for Serbian SEO (e.g. Đorđe -> djordje). Turn off to map đ -> d.', 'cyrillat-seo' ),
				$settings
			);
			?>

			<div class="wp-sr-row">
				<div class="wp-sr-row__info">
					<strong><label for="cyrlat_slug_separator"><?php esc_html_e( 'URL Word Separator', 'cyrillat-seo' ); ?></label></strong>
					<span><?php esc_html_e( 'Hyphens (-) are recommended by search engines; underscores (_) are optional.', 'cyrillat-seo' ); ?></span>
				</div>
				<select id="cyrlat_slug_separator" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[slug_separator]" hidden>
					<option value="-" <?php selected( '-', $settings['slug_separator'] ); ?>><?php esc_html_e( 'Hyphen (-) — Recommended', 'cyrillat-seo' ); ?></option>
					<option value="_" <?php selected( '_', $settings['slug_separator'] ); ?>><?php esc_html_e( 'Underscore (_)', 'cyrillat-seo' ); ?></option>
				</select>
				<?php
				self::render_dropdown(
					'cyrlat_slug_separator',
					array(
						'-' => __( 'Hyphen (-) — Recommended', 'cyrillat-seo' ),
						'_' => __( 'Underscore (_)', 'cyrillat-seo' ),
					),
					(string) $settings['slug_separator']
				);
				?>
			</div>

			<div class="wp-sr-footer-bar">
				<button type="submit" class="wp-sr-btn wp-sr-btn--primary"><?php esc_html_e( 'Save Changes', 'cyrillat-seo' ); ?></button>
			</div>
		</form>
		<?php
	}

	/**
	 * Tab 4: Tools.
	 */
	private static function render_tab_tools(): void {
		?>
		<div class="wp-sr-card">
			<div class="wp-sr-card__head">
				<h2><?php esc_html_e( 'Check Existing Slugs', 'cyrillat-seo' ); ?></h2>
				<p><?php esc_html_e( 'Scan published and draft posts/pages to see which URLs do not match your current SEO rules (read-only).', 'cyrillat-seo' ); ?></p>
			</div>
			<button type="button" id="cyrlatCheckSlugsBtn" class="wp-sr-btn wp-sr-btn--secondary"><?php esc_html_e( 'Scan Existing Slugs', 'cyrillat-seo' ); ?></button>
			<div id="cyrlatCheckSlugsResult"></div>
		</div>

		<div class="wp-sr-split">
			<div class="wp-sr-card">
				<div class="wp-sr-card__head">
					<h2><?php esc_html_e( 'Bulk Regenerate SEO Slugs', 'cyrillat-seo' ); ?></h2>
					<p><?php esc_html_e( 'Rewrite post and page slugs to match their titles using your active transliteration rules.', 'cyrillat-seo' ); ?></p>
				</div>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="cyrlat_bulk_slugs">
					<?php wp_nonce_field( 'cyrlat_bulk_slugs_action', 'cyrlat_bulk_nonce' ); ?>
					<button type="button"
					        class="wp-sr-btn wp-sr-btn--primary"
					        data-wp-sr-confirm
					        data-confirm-title="<?php esc_attr_e( 'Regenerate all post and page slugs?', 'cyrillat-seo' ); ?>"
					        data-confirm-desc="<?php esc_attr_e( 'This updates post_name for existing posts and pages whose slug differs from their transliterated title. Changing published URLs can affect existing backlinks if no redirects are configured.', 'cyrillat-seo' ); ?>"
					        data-confirm-ok="<?php esc_attr_e( 'Regenerate Slugs', 'cyrillat-seo' ); ?>"
					        data-confirm-style="wp-sr-btn--primary">
						<?php esc_html_e( 'Regenerate All Slugs', 'cyrillat-seo' ); ?>
					</button>
				</form>
			</div>

			<div class="wp-sr-card">
				<div class="wp-sr-card__head">
					<h2><?php esc_html_e( 'Export / Import Settings', 'cyrillat-seo' ); ?></h2>
					<p><?php esc_html_e( 'Back up your plugin configuration as JSON or import it into another WordPress site.', 'cyrillat-seo' ); ?></p>
				</div>
				<div class="wp-sr-btn-row">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="cyrlat_export_settings">
						<?php wp_nonce_field( 'cyrlat_export_action', 'cyrlat_export_nonce' ); ?>
						<button type="submit" class="wp-sr-btn wp-sr-btn--secondary"><?php esc_html_e( 'Export JSON', 'cyrillat-seo' ); ?></button>
					</form>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" id="wpSrImportForm">
						<input type="hidden" name="action" value="cyrlat_import_settings">
						<?php wp_nonce_field( 'cyrlat_import_action', 'cyrlat_import_nonce' ); ?>
						<input type="file" name="import_file" id="wpSrImportFile" accept=".json,application/json" hidden>
						<button type="button" class="wp-sr-btn wp-sr-btn--secondary" id="wpSrImportBtn"><?php esc_html_e( 'Import JSON', 'cyrillat-seo' ); ?></button>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Tab 5: Advanced.
	 */
	private static function render_tab_advanced( array $settings ): void {
		?>
		<div class="wp-sr-card">
			<div class="wp-sr-card__head">
				<h2><?php esc_html_e( 'Hooks, Shortcodes & Query Parameters', 'cyrillat-seo' ); ?></h2>
				<p><?php esc_html_e( 'Integration points exposed by the plugin for themes and developers.', 'cyrillat-seo' ); ?></p>
			</div>
			<div class="wp-sr-status-grid">
				<div class="wp-sr-stat">
					<span><?php esc_html_e( 'Shortcode', 'cyrillat-seo' ); ?></span>
					<strong><code>[cyrlat_script_toggle]</code></strong>
				</div>
				<div class="wp-sr-stat">
					<span><?php esc_html_e( 'URL Query Switch', 'cyrillat-seo' ); ?></span>
					<strong><code>?pismo=lat | ?pismo=cir</code></strong>
				</div>
				<div class="wp-sr-stat">
					<span><?php esc_html_e( 'Slug Hooks', 'cyrillat-seo' ); ?></span>
					<strong><code>sanitize_title, sanitize_file_name</code></strong>
				</div>
			</div>
		</div>

		<form method="post" action="options.php" class="wp-sr-card">
			<?php settings_fields( 'cyrlat_group' ); ?>
			<input type="hidden" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[_tab]" value="advanced">
			<div class="wp-sr-card__head">
				<h2><?php esc_html_e( 'Data Handling', 'cyrillat-seo' ); ?></h2>
				<p><?php esc_html_e( 'Configure what happens to saved plugin options if you uninstall the plugin.', 'cyrillat-seo' ); ?></p>
			</div>
			<?php
			self::render_toggle_row(
				'delete_data_on_uninstall',
				__( 'Remove Settings on Uninstall', 'cyrillat-seo' ),
				__( 'Delete cyrlat_settings from wp_options when the plugin is deleted from WordPress.', 'cyrillat-seo' ),
				$settings
			);
			?>
			<div class="wp-sr-footer-bar">
				<button type="submit" class="wp-sr-btn wp-sr-btn--primary"><?php esc_html_e( 'Save Changes', 'cyrillat-seo' ); ?></button>
			</div>
		</form>

		<div class="wp-sr-card wp-sr-card--danger">
			<div class="wp-sr-card__head">
				<h2><?php esc_html_e( 'Reset Plugin Settings', 'cyrillat-seo' ); ?></h2>
				<p><?php esc_html_e( 'Restore all plugin options back to their factory defaults. Post slugs in the database are not affected.', 'cyrillat-seo' ); ?></p>
			</div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="cyrlat_reset_settings">
				<?php wp_nonce_field( 'cyrlat_reset_action', 'cyrlat_reset_nonce' ); ?>
				<button type="button"
				        class="wp-sr-btn wp-sr-btn--danger"
				        data-wp-sr-confirm
				        data-confirm-title="<?php esc_attr_e( 'Reset all plugin settings?', 'cyrillat-seo' ); ?>"
				        data-confirm-desc="<?php esc_attr_e( 'This will overwrite your current General, Transliteration, SEO, and Advanced options with the default configuration.', 'cyrillat-seo' ); ?>"
				        data-confirm-ok="<?php esc_attr_e( 'Reset Settings', 'cyrillat-seo' ); ?>"
				        data-confirm-style="wp-sr-btn--danger">
					<?php esc_html_e( 'Reset to Defaults', 'cyrillat-seo' ); ?>
				</button>
			</form>
		</div>
		<?php
	}
}
