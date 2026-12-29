<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package Web_Accessibility_By_WebMax
 * @since   1.0.0
 */

// Exit if accessed directly or not uninstalling.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove all plugin options and related transients.
 *
 * @since 1.0.0
 * @return void
 */
function webmax_uninstall_cleanup() {
	$settings = get_option( 'webmax_settings', array() );
	$app_id   = is_array( $settings ) && ! empty( $settings['app_id'] )
		? sanitize_text_field( (string) $settings['app_id'] )
		: '';

	delete_option( 'webmax_settings' );
	delete_transient( 'webmax_activation_redirect' );
	delete_metadata( 'user', 0, 'webmax_connect_notice_dismissed', '', true );

	if ( '' !== $app_id ) {
		delete_transient( 'webmax_init_active_' . md5( $app_id ) );
	}

	// Multisite: clean up per-site options.
	if ( is_multisite() ) {
		$sites = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);

		foreach ( $sites as $site_id ) {
			$blog_settings = get_blog_option( (int) $site_id, 'webmax_settings', array() );
			$blog_app_id   = is_array( $blog_settings ) && ! empty( $blog_settings['app_id'] )
				? sanitize_text_field( (string) $blog_settings['app_id'] )
				: '';

			delete_blog_option( (int) $site_id, 'webmax_settings' );

			if ( '' !== $blog_app_id ) {
				delete_blog_option( (int) $site_id, '_transient_webmax_init_active_' . md5( $blog_app_id ) );
				delete_blog_option( (int) $site_id, '_transient_timeout_webmax_init_active_' . md5( $blog_app_id ) );
			}
		}
	}
}

webmax_uninstall_cleanup();
