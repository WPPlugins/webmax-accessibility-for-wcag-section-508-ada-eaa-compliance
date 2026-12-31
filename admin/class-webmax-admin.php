<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * @package Web_Accessibility_By_WebMax
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Defines admin hooks, settings page, and AJAX handlers.
 *
 * @since 1.0.0
 */
class WebMax_Admin {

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
	 * Initialize the class and set its properties.
	 *
	 * @since 1.0.0
	 * @param string $plugin_name The name of this plugin.
	 * @param string $version     The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Per-user meta key that remembers the "connect your free account" notice was dismissed.
	 *
	 * @since 1.1.0
	 * @var   string
	 */
	const CONNECT_NOTICE_META = 'webmax_connect_notice_dismissed';

	/**
	 * URL of the Plan & Subscription tab (the one-step setup screen while not connected).
	 *
	 * @since 1.1.0
	 * @param array $args Optional extra query args.
	 * @return string
	 */
	public static function setup_url( $args = array() ) {
		$query = array_merge(
			array(
				'page' => 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance',
				'tab'  => 'subscription',
			),
			$args
		);
		return admin_url( 'admin.php?' . http_build_query( $query ) );
	}

	/**
	 * After a single Activate, send the admin to the setup screen once.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function maybe_activation_redirect() {
		if ( ! get_transient( 'webmax_activation_redirect' ) ) {
			return;
		}

		// Always use it up, so it can never redirect twice.
		delete_transient( 'webmax_activation_redirect' );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check of a WordPress core flag.
		if ( isset( $_GET['activate-multi'] ) ) {
			return;
		}

		if ( wp_doing_ajax() || ( defined( 'WP_CLI' ) && WP_CLI ) || is_network_admin() ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) || WebMax::is_connected() ) {
			return;
		}

		wp_safe_redirect( self::setup_url() );
		exit;
	}

	/**
	 * Whether the "connect your free account" notice should show on this screen for this user.
	 *
	 * @since 1.1.0
	 * @param string $page Current ?page= value.
	 * @param string $tab  Current ?tab= value.
	 * @return bool
	 */
	public function should_show_connect_notice( $page, $tab ) {
		if ( ! current_user_can( 'manage_options' ) || WebMax::is_connected() ) {
			return false;
		}

		if ( 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' === $page && 'subscription' === $tab ) {
			return false;
		}

		return ! get_user_meta( get_current_user_id(), self::CONNECT_NOTICE_META, true );
	}

	/**
	 * One dismissible wp-admin notice while the site is not connected.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function render_connect_notice() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only display check.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		// phpcs:enable

		if ( ! $this->should_show_connect_notice( $page, $tab ) ) {
			return;
		}

		$nonce = wp_create_nonce( 'webmax_dismiss_connect_notice' );
		?>
		<div class="notice notice-warning is-dismissible webmax-connect-notice" data-nonce="<?php echo esc_attr( $nonce ); ?>">
			<p>
				<?php esc_html_e( 'WebMax Accessibility Toolbar is installed — connect your free account to show it on your site', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
				<a class="button button-primary" style="margin-left:8px;background:#6A0DAD;border-color:#6A0DAD;" href="<?php echo esc_url( self::setup_url() ); ?>"><?php esc_html_e( 'Connect Now', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></a>
			</p>
		</div>
		<?php
		// Small and self-contained, so it works on any wp-admin page (the plugin's main admin script is not loaded there).
		$script = "(function(){document.addEventListener('click',function(e){var b=e.target&&e.target.closest?e.target.closest('.webmax-connect-notice .notice-dismiss'):null;if(!b)return;var n=b.closest('.webmax-connect-notice');var d=new FormData();d.append('action','webmax_dismiss_connect_notice');d.append('nonce',n.getAttribute('data-nonce'));if(window.fetch&&window.ajaxurl){fetch(window.ajaxurl,{method:'POST',body:d,credentials:'same-origin'});}});})();";
		if ( function_exists( 'wp_print_inline_script_tag' ) ) {
			wp_print_inline_script_tag( $script );
		}
	}

	/**
	 * AJAX: remember (per user) that the connect notice was dismissed.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function ajax_dismiss_connect_notice() {
		check_ajax_referer( 'webmax_dismiss_connect_notice', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) ),
				403
			);
		}

		update_user_meta( get_current_user_id(), self::CONNECT_NOTICE_META, 1 );
		wp_send_json_success();
	}

	/**
	 * Register admin styles (only on this plugin's settings page).
	 *
	 * @since 1.0.0
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_styles( $hook ) {
		if ( 'toplevel_page_webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' !== $hook ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );

		wp_enqueue_style(
			$this->plugin_name,
			WEBMAX_PLUGIN_URL . 'admin/css/webmax-admin.css',
			array( 'wp-color-picker' ),
			$this->asset_version( 'admin/css/webmax-admin.css' ),
			'all'
		);
	}

	/**
	 * Asset version string, using file mtime so updates bust browser caches.
	 *
	 * @since 1.0.0
	 * @param string $relative_path Path relative to the plugin directory.
	 * @return string
	 */
	private function asset_version( $relative_path ) {
		$file = WEBMAX_PLUGIN_DIR . ltrim( $relative_path, '/' );

		if ( file_exists( $file ) ) {
			return $this->version . '.' . filemtime( $file );
		}

		return $this->version;
	}

