<?php
/**
 * HTTP client for the WebMax Laravel API (/api/v1).
 *
 * @package Web_Accessibility_By_WebMax
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Thin wrapper around wp_remote_request for WebMax API calls.
 *
 * @since 1.0.0
 */
class WebMax_API {

	/**
	 * Perform an HTTP request against the WebMax API.
	 *
	 * @since 1.0.0
	 * @param string     $method HTTP method.
	 * @param string     $path   Path relative to WEBMAX_API_BASE_URL (no leading slash required).
	 * @param array|null $body   Request body (JSON-encoded when present).
	 * @param bool       $auth   Whether to send Bearer token from settings.
	 * @param int        $timeout Request timeout in seconds.
	 * @return array|WP_Error Decoded JSON array on success.
	 */
	public static function request( $method, $path, $body = null, $auth = true, $timeout = 30 ) {
		$method = strtoupper( sanitize_text_field( $method ) );
		$path   = ltrim( (string) $path, '/' );
		$url    = esc_url_raw( trailingslashit( WEBMAX_API_BASE_URL ) . $path );

		$headers = array(
			'Accept'     => 'application/json',
			'User-Agent' => 'WebAccessibilityByWebMax/' . WEBMAX_VERSION . '; ' . home_url( '/' ),
		);

		if ( null !== $body ) {
			$headers['Content-Type'] = 'application/json';
		}

		if ( $auth ) {
			$settings = WebMax::get_settings();
			$token    = isset( $settings['account_token'] ) ? $settings['account_token'] : '';

			if ( empty( $token ) ) {
				return new WP_Error(
					'webmax_not_connected',
					__( 'Please connect your WebMax account first.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' )
				);
			}

			$headers['Authorization'] = 'Bearer ' . $token;
		}

		$args = array(
			'method'  => $method,
			'timeout' => max( 1, absint( $timeout ) ),
			'headers' => $headers,
		);

		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );

		if ( ! is_array( $data ) ) {
			$data = array();
		}

		if ( $code < 200 || $code >= 300 ) {
			$message = isset( $data['message'] ) ? sanitize_text_field( $data['message'] ) : __( 'WebMax API request failed.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' );

			if ( ! empty( $data['errors'] ) && is_array( $data['errors'] ) ) {
				$parts = array();
				foreach ( $data['errors'] as $field_errors ) {
					if ( is_array( $field_errors ) ) {
						foreach ( $field_errors as $err ) {
							$parts[] = sanitize_text_field( (string) $err );
						}
					} else {
						$parts[] = sanitize_text_field( (string) $field_errors );
					}
				}
				if ( ! empty( $parts ) ) {
					$message .= ' ' . implode( ' ', $parts );
				}
			}

			return new WP_Error(
				'webmax_api_error',
				$message,
				array(
					'status' => $code,
					'data'   => $data,
				)
			);
		}

