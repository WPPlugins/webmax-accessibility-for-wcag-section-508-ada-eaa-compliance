<?php
/**
 * "Get started in 3 steps" box on the WebMax settings page (1.2.0, Hub row 451).
 *
 * Steps (site-wide progress, stored locally, no external requests):
 *   1. Create your free account  -> done when the site is connected.
 *   2. Customize the toolbar     -> done after the owner saves toolbar settings
 *                                   (or any toolbar setting differs from the defaults).
 *   3. View your site            -> done after "View your site" is clicked while connected.
 * Once all three are done, the box can be hidden for good (per user).
 *
 * @package Web_Accessibility_By_WebMax
 * @since   1.2.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Getting Started box.
 *
 * @since 1.2.0
 */
class WebMax_Getting_Started {

	const CUSTOMIZED_OPTION = 'webmax_gs_customized';
	const VIEWED_OPTION     = 'webmax_gs_viewed_site';
	const DISMISS_META      = 'webmax_getting_started_hidden';
	const NONCE_ACTION      = 'webmax_getting_started';
	const AJAX_ACTION       = 'webmax_getting_started';
	const PLUGIN_PAGE       = 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance';

	/**
	 * Register hooks.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( $this, 'ajax_handle' ) );
		add_action( 'admin_post_' . self::AJAX_ACTION, array( $this, 'post_handle' ) );
	}

	/**
	 * Toolbar settings that count as "customized" when changed from the defaults.
	 *
	 * @since 1.2.0
	 * @return string[]
	 */
	public static function visual_keys() {
		return array(
			'interface_color',
			'interface_position',
			'interface_language',
			'trigger_color',
			'trigger_h_position',
			'trigger_v_position',
			'trigger_size',
			'trigger_h_offset',
			'trigger_v_offset',
		);
	}

	/**
	 * Whether any toolbar setting differs from the defaults.
	 *
	 * @since 1.2.0
	 * @param array $settings Current settings.
	 * @param array $defaults Default settings.
	 * @return bool
	 */
	public static function settings_differ( $settings, $defaults ) {
		foreach ( self::visual_keys() as $key ) {
			$current = isset( $settings[ $key ] ) ? strtolower( (string) $settings[ $key ] ) : '';
			$default = isset( $defaults[ $key ] ) ? strtolower( (string) $defaults[ $key ] ) : '';
			if ( $current !== $default ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Pure step calculation.
	 *
	 * @since 1.2.0
	 * @param bool $connected      Site connected to WebMax.
	 * @param bool $customized     Customize step done.
	 * @param bool $viewed         View-site step done.
	 * @return array{steps: array<string,bool>, done: int, total: int, complete: bool}
	 */
	public static function compute( $connected, $customized, $viewed ) {
		$steps = array(
			'account'   => (bool) $connected,
			'customize' => (bool) $customized,
			'view'      => (bool) $connected && (bool) $viewed,
		);
		$done  = count( array_filter( $steps ) );
		return array(
			'steps'    => $steps,
			'done'     => $done,
			'total'    => 3,
			'complete' => 3 === $done,
		);
	}

	/**
	 * Current progress for this site.
	 *
	 * @since 1.2.0
	 * @return array
	 */
	public static function progress() {
		$customized = (bool) get_option( self::CUSTOMIZED_OPTION )
			|| self::settings_differ( WebMax::get_settings(), WebMax::get_default_settings() );

		return self::compute( WebMax::is_connected(), $customized, (bool) get_option( self::VIEWED_OPTION ) );
	}

	/**
	 * Mark the customize step done (called after a successful settings save).
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public static function mark_customized() {
		if ( ! get_option( self::CUSTOMIZED_OPTION ) ) {
			update_option( self::CUSTOMIZED_OPTION, 1, false );
		}
	}

	/**
	 * Whether the box shows for this user.
	 *
	 * @since 1.2.0
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function is_visible( $user_id ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		// Hidden only after all 3 steps were done and the owner chose to hide it.
		return ! get_user_meta( (int) $user_id, self::DISMISS_META, true );
	}

	/**
	 * Apply a choice.
	 *
	 * @since 1.2.0
	 * @param int    $user_id User ID.
	 * @param string $choice  viewed | hide.
	 * @return true|string True, or an error code.
	 */
	public static function apply_choice( $user_id, $choice ) {
		if ( 'viewed' === $choice ) {
			if ( ! WebMax::is_connected() ) {
				return 'not_connected';
			}
			update_option( self::VIEWED_OPTION, 1, false );
			return true;
		}

		if ( 'hide' === $choice ) {
			$progress = self::progress();
			if ( ! $progress['complete'] ) {
				return 'not_complete';
			}
			update_user_meta( (int) $user_id, self::DISMISS_META, 1 );
			return true;
		}

		return 'unknown';
	}

	/**
	 * No-JS URL for hiding the box.
	 *
	 * @since 1.2.0
	 * @return string
	 */
	public static function hide_url() {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::AJAX_ACTION,
					'choice' => 'hide',
				),
				admin_url( 'admin-post.php' )
			),
			self::NONCE_ACTION
		);
	}

	/**
	 * Nonce + capability check; returns the choice.
	 *
	 * @since 1.2.0
	 * @param string $source 'ajax' or 'post'.
	 * @return string
	 */
	private function verified_choice( $source ) {
		if ( 'ajax' === $source ) {
			check_ajax_referer( self::NONCE_ACTION, 'nonce' );
		} else {
			check_admin_referer( self::NONCE_ACTION );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			if ( 'ajax' === $source ) {
				wp_send_json_error( array( 'message' => __( 'Permission denied.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) ), 403 );
			}
			wp_die( esc_html__( 'Permission denied.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ), '', array( 'response' => 403 ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification -- verified above.
		return isset( $_REQUEST['choice'] ) ? sanitize_key( wp_unslash( $_REQUEST['choice'] ) ) : '';
	}

	/**
	 * AJAX handler.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public function ajax_handle() {
		$result = self::apply_choice( get_current_user_id(), $this->verified_choice( 'ajax' ) );
		if ( true !== $result ) {
			wp_send_json_error( array( 'code' => $result ), 400 );
		}
		wp_send_json_success( self::progress() );
	}

	/**
	 * No-JS fallback handler.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public function post_handle() {
		self::apply_choice( get_current_user_id(), $this->verified_choice( 'post' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PLUGIN_PAGE ) );
		exit;
	}
}