	/**
	 * Register admin scripts (only on this plugin's settings page).
	 *
	 * @since 1.0.0
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_scripts( $hook ) {
		if ( 'toplevel_page_webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' !== $hook ) {
			return;
		}

		wp_enqueue_script( 'wp-color-picker' );

		wp_enqueue_script(
			$this->plugin_name,
			WEBMAX_PLUGIN_URL . 'admin/js/webmax-admin.js',
			array( 'jquery', 'wp-color-picker' ),
			$this->asset_version( 'admin/js/webmax-admin.js' ),
			true
		);

		// 1.2.0: review notice + Getting Started box (no dependencies).
		wp_enqueue_script(
			$this->plugin_name . '-notices',
			WEBMAX_PLUGIN_URL . 'admin/js/webmax-notices.js',
			array(),
			$this->asset_version( 'admin/js/webmax-notices.js' ),
			true
		);

		$settings = WebMax::get_settings();
		$public_settings = $settings;
		unset( $public_settings['account_token'], $public_settings['account_user_id'] );

		wp_localize_script(
			$this->plugin_name,
			'webmaxAdmin',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'webmax_nonce' ),
				'settings'     => $public_settings,
				'siteUrl'      => home_url( '/' ),
				'isConnected'  => WebMax::is_connected(),
				'connectedUrl' => self::setup_url( array( 'connected' => 1 ) ),
				'i18n'         => array(
					'saving'             => __( 'Saving…', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'saved'              => __( 'Settings saved.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'saveError'          => __( 'Could not save settings. Please try again.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'connecting'         => __( 'Connecting…', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'connected'          => __( 'Account connected.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'connectError'       => __( 'Could not connect account. Please check your credentials.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'disconnecting'      => __( 'Disconnecting…', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'disconnected'       => __( 'Account disconnected.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'disconnectError'    => __( 'Could not disconnect account.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'loadingStatement'   => __( 'Loading statement…', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'statementError'     => __( 'Could not load accessibility statement.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'confirmDisconnect'  => __( 'Are you sure you want to disconnect your account? The widget will stop loading on your site.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'checkoutError'      => __( 'Could not start checkout. Please try again.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'portalError'        => __( 'Could not open billing portal. Please try again.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'redirectingCheckout'=> __( 'Redirecting to WebMax payment…', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'redirectingPortal'  => __( 'Opening WebMax billing…', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'refreshingSub'      => __( 'Refreshing subscription…', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'loadingSettings'    => __( 'Loading settings from WebMax…', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'connectToCustomize' => __( 'Connect your account under Plan & Subscription to sync settings with WebMax.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'planMissing'        => __( 'This plan is missing an ID. Reload the page and try again.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'runningAudit'       => __( 'Running the automated check. This may take a few minutes…', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'auditComplete'      => __( 'Automated check completed.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					/* translators: %s: date and time of the last automated check */
					'lastChecked'         => __( 'Last checked: %s', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'runCheckAgain'       => __( 'Run check again', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'auditError'         => __( 'Could not complete the automated check.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				),
			)
		);
	}