		return $data;
	}

	/**
	 * Login with email/password and site_url.
	 *
	 * @since 1.0.0
	 * @param string $email    Account email.
	 * @param string $password Account password.
	 * @return array|WP_Error
	 */
	public static function login( $email, $password ) {
		return self::request(
			'POST',
			'auth/login',
			array(
				'email'    => $email,
				'password' => $password,
				'site_url' => home_url( '/' ),
			),
			false
		);
	}

	/**
	 * Register a new account.
	 *
	 * @since 1.0.0
	 * @param string $email    Account email.
	 * @param string $password Account password.
	 * @return array|WP_Error
	 */
	public static function register( $email, $password ) {
		return self::request(
			'POST',
			'auth/register',
			array(
				'email'                 => $email,
				'password'              => $password,
				'password_confirmation' => $password,
				'site_url'              => home_url( '/' ),
			),
			false
		);
	}

	/**
	 * Logout current token.
	 *
	 * @since 1.0.0
	 * @return array|WP_Error
	 */
	public static function logout() {
		return self::request( 'POST', 'auth/logout', array(), true );
	}

	/**
	 * GET site widget settings.
	 *
	 * @since 1.0.0
	 * @param string $app_id Site app ID.
	 * @return array|WP_Error
	 */
	public static function get_settings( $app_id ) {
		$app_id = sanitize_text_field( $app_id );
		return self::request( 'GET', 'sites/' . rawurlencode( $app_id ) . '/settings', null, true );
	}

	/**
	 * PUT site widget settings (partial merge on server).
	 *
	 * @since 1.0.0
	 * @param string $app_id   Site app ID.
	 * @param array  $settings Settings payload.
	 * @return array|WP_Error
	 */
	public static function put_settings( $app_id, $settings ) {
		$app_id = sanitize_text_field( $app_id );
		return self::request( 'PUT', 'sites/' . rawurlencode( $app_id ) . '/settings', $settings, true );
	}

	/**
	 * Public widget init payload (v1).
	 *
	 * @since 1.0.0
	 * @param string $app_id Site app ID.
	 * @return array|WP_Error
	 */
	public static function get_init( $app_id ) {
		$app_id = sanitize_text_field( $app_id );
		return self::request( 'GET', 'sites/' . rawurlencode( $app_id ) . '/init', null, false );
	}

	/**
	 * Legacy public initWidget payload (source of truth for embed + Customize load).
	 *
	 * Uses /api/initWidget (not /api/v1).
	 *
	 * @since 1.0.0
	 * @param string $site_id Site app ID or Widget uuid.
	 * @param bool   $check   1.1.0: status check only (?check=1). webmax.co does not count it as a page view and
	 *                        returns no config. Use it for server-side checks; visitor page loads use the proxy.
	 * @return array|WP_Error
	 */
	public static function get_init_widget( $site_id, $check = false ) {
		$site_id = sanitize_text_field( $site_id );

		if ( '' === $site_id ) {
			return new WP_Error(
				'webmax_missing_site_id',
				__( 'Missing site ID.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' )
			);
		}

		$base = preg_replace( '#v1/?$#', '', trailingslashit( WEBMAX_API_BASE_URL ) );
		$url  = esc_url_raw( $base . 'initWidget?siteID=' . rawurlencode( $site_id ) . ( $check ? '&check=1' : '' ) );

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 20,
				'headers' => array(
					'Accept'     => 'application/json',
					'User-Agent' => 'WebAccessibilityByWebMax/' . WEBMAX_VERSION . '; ' . home_url( '/' ),
					'Referer'    => home_url( '/' ),
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $data ) ) {
			return new WP_Error(
				'webmax_invalid_upstream',
				__( 'Invalid response from initWidget.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				array( 'status' => 502 )
			);
		}

		if ( $code < 200 || $code >= 300 || ( isset( $data['success'] ) && ! $data['success'] ) ) {
			$message = isset( $data['message'] ) ? sanitize_text_field( $data['message'] ) : __( 'initWidget request failed.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' );
			return new WP_Error(
				'webmax_init_widget_error',
				$message,
				array(
					'status' => $code,
					'data'   => $data,
				)
			);
		}

		return $data;
	}

	/**
	 * Map initWidget camelCase config to local WP form settings.
	 *
	 * @since 1.0.0
	 * @param array|object $config Config object/array from initWidget.
	 * @return array
	 */
	public static function config_to_local_settings( $config ) {
		if ( is_object( $config ) ) {
			$config = (array) $config;
		}

		if ( ! is_array( $config ) ) {
			return array();
		}

		$lang = isset( $config['interfaceLanguage'] ) ? strtolower( (string) $config['interfaceLanguage'] ) : 'en';

		$statement = isset( $config['accessibilityStatementLink'] ) ? (string) $config['accessibilityStatementLink'] : '';
		if ( '#' === $statement ) {
			$statement = '';
		}

		$size = isset( $config['triggerSize'] ) ? (string) $config['triggerSize'] : 'medium';
		if ( 'top' === $size ) {
			$size = 'small';
		}

		$header = isset( $config['interfaceHeaderContent'] ) ? (string) $config['interfaceHeaderContent'] : 'WebMax';

		return array(
			'interface_color'    => isset( $config['interfaceLeadColor'] ) ? $config['interfaceLeadColor'] : '#6A0DAD',
			'interface_position' => isset( $config['interfacePosition'] ) ? $config['interfacePosition'] : 'right',
			'interface_language' => $lang,
			'statement_link'     => $statement,
			'header_content'     => $header,
			'footer_content'     => $header,
			'trigger_color'      => isset( $config['triggerButtonColor'] ) ? $config['triggerButtonColor'] : '#6A0DAD',
			'trigger_h_position' => isset( $config['triggerHorizontalPosition'] ) ? $config['triggerHorizontalPosition'] : 'right',
			'trigger_v_position' => isset( $config['triggerVerticalPosition'] ) ? $config['triggerVerticalPosition'] : 'bottom',
			'trigger_size'       => $size,
			'trigger_h_offset'   => isset( $config['triggerHorizontalOffset'] ) ? absint( $config['triggerHorizontalOffset'] ) : 20,
			'trigger_v_offset'   => isset( $config['triggerVerticalOffset'] ) ? absint( $config['triggerVerticalOffset'] ) : 20,
		);
	}

	/**
	 * Load local settings from initWidget for a site ID.
	 *
	 * @since 1.0.0
	 * @param string $site_id App ID or Widget uuid.
	 * @return array|WP_Error Local settings fragment or error.
	 */
	public static function fetch_settings_from_init_widget( $site_id ) {
		$data = self::get_init_widget( $site_id );

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$config = isset( $data['config'] ) ? $data['config'] : array();
		return self::config_to_local_settings( $config );
	}

	/**
	 * List PricingPlan rows for accessible_widget.
	 *
	 * @since 1.0.0
	 * @return array|WP_Error
	 */
	public static function get_plans() {
		return self::request( 'GET', 'billing/plans', null, false );
	}

	/**
	 * Current widget/payment status for a site.
	 *
	 * @since 1.0.0
	 * @param string $app_id Site app ID.
	 * @return array|WP_Error
	 */
	public static function get_subscription( $app_id ) {
		$app_id = sanitize_text_field( $app_id );
		$path   = 'billing/subscription?app_id=' . rawurlencode( $app_id );
		return self::request( 'GET', $path, null, true );
	}

	/**
	 * Start PricingPlan purchase (creates Widget + Payment order).
	 *
	 * @since 1.0.0
	 * @param string $app_id          Site app ID.
	 * @param int    $plan_id         PricingPlan id.
	 * @param string $billing_period  monthly|yearly.
	 * @return array|WP_Error
	 */
	public static function create_checkout( $app_id, $plan_id, $billing_period = 'monthly' ) {
		return self::request(
			'POST',
			'billing/checkout',
			array(
				'app_id'          => sanitize_text_field( $app_id ),
				'plan_id'         => absint( $plan_id ),
				'billing_period'  => sanitize_text_field( $billing_period ),
			),
			true
		);
	}

	/**
	 * Open WebMax widgets / billing management page.
	 *
	 * @since 1.0.0
	 * @param string $app_id     Site app ID.
	 * @param string $return_url Unused (kept for BC).
	 * @return array|WP_Error
	 */
	public static function create_portal( $app_id, $return_url = '' ) {
		return self::request(
			'POST',
			'billing/portal',
			array(
				'app_id'     => sanitize_text_field( $app_id ),
				'return_url' => esc_url_raw( $return_url ),
			),
			true
		);
	}

	/**
	 * Fetch accessibility statement HTML.
	 *
	 * @since 1.0.0
	 * @param string $app_id Site app ID.
	 * @return array|WP_Error
	 */
	public static function get_statement( $app_id ) {
		$app_id = sanitize_text_field( $app_id );
		$path   = 'sites/' . rawurlencode( $app_id ) . '/statement?site_url=' . rawurlencode( home_url( '/' ) );
		return self::request( 'GET', $path, null, true );
	}

	/**
	 * Fetch status, usage, and latest automated check for the widget dashboard.
	 *
	 * @since 1.0.0
	 * @param string $app_id Site app ID.
	 * @param int    $timeout Request timeout in seconds (1.1.0; the main Dashboard notice uses 5).
	 * @return array|WP_Error
	 */
	public static function get_dashboard( $app_id, $timeout = 30 ) {
		$app_id = sanitize_text_field( $app_id );
		return self::request( 'GET', 'sites/' . rawurlencode( $app_id ) . '/dashboard', null, true, $timeout );
	}

	/**
	 * Run the with/without-widget accessibility audit.
	 *
	 * Two remote scans can take several minutes, so this call has a longer timeout.
	 *
	 * @since 1.0.0
	 * @param string $app_id Site app ID.
	 * @return array|WP_Error
	 */
	public static function run_dashboard_audit( $app_id ) {
		$app_id = sanitize_text_field( $app_id );
		return self::request( 'POST', 'sites/' . rawurlencode( $app_id ) . '/dashboard/audit', array(), true, 300 );
	}

	/**
	 * Convert API settings payload into local option shape.
	 *
	 * @since 1.0.0
	 * @param array $remote Remote settings (may be nested under "settings").
	 * @return array
	 */
	public static function normalize_settings_from_api( $remote ) {
		if ( isset( $remote['settings'] ) && is_array( $remote['settings'] ) ) {
			$remote = $remote['settings'];
		}

		if ( ! is_array( $remote ) ) {
			return array();
		}

		if ( empty( $remote['header_content'] ) && ! empty( $remote['footer_content'] ) ) {
			$remote['header_content'] = $remote['footer_content'];
		}
		if ( ! empty( $remote['header_content'] ) ) {
			$remote['footer_content'] = $remote['header_content'];
		}

		if ( isset( $remote['trigger_size'] ) && 'top' === $remote['trigger_size'] ) {
			$remote['trigger_size'] = 'small';
		}

		return $remote;
	}

	/**
	 * Convert local settings into API PUT payload.
	 *
	 * Only sends fields exposed by WebMax Customized installation.
	 * header_content maps to Site API footer_content → Widget interfaceHeaderContent.
	 *
	 * @since 1.0.0
	 * @param array $local Local sanitized settings.
	 * @return array
	 */
	public static function prepare_settings_for_api( $local ) {
		$header = '';
		if ( isset( $local['header_content'] ) ) {
			$header = (string) $local['header_content'];
		} elseif ( isset( $local['footer_content'] ) ) {
			$header = (string) $local['footer_content'];
		}

		$size = isset( $local['trigger_size'] ) ? (string) $local['trigger_size'] : 'medium';
		if ( 'top' === $size ) {
			$size = 'small';
		}

		return array(
			'interface_color'    => isset( $local['interface_color'] ) ? $local['interface_color'] : '#6A0DAD',
			'interface_position' => isset( $local['interface_position'] ) ? $local['interface_position'] : 'right',
			'interface_language' => isset( $local['interface_language'] ) ? $local['interface_language'] : 'en',
			'statement_link'     => isset( $local['statement_link'] ) ? $local['statement_link'] : '',
			'footer_content'     => $header,
			'trigger_color'      => isset( $local['trigger_color'] ) ? $local['trigger_color'] : '#6A0DAD',
			'trigger_h_position' => isset( $local['trigger_h_position'] ) ? $local['trigger_h_position'] : 'right',
			'trigger_v_position' => isset( $local['trigger_v_position'] ) ? $local['trigger_v_position'] : 'bottom',
			'trigger_size'       => $size,
			'trigger_h_offset'   => isset( $local['trigger_h_offset'] ) ? (int) $local['trigger_h_offset'] : 20,
			'trigger_v_offset'   => isset( $local['trigger_v_offset'] ) ? (int) $local['trigger_v_offset'] : 20,
		);
	}
}
