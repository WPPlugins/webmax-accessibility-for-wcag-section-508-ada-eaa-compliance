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
 * Remove the one-click changes options and preview transients for the current site.
 *
 * @since 1.3.0
 * @return void
 */
function webmax_uninstall_fixes_cleanup() {
	global $wpdb;

	delete_option( 'webmax_fixes_settings' );
	delete_option( 'webmax_fixes_log' );

	// Preview results are stored per admin as webmax_fixes_preview_{user id} (10-minute transients).
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_webmax_fixes_preview_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_webmax_fixes_preview_' ) . '%'
		)
	);
	wp_cache_delete( 'alloptions', 'options' );
}

/**
 * Remove all plugin options and related transients.
 *
 * @since 1.0.0
 * @return void
 */
function webmax_uninstall_cleanup() {
	// One-click changes: settings, change log and preview results.
	webmax_uninstall_fixes_cleanup();

	$settings = get_option( 'webmax_settings', array() );
	$app_id   = is_array( $settings ) && ! empty( $settings['app_id'] )
		? sanitize_text_field( (string) $settings['app_id'] )
		: '';

	delete_option( 'webmax_settings' );
	delete_transient( 'webmax_activation_redirect' );
	delete_metadata( 'user', 0, 'webmax_connect_notice_dismissed', '', true );

	// 1.2.0: review notice + Getting Started box.
	delete_option( 'webmax_installed_at' );
	delete_option( 'webmax_gs_customized' );
	delete_option( 'webmax_gs_viewed_site' );

	// Free plan (1.1.0) options and cache.
	delete_option( 'webmax_free_notice_dismissed' );
	delete_option( 'webmax_free_cap_seen' );
	delete_option( 'webmax_powered_by' );
	delete_transient( 'webmax_free_usage' );
	delete_metadata( 'user', 0, 'webmax_review_notice', '', true );
	delete_metadata( 'user', 0, 'webmax_getting_started_hidden', '', true );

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
			delete_blog_option( (int) $site_id, 'webmax_installed_at' );
			delete_blog_option( (int) $site_id, 'webmax_gs_customized' );
			delete_blog_option( (int) $site_id, 'webmax_gs_viewed_site' );

			// One-click changes: settings, change log and preview results on each site.
			switch_to_blog( (int) $site_id );
			webmax_uninstall_fixes_cleanup();
			restore_current_blog();

			if ( '' !== $blog_app_id ) {
				delete_blog_option( (int) $site_id, '_transient_webmax_init_active_' . md5( $blog_app_id ) );
				delete_blog_option( (int) $site_id, '_transient_timeout_webmax_init_active_' . md5( $blog_app_id ) );
			}
		}
	}
}

webmax_uninstall_cleanup();