	/**
	 * Add top-level WebMax menu with Accessibility Controls submenu.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function add_plugin_admin_menu() {
		add_menu_page(
			__( 'WebMax Accessibility Toolbar', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			__( 'WebMax', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'manage_options',
			'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance',
			array( $this, 'display_plugin_admin_page' ),
			'dashicons-universal-access-alt',
			80
		);

		add_submenu_page(
			'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance',
			__( 'WebMax Accessibility Toolbar', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			__( 'Accessibility Controls', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'manage_options',
			'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance',
			array( $this, 'display_plugin_admin_page' )
		);
	}

	/**
	 * Register plugin settings with the Settings API.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'webmax_settings_group',
			'webmax_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => WebMax::get_default_settings(),
			)
		);
	}

	/**
	 * Sanitize all settings before saving.
	 *
	 * @since 1.0.0
	 * @param array $input Raw input.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$defaults = WebMax::get_default_settings();
		$current  = WebMax::get_settings();
		$output   = $defaults;

		if ( ! is_array( $input ) ) {
			return $current;
		}

		// Preserve account fields unless explicitly updated elsewhere.
		$output['account_token']   = isset( $current['account_token'] ) ? sanitize_text_field( $current['account_token'] ) : '';
		$output['account_email']   = isset( $current['account_email'] ) ? sanitize_email( $current['account_email'] ) : '';
		$output['account_user_id'] = isset( $current['account_user_id'] ) ? absint( $current['account_user_id'] ) : 0;
		$output['account_domain']  = isset( $current['account_domain'] ) ? sanitize_text_field( $current['account_domain'] ) : '';
		$output['app_id']          = isset( $current['app_id'] ) ? sanitize_text_field( $current['app_id'] ) : '';

		if ( isset( $input['account_token'] ) ) {
			$output['account_token'] = sanitize_text_field( $input['account_token'] );
		}
		if ( isset( $input['account_email'] ) ) {
			$output['account_email'] = sanitize_email( $input['account_email'] );
		}
		if ( isset( $input['account_user_id'] ) ) {
			$output['account_user_id'] = absint( $input['account_user_id'] );
		}
		if ( isset( $input['account_domain'] ) ) {
			$output['account_domain'] = sanitize_text_field( $input['account_domain'] );
		}
		if ( isset( $input['app_id'] ) ) {
			$output['app_id'] = sanitize_text_field( $input['app_id'] );
		}

		$color = isset( $input['interface_color'] ) ? sanitize_hex_color( $input['interface_color'] ) : '';
		$output['interface_color'] = $color ? $color : $defaults['interface_color'];

		$output['interface_position'] = $this->sanitize_choice(
			isset( $input['interface_position'] ) ? $input['interface_position'] : '',
			array( 'left', 'right' ),
			$defaults['interface_position']
		);

		$output['interface_language'] = $this->sanitize_choice(
			isset( $input['interface_language'] ) ? $input['interface_language'] : '',
			array_keys( $this->get_languages() ),
			$defaults['interface_language']
		);

		$output['statement_link'] = '';
		if ( isset( $input['statement_link'] ) ) {
			$raw_link = trim( (string) wp_unslash( $input['statement_link'] ) );
			if ( '#' === $raw_link ) {
				$output['statement_link'] = '#';
			} elseif ( '' !== $raw_link ) {
				$sanitized_link = esc_url_raw( $raw_link );
				$output['statement_link'] = $sanitized_link ? $sanitized_link : '';
			}
		}

		$header = '';
		if ( isset( $input['header_content'] ) ) {
			$header = sanitize_text_field( $input['header_content'] );
		} elseif ( isset( $input['footer_content'] ) ) {
			$header = sanitize_text_field( $input['footer_content'] );
		}
		$output['header_content'] = $header;
		$output['footer_content'] = $header;

		$tcolor = isset( $input['trigger_color'] ) ? sanitize_hex_color( $input['trigger_color'] ) : '';
		$output['trigger_color'] = $tcolor ? $tcolor : $defaults['trigger_color'];

		$output['trigger_h_position'] = $this->sanitize_choice(
			isset( $input['trigger_h_position'] ) ? $input['trigger_h_position'] : '',
			array( 'left', 'right' ),
			$defaults['trigger_h_position']
		);

		$output['trigger_v_position'] = $this->sanitize_choice(
			isset( $input['trigger_v_position'] ) ? $input['trigger_v_position'] : '',
			array( 'top', 'bottom' ),
			$defaults['trigger_v_position']
		);

		$trigger_size = isset( $input['trigger_size'] ) ? $input['trigger_size'] : '';
		// WebMax dashboard historically used "top" for Small.
		if ( 'top' === $trigger_size ) {
			$trigger_size = 'small';
		}
		$output['trigger_size'] = $this->sanitize_choice(
			$trigger_size,
			array( 'small', 'medium', 'large' ),
			$defaults['trigger_size']
		);

		$output['trigger_h_offset'] = isset( $input['trigger_h_offset'] ) ? absint( $input['trigger_h_offset'] ) : $defaults['trigger_h_offset'];
		$output['trigger_v_offset'] = isset( $input['trigger_v_offset'] ) ? absint( $input['trigger_v_offset'] ) : $defaults['trigger_v_offset'];

		return $output;
	}

	/**
	 * Sanitize a value against an allow-list.
	 *
	 * @since 1.0.0
	 * @param string $value   Raw value.
	 * @param array  $allowed Allowed values.
	 * @param string $default Default fallback.
	 * @return string
	 */
	private function sanitize_choice( $value, $allowed, $default ) {
		$value = sanitize_text_field( $value );
		return in_array( $value, $allowed, true ) ? $value : $default;
	}

