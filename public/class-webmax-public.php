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

		// WebMax's authenticated comparison audit uses this request-only flag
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

		$init = WebMax_API::get_init_widget( $app_id );

		if ( is_wp_error( $init ) ) {
			$this->should_load = WebMax::is_connected();
			set_transient( $cache_key, $this->should_load ? 1 : 0, 2 * MINUTE_IN_SECONDS );
			return $this->should_load;
		}

		$this->should_load = ! empty( $init['success'] ) && ! empty( $init['config'] );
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
