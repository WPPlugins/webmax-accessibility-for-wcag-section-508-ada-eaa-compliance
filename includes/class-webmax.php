<?php
/**
 * Core plugin class.
 *
 * @package Web_Accessibility_By_WebMax
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The core plugin class.
 *
 * Defines internationalization, admin hooks, and public hooks.
 *
 * @since 1.0.0
 */
class WebMax {

	/**
	 * The loader responsible for maintaining and registering hooks.
	 *
	 * @since  1.0.0
	 * @access protected
	 * @var    WebMax_Loader $loader
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @since  1.0.0
	 * @access protected
	 * @var    string $plugin_name
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @since  1.0.0
	 * @access protected
	 * @var    string $version
	 */
	protected $version;

	/**
	 * Initialize the plugin and set its properties.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->plugin_name = 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance';
		$this->version     = WEBMAX_VERSION;

		$this->load_dependencies();
		$this->set_locale();
		$this->define_admin_hooks();
		$this->define_public_hooks();
	}

	/**
	 * Load required dependencies.
	 *
	 * @since  1.0.0
	 * @access private
	 * @return void
	 */
	private function load_dependencies() {
		$this->loader = new WebMax_Loader();
	}

	/**
	 * Define the locale for internationalization.
	 *
	 * @since  1.0.0
	 * @access private
	 * @return void
	 */
	private function set_locale() {
		$plugin_i18n = new WebMax_i18n();
		$this->loader->add_action( 'plugins_loaded', $plugin_i18n, 'load_plugin_textdomain' );
	}

	/**
	 * Register all of the hooks related to the admin area.
	 *
	 * @since  1.0.0
	 * @access private
	 * @return void
	 */
	private function define_admin_hooks() {
		$plugin_admin = new WebMax_Admin( $this->plugin_name, $this->version );

		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );
		$this->loader->add_action( 'admin_menu', $plugin_admin, 'add_plugin_admin_menu' );
		$this->loader->add_action( 'admin_init', $plugin_admin, 'register_settings' );
		$this->loader->add_action( 'admin_init', $plugin_admin, 'maybe_activation_redirect' );
		$this->loader->add_action( 'admin_notices', $plugin_admin, 'render_connect_notice' );
		$this->loader->add_action( 'wp_ajax_webmax_dismiss_connect_notice', $plugin_admin, 'ajax_dismiss_connect_notice' );

		$this->loader->add_action( 'wp_ajax_webmax_save_settings', $plugin_admin, 'ajax_save_settings' );
		$this->loader->add_action( 'wp_ajax_webmax_connect_account', $plugin_admin, 'ajax_connect_account' );
		$this->loader->add_action( 'wp_ajax_webmax_disconnect_account', $plugin_admin, 'ajax_disconnect_account' );
		$this->loader->add_action( 'wp_ajax_webmax_fetch_statement', $plugin_admin, 'ajax_fetch_statement' );
		$this->loader->add_action( 'wp_ajax_webmax_load_remote_settings', $plugin_admin, 'ajax_load_remote_settings' );
		$this->loader->add_action( 'wp_ajax_webmax_create_checkout', $plugin_admin, 'ajax_create_checkout' );
		$this->loader->add_action( 'wp_ajax_webmax_create_portal', $plugin_admin, 'ajax_create_portal' );
		$this->loader->add_action( 'wp_ajax_webmax_refresh_subscription', $plugin_admin, 'ajax_refresh_subscription' );
		$this->loader->add_action( 'wp_ajax_webmax_run_dashboard_audit', $plugin_admin, 'ajax_run_dashboard_audit' );
	}

	/**
	 * Register all of the hooks related to the public-facing side.
	 *
	 * @since  1.0.0
	 * @access private
	 * @return void
	 */
	private function define_public_hooks() {
		$plugin_public = new WebMax_Public( $this->plugin_name, $this->version );
		$plugin_rest   = new WebMax_REST();

		$plugin_rest->register_hooks();

		// Free plan notices, dismiss handler and the opt-in "Powered by" link (1.1.0).
		$plugin_free = new WebMax_Free_Plan();
		$plugin_free->register_hooks();

		// WordPress.org review notice and Getting Started box (1.2.0, admin only).
		if ( is_admin() ) {
			$review_notice = new WebMax_Review_Notice();
			$review_notice->register_hooks();

			$getting_started = new WebMax_Getting_Started();
			$getting_started->register_hooks();
		}

		$plugin_fixes = new WebMax_Fixes();
		$plugin_fixes->register_hooks();

		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_styles' );
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_scripts' );
	}

	/**
	 * Run the loader to execute all hooks.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it.
	 *
	 * @since  1.0.0
	 * @return string
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The reference to the loader.
	 *
	 * @since  1.0.0
	 * @return WebMax_Loader
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @since  1.0.0
	 * @return string
	 */
	public function get_version() {
		return $this->version;
	}

	/**
	 * Get plugin settings with defaults merged.
	 *
	 * @since 1.0.0
	 * @return array
	 */
	public static function get_settings() {
		$defaults = self::get_default_settings();
		$settings = get_option( 'webmax_settings', array() );

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		return wp_parse_args( $settings, $defaults );
	}

	/**
	 * Default plugin option values.
	 *
	 * @since 1.0.0
	 * @return array
	 */
	public static function get_default_settings() {
		return array(
			'account_token'      => '',
			'account_email'      => '',
			'account_user_id'    => 0,
			'account_domain'     => '',
			'app_id'             => '',
			'interface_color'    => '#6A0DAD',
			'interface_position' => 'right',
			'interface_language' => 'en',
			'statement_link'     => '',
			'header_content'     => 'WebMax',
			// Legacy key kept for older installs; synced with header_content.
			'footer_content'     => 'WebMax',
			'trigger_color'      => '#6A0DAD',
			'trigger_h_position' => 'right',
			'trigger_v_position' => 'bottom',
			'trigger_size'       => 'medium',
			'trigger_h_offset'   => 20,
			'trigger_v_offset'   => 20,
		);
	}

	/**
	 * Whether a WebMax account token is stored.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	public static function is_connected() {
		$settings = self::get_settings();
		return ! empty( $settings['account_token'] ) && ! empty( $settings['app_id'] );
	}
}
