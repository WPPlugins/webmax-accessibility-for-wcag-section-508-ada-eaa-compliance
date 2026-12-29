<?php
/**
 * The public-facing functionality of the plugin.
 *
 * @package Web_Accessibility_By_WebMax
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Defines public hooks and widget script injection.
 *
 * @since 1.0.0
 */
class WebMax_Public {

	/**
	 * The ID of this plugin.
	 *
	 * @since  1.0.0
	 * @access private
	 * @var    string $plugin_name
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since  1.0.0
	 * @access private
	 * @var    string $version
	 */
	private $version;

	/**
	 * Request-scoped widget load decision.
	 *
	 * @since  1.0.0
	 * @access private
	 * @var    bool|null
	 */
	private $should_load = null;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since 1.0.0
	 * @param string $plugin_name The name of the plugin.
	 * @param string $version     The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Whether the widget should load on the front end.
	 *
	 * Requires a stored app_id. Uses initWidget success as the gate (cached).
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	private function should_load_widget() {
		if ( null !== $this->should_load ) {
			return $this->should_load;
		}

		// WebMax's authenticated automated check uses this request-only flag
		// to measure the same page without plugin output.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only rendering flag.
		$audit_mode = isset( $_GET['webmax_audit'] ) ? sanitize_key( wp_unslash( $_GET['webmax_audit'] ) ) : '';
		if ( 'without_widget' === $audit_mode ) {
			$this->should_load = false;
			return false;
		}

		$settings = WebMax::get_settings();
		$app_id   = isset( $settings['app_id'] ) ? sanitize_text_field( $settings['app_id'] ) : '';

		if ( '' === $app_id || ! WebMax::is_connected() ) {
			$this->should_load = false;
			return false;
		}

		$cache_key = 'webmax_init_active_' . md5( $app_id );
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			$this->should_load = (bool) $cached;
			return $this->should_load;
		}

		// 1.1.0: a status check (?check=1) that webmax.co does not count as a page view. In 1.0.1 this server-side
		// check was a full initWidget call, so it was counted like a visitor (up to once every 5 minutes).
		$init = WebMax_API::get_init_widget( $app_id, true );

		if ( is_wp_error( $init ) ) {
			$err    = $init->get_error_data();
			$paused = is_array( $err ) && isset( $err['status'] ) && 429 === (int) $err['status'];
			// A status check that answers "not now" (e.g. free plan paused at the cap, or license off) is a real answer.
			$paused = $paused || ( is_array( $err ) && isset( $err['data']['check'] ) && true === $err['data']['check'] && isset( $err['status'] ) && (int) $err['status'] < 500 );
			if ( $paused ) {
				// The server's decision: do not load, check again in 5 minutes.
				$this->should_load = false;
				set_transient( $cache_key, 0, 5 * MINUTE_IN_SECONDS );
				return false;
			}
			$this->should_load = WebMax::is_connected();
			set_transient( $cache_key, $this->should_load ? 1 : 0, 2 * MINUTE_IN_SECONDS );
			return $this->should_load;
		}

		$this->should_load = ! empty( $init['check'] )
			? ! empty( $init['success'] )
			: ( ! empty( $init['success'] ) && ! empty( $init['config'] ) );
		set_transient( $cache_key, $this->should_load ? 1 : 0, 5 * MINUTE_IN_SECONDS );

		return $this->should_load;
	}

	/**
	 * Enqueue the accessibility tool stylesheet (built output).
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function enqueue_styles() {
		if ( ! $this->should_load_widget() ) {
			return;
		}

		wp_enqueue_style(
			'webmax-accessibility-styles',
			WEBMAX_PLUGIN_URL . 'public/css/styles.css',
			array(),
			$this->version,
			'all'
		);
	}

	/**
	 * Enqueue the same-origin patched widget script in the footer.
	 *
	 * Query-string appId is required by the widget build, which reads it from
	 * document.currentScript.src.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function enqueue_scripts() {
		if ( ! $this->should_load_widget() ) {
			return;
		}

		$settings = WebMax::get_settings();
		$app_id   = isset( $settings['app_id'] ) ? sanitize_text_field( $settings['app_id'] ) : '';
		$script_url = WebMax_REST::get_widget_script_url( $app_id, WEBMAX_SCRIPT_VERSION );

		if ( empty( $script_url ) ) {
			return;
		}

		wp_enqueue_script(
			'webmax-accessibility-widget',
			$script_url,
			array(),
			WEBMAX_SCRIPT_VERSION,
			true
		);
	}
}