	/**
	 * Supported interface languages.
	 *
	 * @since 1.0.0
	 * @return array
	 */
	public function get_languages() {
		return array(
			'en'    => __( 'English', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'es'    => __( 'Spanish', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'fr'    => __( 'French', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'de'    => __( 'German', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'it'    => __( 'Italian', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'pt'    => __( 'Portuguese', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'nl'    => __( 'Dutch', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'pl'    => __( 'Polish', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'ru'    => __( 'Russian', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'zh'    => __( 'Chinese (Simplified)', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'ja'    => __( 'Japanese', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'ko'    => __( 'Korean', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'ar'    => __( 'Arabic', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'he'    => __( 'Hebrew', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'sv'    => __( 'Swedish', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'da'    => __( 'Danish', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'fi'    => __( 'Finnish', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'no'    => __( 'Norwegian', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
		);
	}

	/**
	 * Pricing plans for the subscription tab (PricingPlan via API).
	 *
	 * @since 1.0.0
	 * @param string $error Receives the API error message when plans cannot be loaded.
	 * @return array
	 */
	public function get_plans( &$error = '' ) {
		$error     = '';
		$api_plans = WebMax_API::get_plans();

		if ( is_wp_error( $api_plans ) ) {
			$error = $api_plans->get_error_message();
		}

		if ( ! is_wp_error( $api_plans ) ) {
			$list = isset( $api_plans['plans'] ) && is_array( $api_plans['plans'] ) ? $api_plans['plans'] : array();
			$normalized = array();

			foreach ( $list as $plan ) {
				if ( ! is_array( $plan ) || empty( $plan['id'] ) ) {
					continue;
				}
				$id = (string) absint( $plan['id'] );
				$monthly = isset( $plan['monthly_price'] ) ? (float) $plan['monthly_price'] : 0;
				$yearly  = isset( $plan['yearly_price'] ) ? (float) $plan['yearly_price'] : 0;
				$limit   = isset( $plan['monthly_limit'] ) ? (int) $plan['monthly_limit'] : 0;

				$normalized[ $id ] = array(
					'id'            => (int) $plan['id'],
					'name'          => isset( $plan['name'] ) ? $plan['name'] : __( 'Plan', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'visits'        => $limit > 0
						? sprintf(
							/* translators: %s: formatted page view count */
							__( '%s page views / month', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
							number_format_i18n( $limit )
						)
						: '',
					'monthly_price' => $monthly,
					'yearly_price'  => $yearly,
					'price'         => '',
					'features'      => isset( $plan['features'] ) && is_array( $plan['features'] ) ? $plan['features'] : array(),
					'allow_trial'   => ! empty( $plan['allow_trial'] ),
					'cta'           => __( 'Get This Plan', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
					'slug'          => $id,
					'contact'       => false,
				);
			}

			if ( ! empty( $normalized ) ) {
				return $normalized;
			}
		}

		return array();
	}

	/**
	 * Render the admin settings page.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function display_plugin_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings     = WebMax::get_settings();
		$languages    = $this->get_languages();
		$plans_error  = '';
		$is_connected = WebMax::is_connected();
		// 1.1.0 (Nov 13 plan, bug B5): no call to webmax.co for plans until the owner connects the site.
		$plans        = $is_connected ? $this->get_plans( $plans_error ) : array();
		$free_usage   = null;
		$is_active    = $is_connected;
		$subscription = null;
		$dashboard    = null;
		$dashboard_error = '';
		$billing_notice = '';

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- notice display may use query args; state changes require nonce below.
		$billing_status = isset( $_GET['billing'] ) ? sanitize_text_field( wp_unslash( $_GET['billing'] ) ) : '';
		$billing_nonce  = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( in_array( $billing_status, array( 'success', 'cancel' ), true ) ) {
			// Admin notice only — no state mutation from an unverified query arg.
			$billing_notice = $billing_status;
		}

		if (
			'success' === $billing_status
			&& $billing_nonce
			&& wp_verify_nonce( $billing_nonce, 'webmax_billing_return' )
			&& ! empty( $settings['app_id'] )
		) {
			$this->clear_init_cache( $settings['app_id'] );
		}

		if ( $is_connected ) {
			$dashboard_result = WebMax_API::get_dashboard( $settings['app_id'] );
			if ( is_wp_error( $dashboard_result ) ) {
				$dashboard_error = $dashboard_result->get_error_message();
			} else {
				$dashboard = self::strip_widget_scores( $dashboard_result );
				$free_usage = WebMax_Free_Plan::remember_usage( isset( $dashboard['usage'] ) ? $dashboard['usage'] : null );
			}

			$sub = WebMax_API::get_subscription( $settings['app_id'] );
			if ( ! is_wp_error( $sub ) ) {
				$subscription = isset( $sub['subscription'] ) && is_array( $sub['subscription'] ) ? $sub['subscription'] : $sub;
				if ( ! empty( $subscription['active'] ) || ( isset( $subscription['status'] ) && 'active' === $subscription['status'] ) ) {
					$is_active = true;
				}
			}

			// 1.1.0: status check only; not counted as a page view on webmax.co.
			$init = WebMax_API::get_init_widget( $settings['app_id'], true );
			if ( ! is_wp_error( $init ) && ! empty( $init['success'] ) && ( ! empty( $init['check'] ) || ! empty( $init['config'] ) ) ) {
				$is_active = true;
			} elseif ( ! is_wp_error( $init ) ) {
				$is_active = false;
			}
		}

		$active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'dashboard'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$allowed_tabs = array( 'dashboard', 'settings', 'subscription', 'statement' );
		if ( ! in_array( $active_tab, $allowed_tabs, true ) ) {
			$active_tab = 'dashboard';
		}

		include WEBMAX_PLUGIN_DIR . 'admin/partials/webmax-admin-display.php';
	}

	/**
	 * AJAX: Save widget customization settings (local + remote when connected).
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function ajax_save_settings() {
		check_ajax_referer( 'webmax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) ),
				403
			);
		}

		$raw = array();
		if ( isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized in sanitize_settings().
			$raw = wp_unslash( $_POST['settings'] );
		}

		$sanitized = $this->sanitize_settings( $raw );

		if ( WebMax::is_connected() ) {
			$payload = WebMax_API::prepare_settings_for_api( $sanitized );
			$remote  = WebMax_API::put_settings( $sanitized['app_id'], $payload );

			if ( is_wp_error( $remote ) ) {
				wp_send_json_error(
					array( 'message' => $remote->get_error_message() )
				);
			}

			$from_api = WebMax_API::normalize_settings_from_api( $remote );
			if ( ! empty( $from_api ) ) {
				$sanitized = $this->sanitize_settings( array_merge( $sanitized, $from_api ) );
			}
		}

		update_option( 'webmax_settings', $sanitized );
		$this->clear_init_cache( isset( $sanitized['app_id'] ) ? $sanitized['app_id'] : '' );

		// 1.2.0: Getting Started step 2 is done once toolbar settings are saved.
		if ( class_exists( 'WebMax_Getting_Started' ) ) {
			WebMax_Getting_Started::mark_customized();
		}

		wp_send_json_success(
			array(
				'message'  => __( 'Settings saved.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				'settings' => $sanitized,
			)
		);
	}

	/**
	 * AJAX: Load remote settings into the customize form.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function ajax_load_remote_settings() {
		check_ajax_referer( 'webmax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) ),
				403
			);
		}

		if ( ! WebMax::is_connected() ) {
			wp_send_json_error(
				array( 'message' => __( 'Please connect your account first.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) )
			);
		}

		$settings = WebMax::get_settings();
		$from_api = WebMax_API::fetch_settings_from_init_widget( $settings['app_id'] );

		if ( is_wp_error( $from_api ) ) {
			wp_send_json_error( array( 'message' => $from_api->get_error_message() ) );
		}

		$merged = $this->sanitize_settings( array_merge( $settings, $from_api ) );
		update_option( 'webmax_settings', $merged );

		wp_send_json_success(
			array(
				'message'  => __( 'Settings loaded from WebMax.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				'settings' => $merged,
			)
		);
	}

	/**
	 * AJAX: Connect account via Laravel API.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function ajax_connect_account() {
		check_ajax_referer( 'webmax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) ),
				403
			);
		}

		$email    = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- password not stored; sent to API only.
		$action   = isset( $_POST['auth_action'] ) ? sanitize_text_field( wp_unslash( $_POST['auth_action'] ) ) : 'login';

		if ( empty( $email ) || empty( $password ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Email and password are required.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) )
			);
		}

		if ( ! is_email( $email ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Please enter a valid email address.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) )
			);
		}

		$result = ( 'register' === $action )
			? WebMax_API::register( $email, $password )
			: WebMax_API::login( $email, $password );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		if ( empty( $result['token'] ) || empty( $result['site']['app_id'] ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Invalid credentials or API error.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) )
			);
		}

		$settings                     = WebMax::get_settings();
		$settings['account_token']    = sanitize_text_field( $result['token'] );
		$settings['account_email']    = isset( $result['user']['email'] ) ? sanitize_email( $result['user']['email'] ) : $email;
		$settings['account_user_id']  = isset( $result['user']['id'] ) ? absint( $result['user']['id'] ) : 0;
		$settings['app_id']           = sanitize_text_field( $result['site']['app_id'] );
		$settings['account_domain']   = isset( $result['site']['domain'] ) ? sanitize_text_field( $result['site']['domain'] ) : '';
		update_option( 'webmax_settings', $settings );
		$this->clear_init_cache( $settings['app_id'] );

		// 1.1.0: the "connect your free account" notice is done; forget every user's dismissal.
		delete_metadata( 'user', 0, self::CONNECT_NOTICE_META, '', true );

		// Pull appearance from initWidget so WP matches the live embed + dashboard.
		$from_init = WebMax_API::fetch_settings_from_init_widget( $settings['app_id'] );
		if ( ! is_wp_error( $from_init ) && ! empty( $from_init ) ) {
			$settings = $this->sanitize_settings( array_merge( $settings, $from_init ) );
			update_option( 'webmax_settings', $settings );
		}

		wp_send_json_success(
			array(
				'message' => __( 'Account connected.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				'email'   => $settings['account_email'],
				'app_id'  => $settings['app_id'],
			)
		);
	}

	/**
	 * AJAX: Disconnect account (logout API + clear local token).
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function ajax_disconnect_account() {
		check_ajax_referer( 'webmax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) ),
				403
			);
		}

		if ( WebMax::is_connected() ) {
			WebMax_API::logout();
		}

		$settings                     = WebMax::get_settings();
		$old_app_id                   = isset( $settings['app_id'] ) ? $settings['app_id'] : '';
		$settings['account_token']    = '';
		$settings['account_email']    = '';
		$settings['account_user_id']  = 0;
		$settings['account_domain']   = '';
		$settings['app_id']           = '';
		update_option( 'webmax_settings', $settings );
		$this->clear_init_cache( $old_app_id );

		wp_send_json_success(
			array( 'message' => __( 'Account disconnected.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) )
		);
	}

	/**
	 * AJAX: Start PricingPlan purchase and return WebMax payment URL.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function ajax_create_checkout() {
		check_ajax_referer( 'webmax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) ),
				403
			);
		}

		if ( ! WebMax::is_connected() ) {
			wp_send_json_error(
				array( 'message' => __( 'Please connect your account first.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) )
			);
		}

		$plan_id         = isset( $_POST['plan_id'] ) ? absint( $_POST['plan_id'] ) : 0;
		$billing_period  = isset( $_POST['billing_period'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_period'] ) ) : 'monthly';
		$settings        = WebMax::get_settings();

		if ( $plan_id < 1 ) {
			wp_send_json_error(
				array( 'message' => __( 'Please choose a plan.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) )
			);
		}

		if ( ! in_array( $billing_period, array( 'monthly', 'yearly' ), true ) ) {
			$billing_period = 'monthly';
		}

		$result = WebMax_API::create_checkout( $settings['app_id'], $plan_id, $billing_period );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$payment_url = '';
		if ( ! empty( $result['payment_url'] ) ) {
			$payment_url = $result['payment_url'];
		} elseif ( ! empty( $result['checkout_url'] ) ) {
			$payment_url = $result['checkout_url'];
		}

		if ( empty( $payment_url ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Payment URL was not returned.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) )
			);
		}

		$this->clear_init_cache( $settings['app_id'] );

		wp_send_json_success(
			array(
				'payment_url'    => esc_url_raw( $payment_url ),
				'checkout_url'   => esc_url_raw( $payment_url ),
				'payment_status' => isset( $result['payment_status'] ) ? sanitize_text_field( $result['payment_status'] ) : '',
			)
		);
	}

	/**
	 * AJAX: Create Stripe Customer Portal session.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function ajax_create_portal() {
		check_ajax_referer( 'webmax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) ),
				403
			);
		}

		if ( ! WebMax::is_connected() ) {
			wp_send_json_error(
				array( 'message' => __( 'Please connect your account first.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) )
			);
		}

		$settings = WebMax::get_settings();
		$return   = wp_nonce_url(
			admin_url( 'admin.php?page=webmax-accessibility-for-wcag-section-508-ada-eaa-compliance&tab=subscription&billing=success' ),
			'webmax_billing_return'
		);
		$result   = WebMax_API::create_portal( $settings['app_id'], $return );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		if ( empty( $result['portal_url'] ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Portal URL was not returned.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) )
			);
		}

		wp_send_json_success(
			array(
				'portal_url' => esc_url_raw( $result['portal_url'] ),
			)
		);
	}

	/**
	 * AJAX: Refresh subscription status from API.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function ajax_refresh_subscription() {
		check_ajax_referer( 'webmax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) ),
				403
			);
		}

		if ( ! WebMax::is_connected() ) {
			wp_send_json_error(
				array( 'message' => __( 'Please connect your account first.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) )
			);
		}

		$settings = WebMax::get_settings();
		$sub      = WebMax_API::get_subscription( $settings['app_id'] );

		if ( is_wp_error( $sub ) ) {
			wp_send_json_error( array( 'message' => $sub->get_error_message() ) );
		}

		$subscription = isset( $sub['subscription'] ) ? $sub['subscription'] : $sub;
		$this->clear_init_cache( $settings['app_id'] );

		wp_send_json_success(
			array(
				'message'      => __( 'Subscription updated.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				'subscription' => $subscription,
			)
		);
	}

	/**
	 * Remove with-widget scores from a dashboard payload before it reaches the browser.
	 *
	 * The plugin only shows the page-only (widget turned off) automated check score.
	 * Older WebMax API responses also include with_widget_score, current_score
	 * (= with-widget) and improvement; those are dropped here.
	 *
	 * @since 1.0.1
	 * @param mixed $dashboard Dashboard API payload.
	 * @return mixed
	 */
	public static function strip_widget_scores( $dashboard ) {
		if ( is_array( $dashboard ) && isset( $dashboard['audit'] ) && is_array( $dashboard['audit'] ) ) {
			unset(
				$dashboard['audit']['with_widget_score'],
				$dashboard['audit']['current_score'],
				$dashboard['audit']['improvement'],
				$dashboard['audit']['with_widget_failure']
			);
		}
		return $dashboard;
	}

	/**
	 * AJAX: Run the automated check and return only the page-only score.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function ajax_run_dashboard_audit() {
		check_ajax_referer( 'webmax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) ),
				403
			);
		}

		if ( ! WebMax::is_connected() ) {
			wp_send_json_error(
				array( 'message' => __( 'Please connect your account first.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) )
			);
		}

		$settings = WebMax::get_settings();
		$result   = WebMax_API::run_dashboard_audit( $settings['app_id'] );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message'   => __( 'Automated check completed.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				'dashboard' => self::strip_widget_scores( $result ),
			)
		);
	}

	/**
	 * AJAX: Fetch accessibility statement HTML from API.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function ajax_fetch_statement() {
		check_ajax_referer( 'webmax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) ),
				403
			);
		}

		$settings = WebMax::get_settings();

		if ( empty( $settings['account_token'] ) || empty( $settings['app_id'] ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Please connect your account first.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) )
			);
		}

		$result = WebMax_API::get_statement( $settings['app_id'] );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$html = isset( $result['html'] ) ? wp_kses_post( $result['html'] ) : '';

		if ( empty( $html ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Statement content was empty.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) )
			);
		}

		wp_send_json_success( array( 'html' => $html ) );
	}

	/**
	 * Clear cached front-end init active flag for an app.
	 *
	 * @since 1.0.0
	 * @param string $app_id App ID.
	 * @return void
	 */
	private function clear_init_cache( $app_id ) {
		$app_id = sanitize_text_field( (string) $app_id );
		if ( '' === $app_id ) {
			return;
		}
		delete_transient( 'webmax_init_active_' . md5( $app_id ) );
	}
}
