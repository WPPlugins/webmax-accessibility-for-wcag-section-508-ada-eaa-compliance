<?php
/**
 * Fired during plugin deactivation.
 *
 * @package Web_Accessibility_By_WebMax
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fired during plugin deactivation.
 *
 * Settings are intentionally preserved so they remain after reactivation.
 *
 * @since 1.0.0
 */
class WebMax_Deactivator {

	/**
	 * Deactivate the plugin.
	 *
	 * Clears scheduled cron events if any were registered. Does not delete settings.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function deactivate() {
		$timestamp = wp_next_scheduled( 'webmax_cron_hook' );
		if ( false !== $timestamp ) {
			wp_unschedule_event( $timestamp, 'webmax_cron_hook' );
		}
	}
}
