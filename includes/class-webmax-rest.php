<?php
/**
 * REST API and script endpoints for the accessibility widget.
 *
 * Proxies public initWidget through the site origin to avoid browser CORS blocks,
 * and serves a patched main.js that calls the local proxy.
 *
 * @package Web_Accessibility_By_WebMax
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers public REST routes and the patched widget script endpoint.
 *
 * @since 1.0.0
 */
class WebMax_REST {

	/**
	 * Register hooks.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_action( 'init', array( $this, 'maybe_serve_widget_script' ), 0 );
	}

	/**
	 * Register REST routes.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			'webmax/v1',
			'/init-widget',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'proxy_init_widget' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'siteID' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * Proxy legacy /api/initWidget through WordPress (no browser CORS).
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function proxy_init_widget( $request ) {
		$site_id = sanitize_text_field( (string) $request->get_param( 'siteID' ) );

		if ( '' === $site_id ) {
			return new WP_Error(
				'webmax_missing_site_id',
				__( 'Missing siteID parameter.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				array( 'status' => 400 )
			);
		}

		// Only proxy the app ID belonging to this WordPress installation.
		$settings = WebMax::get_settings();
		$local_id = isset( $settings['app_id'] ) ? sanitize_text_field( $settings['app_id'] ) : '';

		if ( '' === $local_id || ! hash_equals( $local_id, $site_id ) ) {
			return new WP_Error(
				'webmax_invalid_site_id',
				__( 'Invalid siteID for this site.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				array( 'status' => 403 )
			);
		}

		$data = WebMax_API::get_init_widget( $site_id );

		if ( is_wp_error( $data ) ) {
			$status     = 502;
			$error_data = $data->get_error_data();
			if ( is_array( $error_data ) && isset( $error_data['status'] ) ) {
				$status = (int) $error_data['status'];
			}
			// 1.1.0: webmax.co paused a free site at its monthly cap. Remember it (month + reset date only, no
			// site key) so the owner sees the calm 100% notice in wp-admin.
			if ( class_exists( 'WebMax_Free_Plan' ) ) {
				WebMax_Free_Plan::record_cap_from_proxy( $status, is_array( $error_data ) && isset( $error_data['data'] ) ? $error_data['data'] : null );
			}
			// 1.1.0: pass the new free-plan fields through (never the site key): reason, plan, resets_on.
			$pass     = array( 'status' => $status );
			$upstream = is_array( $error_data ) && isset( $error_data['data'] ) && is_array( $error_data['data'] ) ? $error_data['data'] : array();
			foreach ( array( 'reason', 'plan', 'resets_on' ) as $field ) {
				if ( isset( $upstream[ $field ] ) && is_scalar( $upstream[ $field ] ) ) {
					$pass[ $field ] = sanitize_text_field( (string) $upstream[ $field ] );
				}
			}
			return new WP_Error(
				$data->get_error_code(),
				$data->get_error_message(),
				$pass
			);
		}

		$rest_response = new WP_REST_Response( $data, 200 );
		$rest_response->header( 'Cache-Control', 'no-store' );
		return $rest_response;
	}

	/**
	 * Serve patched main.js when ?webmax_widget_script=1 is requested.
	 *
	 * Rewrites remote API/CSS URLs to same-origin plugin endpoints.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function maybe_serve_widget_script() {
		if ( ! isset( $_GET['webmax_widget_script'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public asset endpoint.
			return;
		}

		$file = WEBMAX_PLUGIN_DIR . 'public/js/main.js';

		if ( ! file_exists( $file ) || ! is_readable( $file ) ) {
			status_header( 404 );
			exit;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		$js = file_get_contents( $file );

		if ( false === $js ) {
			status_header( 500 );
			exit;
		}

		$proxy_init = esc_url_raw( rest_url( 'webmax/v1/init-widget' ) );
		$proxy_init = $proxy_init . ( false === strpos( $proxy_init, '?' ) ? '?siteID=' : '&siteID=' );

		// Remote init URL → local REST proxy (API service call). Widget CSS is local via wp_enqueue_style.
		$js = str_replace( 'https://webmax.co/api/initWidget?siteID=', $proxy_init, $js );

		nocache_headers();
		header( 'Content-Type: application/javascript; charset=UTF-8' );
		header( 'X-Content-Type-Options: nosniff' );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- raw JavaScript asset.
		echo $js;
		exit;
	}

	/**
	 * Build the public URL for the patched widget script.
	 *
	 * @since 1.0.0
	 * @param string $app_id  Application ID.
	 * @param string $version Script version query param.
	 * @return string
	 */
	public static function get_widget_script_url( $app_id, $version ) {
		return add_query_arg(
			array(
				'webmax_widget_script' => '1',
				'appId'                => $app_id,
				'version'              => $version,
			),
			home_url( '/' )
		);
	}
}
