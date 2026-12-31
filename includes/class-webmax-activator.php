<?php
/**
 * Fired during plugin activation.
 *
 * @package Web_Accessibility_By_WebMax
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fired during plugin activation.
 *
 * @since 1.0.0
 */
class WebMax_Activator {

	/**
	 * Activate the plugin.
	 *
	 * Checks minimum WordPress and PHP versions, then sets default options.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function activate() {
		global $wp_version;

		$min_wp  = '5.0';
		$min_php = '7.4';

		if ( version_compare( PHP_VERSION, $min_php, '<' ) ) {
			deactivate_plugins( WEBMAX_PLUGIN_BASENAME );
			wp_die(
				esc_html(
					sprintf(
						/* translators: 1: required PHP version, 2: current PHP version */
						__( 'WebMax Accessibility Widget for WCAG, ADA, Section 508 & EAA requires PHP %1$s or higher. You are running PHP %2$s.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
						$min_php,
						PHP_VERSION
					)
				),
				esc_html__( 'Plugin Activation Error', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				array( 'back_link' => true )
			);
		}

		if ( version_compare( $wp_version, $min_wp, '<' ) ) {
			deactivate_plugins( WEBMAX_PLUGIN_BASENAME );
			wp_die(
				esc_html(
					sprintf(
						/* translators: 1: required WordPress version, 2: current WordPress version */
						__( 'WebMax Accessibility Widget for WCAG, ADA, Section 508 & EAA requires WordPress %1$s or higher. You are running WordPress %2$s.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
						$min_wp,
						$wp_version
					)
				),
				esc_html__( 'Plugin Activation Error', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				array( 'back_link' => true )
			);
		}

		require_once WEBMAX_PLUGIN_DIR . 'includes/class-webmax.php';

		// Use add_option so existing settings are preserved on reactivation.
		// app_id is empty until the site owner connects a WebMax account.
		add_option( 'webmax_settings', WebMax::get_default_settings() );

		// 1.2.0: start the review-notice clock (never overwrites an existing value).
		add_option( 'webmax_installed_at', time(), '', 'no' );

		// 1.1.0: send the admin straight to the setup screen after a single Activate (skipped when already connected).
		if ( ! WebMax::is_connected() ) {
			set_transient( 'webmax_activation_redirect', 1, MINUTE_IN_SECONDS );
		}
	}
}
