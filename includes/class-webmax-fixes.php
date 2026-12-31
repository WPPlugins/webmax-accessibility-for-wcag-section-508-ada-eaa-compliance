<?php
/**
 * One-click changes: WordPress side (settings, page filter, preview, change log).
 *
 * Nothing stored in the site is edited. Changes are applied to the page as it is sent,
 * so turning a change off puts the page back as it was.
 *
 * @package Web_Accessibility_By_WebMax
 * @since   1.3.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One-click changes controller.
 *
 * @since 1.3.0
 */
class WebMax_Fixes {

	const OPTION_SETTINGS  = 'webmax_fixes_settings';
	const OPTION_LOG       = 'webmax_fixes_log';
	const LOG_CAP          = 200;
	const LOG_CAP_SETTINGS = 50;
	const MAX_PAGE_BYTES   = 2097152; // 2 MiB: bigger pages are left alone.
	const MENU_SLUG        = 'webmax-one-click-fixes';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'template_redirect', array( $this, 'maybe_start_buffer' ), 0 );
		// Priority 20: the parent WebMax menu is added at priority 10 by the plugin loader, which runs later.
		add_action( 'admin_menu', array( $this, 'add_menu' ), 20 );
		add_action( 'admin_post_webmax_fixes_save', array( $this, 'handle_save' ) );
		add_action( 'admin_post_webmax_fixes_preview', array( $this, 'handle_preview' ) );
		add_action( 'admin_post_webmax_fixes_clear_log', array( $this, 'handle_clear_log' ) );
	}

	/**
	 * Which changes are on. All off by default.
	 *
	 * @return array change id => bool
	 */
	public static function get_settings() {
		$saved = get_option( self::OPTION_SETTINGS, array() );
		$saved = is_array( $saved ) ? $saved : array();
		$out   = array();
		foreach ( WebMax_Fixes_Engine::fix_ids() as $id ) {
			$out[ $id ] = ! empty( $saved[ $id ] );
		}
		return $out;
	}

	/**
	 * Change ids that are switched on.
	 *
	 * @return string[]
	 */
	public static function enabled_ids() {
		return array_keys( array_filter( self::get_settings() ) );
	}

	/**
	 * Names and plain descriptions, for the screen.
	 *
	 * @return array
	 */
	public static function describe() {
		return array(
			WebMax_Fixes_Engine::FIX_LANGUAGE   => array(
				'title' => __( 'Page language', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				'desc'  => __( 'If a page does not say what language it is in, WebMax adds your site language, so screen readers can pick the right voice.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			),
			WebMax_Fixes_Engine::FIX_ICON_NAMES => array(
				'title' => __( 'Icon buttons and links with no name', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				'desc'  => __( 'WebMax gives icon-only buttons and links a name such as "Search" or "Menu" when it can tell what the icon is for. If it cannot tell, it leaves the icon alone and lists it for you.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			),
			WebMax_Fixes_Engine::FIX_LINK_TEXT  => array(
				'title' => __( 'Vague "Read more" links', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				'desc'  => __( 'WebMax gives links that only say "Read more" or "Learn more" a name that includes the title of what they open. The words on the screen do not change.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			),
			WebMax_Fixes_Engine::FIX_ALT_TEXT   => array(
				'title' => __( 'Missing image alt text', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				'desc'  => __( "WebMax adds alt text to images with no alt attribute by copying text already on the page, such as a figure caption, a link label, or the image's own title. It doesn't use AI or the file name. Please check the added alt text. Existing alt attributes (including empty ones) are left alone, and images with no usable text are listed for you.", 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			),
			WebMax_Fixes_Engine::FIX_CONTRAST   => array(
				'title' => __( 'Low text contrast (inline styles)', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				'desc'  => __( 'WebMax adjusts low-contrast text only when both text color and background color can be read from inline styles, aiming for WCAG AA with the smallest color change. Colors from stylesheets or images are left alone and listed for you.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			),
			WebMax_Fixes_Engine::FIX_FOCUS      => array(
				'title' => __( 'Keyboard focus outline', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				'desc'  => __( "WebMax adds a focus outline style for keyboard Tab navigation. It doesn't change the layout or override focus styles your theme already sets.", 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			),
		);
	}

	/**
	 * Translated labels passed to the engine; filterable.
	 *
	 * @return array
	 */
	private static function labels() {
		$labels = array(
			'menu'      => __( 'Menu', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'close'     => __( 'Close', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'search'    => __( 'Search', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'cart'      => __( 'Cart', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'next'      => __( 'Next', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'previous'  => __( 'Previous', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'play'      => __( 'Play', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'pause'     => __( 'Pause', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'email'     => __( 'Email', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'phone'     => __( 'Phone', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			/* translators: 1: the words shown on the link, 2: the title of the page it opens. */
			'vague'     => __( '%1$s about %2$s', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			/* translators: 1: the words shown on the link, 2: the title of the page it opens. */
			'vague_cta' => __( '%1$s to read about %2$s', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
		);
		return apply_filters( 'webmax_fixes_labels', $labels );
	}

	/**
	 * Run the engine on some HTML with the site's language.
	 *
	 * @param string   $html    Page HTML.
	 * @param string[] $enabled Change ids to run.
	 * @return array Engine result.
	 */
	public static function run_engine( $html, array $enabled ) {
		$lang = str_replace( '_', '-', (string) get_bloginfo( 'language' ) );
		// Multilingual plugins can supply the right language for the current page.
		$lang = (string) apply_filters( 'webmax_fixes_lang', $lang );
		return WebMax_Fixes_Engine::apply(
			$html,
			array(
				'enabled' => $enabled,
				'lang'    => $lang,
				'labels'  => self::labels(),
			)
		);
	}

	/**
	 * Start the page filter on public pages when at least one change is on.
	 *
	 * @return void
	 */
	public function maybe_start_buffer() {
		if ( ! self::enabled_ids() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only flag used by Preview to get the page without changes.
		if ( isset( $_GET['webmax_fixes'] ) && 'off' === sanitize_key( wp_unslash( $_GET['webmax_fixes'] ) ) ) {
			return;
		}
		if ( is_admin() || wp_doing_ajax() || is_feed() || is_robots() || is_trackback() || is_customize_preview() || wp_is_json_request() ) {
			return;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return;
		}
		ob_start( array( $this, 'process_buffer' ) );
	}

	/**
	 * Output buffer callback. Must never break a page: on any error or doubt, return the page untouched.
	 *
	 * @param string $html Page HTML.
	 * @return string
	 */
	public function process_buffer( $html ) {
		if ( ! is_string( $html ) || '' === $html || strlen( $html ) > self::MAX_PAGE_BYTES || false === stripos( $html, '<html' ) ) {
			return $html;
		}
		foreach ( headers_list() as $header ) {
			if ( 0 === stripos( $header, 'content-type:' ) && false === stripos( $header, 'html' ) ) {
				return $html;
			}
		}

		try {
			$result = self::run_engine( $html, self::enabled_ids() );
			if ( ! empty( $result['changes'] ) && ! ( function_exists( 'is_404' ) && is_404() ) ) {
				self::log_changes( $result['changes'], self::current_path() );
			}
			return is_string( $result['html'] ) ? $result['html'] : $html;
		} catch ( \Throwable $e ) {
			return $html;
		}
	}

	/**
	 * Path only (query string stripped) of the current request, for the change log.
	 * Stripping query strings prevents anonymous visitors from flooding the log with ?utm_ params.
	 *
	 * @return string
	 */
	public static function current_path() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$path = parse_url( $uri, PHP_URL_PATH ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- works in CLI stubs too.
		if ( ! is_string( $path ) || '' === $path ) {
			$path = '/';
		}
		return substr( $path, 0, 200 );
	}

	/**
	 * Add new change-log entries. The same change on the same page path is written once.
	 * Admin setting entries are retained separately from page entries so public visits cannot
	 * push out the admin audit trail.
	 *
	 * @param array  $changes Engine changes.
	 * @param string $page    Page path.
	 * @param string $source  'page' or 'setting:*'.
	 * @return void
	 */
	public static function log_changes( array $changes, $page, $source = 'page' ) {
		// Normalize page paths (strip any query string) for public page entries.
		if ( 'page' === $source ) {
			$parsed = parse_url( (string) $page, PHP_URL_PATH ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url
			$page   = ( is_string( $parsed ) && '' !== $parsed ) ? substr( $parsed, 0, 200 ) : '/';
		}

		$log   = self::get_log();
		$known = array();
		foreach ( $log as $row ) {
			if ( isset( $row['hash'] ) ) {
				$known[ $row['hash'] ] = true;
			}
		}
		$added = false;
		foreach ( $changes as $c ) {
			$hash = md5( $source . '|' . $page . '|' . $c['fix'] . '|' . $c['before'] . '|' . $c['after'] );
			if ( isset( $known[ $hash ] ) ) {
				continue;
			}
			$known[ $hash ] = true;
			$log[]          = array(
				'time'   => gmdate( 'Y-m-d H:i:s' ) . ' UTC',
				'fix'    => (string) $c['fix'],
				'page'   => (string) $page,
				'before' => substr( (string) $c['before'], 0, 200 ),
				'after'  => substr( (string) $c['after'], 0, 200 ),
				'source' => $source,
				'hash'   => $hash,
			);
			$added          = true;
		}
		if ( ! $added ) {
			return;
		}

		// Trim while preserving admin setting entries (never evicted by public page entries).
		if ( count( $log ) > self::LOG_CAP ) {
			$setting_indices = array();
			$page_indices    = array();
			foreach ( $log as $idx => $row ) {
				$src = isset( $row['source'] ) ? (string) $row['source'] : 'page';
				if ( 0 === strpos( $src, 'setting' ) ) {
					$setting_indices[] = $idx;
				} else {
					$page_indices[] = $idx;
				}
			}
			if ( count( $setting_indices ) > self::LOG_CAP_SETTINGS ) {
				$setting_indices = array_slice( $setting_indices, -self::LOG_CAP_SETTINGS );
			}
			$max_pages = max( 0, self::LOG_CAP - count( $setting_indices ) );
			if ( count( $page_indices ) > $max_pages ) {
				$page_indices = array_slice( $page_indices, -$max_pages );
			}
			$keep = array_flip( array_merge( $setting_indices, $page_indices ) );
			$trimmed = array();
			foreach ( $log as $idx => $row ) {
				if ( isset( $keep[ $idx ] ) ) {
					$trimmed[] = $row;
				}
			}
			$log = $trimmed;
		}
		update_option( self::OPTION_LOG, $log, false );
	}

	/**
	 * Read the change log.
	 *
	 * @return array[]
	 */
	public static function get_log() {
		$log = get_option( self::OPTION_LOG, array() );
		return is_array( $log ) ? array_values( $log ) : array();
	}

	/**
	 * Add the admin page under the WebMax menu.
	 *
	 * @return void
	 */
	public function add_menu() {
		add_submenu_page(
			'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance',
			__( 'WebMax one-click changes', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			__( 'One-click changes', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Draw the admin page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings = self::get_settings();
		$describe = self::describe();
		$log      = array_reverse( self::get_log() );
		$preview  = get_transient( 'webmax_fixes_preview_' . get_current_user_id() );
		include WEBMAX_PLUGIN_DIR . 'admin/partials/webmax-fixes-page.php';
	}

	/**
	 * Save the on/off switches. Switching a change off puts pages back as they were.
	 * Also attempts to clear common WordPress page caches when present.
	 *
	 * @return void
	 */
	public function handle_save() {
		$this->guard( 'webmax_fixes_save' );
		$old = self::get_settings();
		$new = array();
		foreach ( WebMax_Fixes_Engine::fix_ids() as $id ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in guard().
			$new[ $id ] = ! empty( $_POST['fixes'][ $id ] );
		}
		update_option( self::OPTION_SETTINGS, $new, false );

		$user    = wp_get_current_user();
		$changes = array();
		foreach ( $new as $id => $on ) {
			if ( $on !== $old[ $id ] ) {
				$changes[] = array(
					'fix'    => $id,
					'before' => $old[ $id ] ? 'on' : 'off',
					'after'  => ( $on ? 'on' : 'off' ) . ' (by ' . $user->user_login . ')',
				);
			}
		}
		if ( $changes ) {
			// Setting changes are always logged (time makes each one unique).
			self::log_changes( $changes, '(settings)', 'setting:' . microtime( true ) );
		}

		self::maybe_clear_page_caches( $new, $old );
		$this->back( 'saved' );
	}

	/**
	 * Clear common WordPress page caches when those plugins are installed, so toggling a change
	 * takes effect right away. Fails safe on any third-party error.
	 *
	 * @param array $new New settings.
	 * @param array $old Previous settings.
	 * @return void
	 */
	public static function maybe_clear_page_caches( array $new = array(), array $old = array() ) {
		try {
			if ( function_exists( 'wp_cache_clear_cache' ) ) {
				wp_cache_clear_cache();
			}
			if ( function_exists( 'w3tc_flush_all' ) ) {
				w3tc_flush_all();
			}
			if ( function_exists( 'rocket_clean_domain' ) ) {
				rocket_clean_domain();
			}
			if ( function_exists( 'wpfc_clear_all_cache' ) ) {
				wpfc_clear_all_cache( true );
			}
			if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
				sg_cachepress_purge_cache();
			}
			if ( class_exists( 'autoptimizeCache' ) && method_exists( 'autoptimizeCache', 'clearall' ) ) {
				autoptimizeCache::clearall();
			}
			if ( function_exists( 'do_action' ) ) {
				do_action( 'litespeed_purge_all' );
				do_action( 'webmax_fixes_settings_saved', $new, $old );
			}
		} catch ( \Throwable $e ) {
			// Never break settings save if a cache plugin throws.
		}
	}

	/**
	 * Preview: fetch this site's home page once, without changes, and list what WebMax would change.
	 * Only talks to this same site. Nothing is changed or sent anywhere else.
	 *
	 * @return void
	 */
	public function handle_preview() {
		$this->guard( 'webmax_fixes_preview' );
		$url       = add_query_arg( 'webmax_fixes', 'off', home_url( '/' ) );
		$sslverify = ( 0 === stripos( $url, 'https://' ) );
		$response  = wp_safe_remote_get(
			$url,
			array(
				'timeout'     => 10,
				'redirection' => 1,
				'sslverify'   => $sslverify,
			)
		);
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			set_transient( 'webmax_fixes_preview_' . get_current_user_id(), array( 'error' => true ), 10 * MINUTE_IN_SECONDS );
			$this->back( 'preview' );
		}
		$body = (string) wp_remote_retrieve_body( $response );
		try {
			$result = self::run_engine( substr( $body, 0, self::MAX_PAGE_BYTES ), WebMax_Fixes_Engine::fix_ids() );
		} catch ( \Throwable $e ) {
			set_transient( 'webmax_fixes_preview_' . get_current_user_id(), array( 'error' => true ), 10 * MINUTE_IN_SECONDS );
			$this->back( 'preview' );
		}
		set_transient(
			'webmax_fixes_preview_' . get_current_user_id(),
			array(
				'error'   => false,
				'url'     => home_url( '/' ),
				'changes' => array_slice( $result['changes'], 0, 100 ),
				'skipped' => array_slice( $result['skipped'], 0, 100 ),
				'total'   => count( $result['changes'] ),
			),
			10 * MINUTE_IN_SECONDS
		);
		$this->back( 'preview' );
	}

	/**
	 * Clear the change log.
	 *
	 * @return void
	 */
	public function handle_clear_log() {
		$this->guard( 'webmax_fixes_clear_log' );
		delete_option( self::OPTION_LOG );
		$this->back( 'cleared' );
	}

	/**
	 * Permission and nonce check for admin-post actions.
	 *
	 * @param string $action Nonce action.
	 * @return void
	 */
	private function guard( $action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * Back to the one-click changes page.
	 *
	 * @param string $notice Notice key.
	 * @return void
	 */
	private function back( $notice ) {
		wp_safe_redirect( add_query_arg( array( 'page' => self::MENU_SLUG, 'notice' => $notice ), admin_url( 'admin.php' ) ) );
		exit;
	}
}
