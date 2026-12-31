<?php
/**
 * Polite in-plugin WordPress.org review notice (1.2.0).
 *
 * Scope: Hub rows 278-280 / 304 (review-notice-scope.md). Shown only to
 * manage_options users, only on the WebMax settings page, only when the site is
 * connected and at least 14 days have passed since webmax_installed_at. At most
 * two showings: the first, and one more 30 days later ("Maybe later", or if the
 * first showing is ignored). "Leave a review", "No thanks" and the X dismiss it
 * for good. No external requests, no tracking, no incentive, no feature gating.
 *
 * @package Web_Accessibility_By_WebMax
 * @since   1.2.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress.org review notice.
 *
 * @since 1.2.0
 */
class WebMax_Review_Notice {

	const TEXT_DOMAIN      = 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance';
	const INSTALLED_OPTION = 'webmax_installed_at';
	const USER_META        = 'webmax_review_notice';
	const NONCE_ACTION     = 'webmax_review_notice';
	const AJAX_ACTION      = 'webmax_review_notice';
	const PLUGIN_PAGE      = 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance';
	const DELAY_DAYS       = 14;
	const SNOOZE_DAYS      = 30;
	const MAX_SHOWINGS     = 2;
	const REVIEW_URL       = 'https://wordpress.org/support/plugin/webmax-accessibility-for-wcag-section-508-ada-eaa-compliance/reviews/#new-post';
	const SUPPORT_URL      = 'https://wordpress.org/support/plugin/webmax-accessibility-for-wcag-section-508-ada-eaa-compliance/';

	/**
	 * Register hooks.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'admin_init', array( __CLASS__, 'maybe_set_installed_at' ) );
		add_action( 'admin_notices', array( $this, 'render' ) );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( $this, 'ajax_handle' ) );
		add_action( 'admin_post_' . self::AJAX_ACTION, array( $this, 'post_handle' ) );
	}

	/**
	 * Current time (filterable so tests can move the clock).
	 *
	 * @since 1.2.0
	 * @return int
	 */
	public static function now() {
		return (int) apply_filters( 'webmax_review_notice_now', time() );
	}

	/**
	 * Start the 14-day clock. Runs on activation and on the first admin load
	 * after an update (WordPress does not run the activation hook on updates).
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public static function maybe_set_installed_at() {
		if ( ! get_option( self::INSTALLED_OPTION ) ) {
			// add_option never overwrites an existing value; autoload off.
			add_option( self::INSTALLED_OPTION, self::now(), '', 'no' );
		}
	}

	/**
	 * Default per-user state.
	 *
	 * @since 1.2.0
	 * @return array
	 */
	public static function default_state() {
		return array(
			'shows'     => 0,
			'next_at'   => 0,
			'dismissed' => false,
		);
	}

	/**
	 * Per-user state, with defaults.
	 *
	 * @since 1.2.0
	 * @param int $user_id User ID.
	 * @return array
	 */
	public static function get_state( $user_id ) {
		$state = get_user_meta( (int) $user_id, self::USER_META, true );
		if ( ! is_array( $state ) ) {
			$state = array();
		}
		$state = array_merge( self::default_state(), $state );

		$state['shows']     = max( 0, (int) $state['shows'] );
		$state['next_at']   = max( 0, (int) $state['next_at'] );
		$state['dismissed'] = (bool) $state['dismissed'];

		return $state;
	}

	/**
	 * Save per-user state.
	 *
	 * @since 1.2.0
	 * @param int   $user_id User ID.
	 * @param array $state   State.
	 * @return void
	 */
	public static function save_state( $user_id, $state ) {
		update_user_meta( (int) $user_id, self::USER_META, array_merge( self::default_state(), $state ) );
	}

	/**
	 * Pure decision: should the notice show?
	 *
	 * @since 1.2.0
	 * @param array $state        Per-user state.
	 * @param int   $installed_at Unix time the clock started (0 = not set).
	 * @param int   $now          Unix time now.
	 * @param bool  $connected    Whether the site is connected to WebMax.
	 * @param bool  $can_manage   Whether the user has manage_options.
	 * @param bool  $on_page      Whether this is the WebMax settings page.
	 * @return bool
	 */
	public static function decide( $state, $installed_at, $now, $connected, $can_manage, $on_page ) {
		if ( ! $can_manage || ! $on_page || ! $connected ) {
			return false;
		}
		if ( ! empty( $state['dismissed'] ) || (int) $state['shows'] >= self::MAX_SHOWINGS ) {
			return false;
		}
		$installed_at = (int) $installed_at;
		if ( $installed_at <= 0 || $now < $installed_at + self::DELAY_DAYS * DAY_IN_SECONDS ) {
			return false;
		}
		return $now >= (int) $state['next_at'];
	}

	/**
	 * Whether this request is the WebMax settings page.
	 *
	 * @since 1.2.0
	 * @return bool
	 */
	public static function is_plugin_page() {
		if ( ! is_admin() || wp_doing_ajax() || is_network_admin() ) {
			return false;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen check.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		return self::PLUGIN_PAGE === $page;
	}

	/**
	 * Whether the notice should show for the current user and request.
	 *
	 * @since 1.2.0
	 * @return bool
	 */
	public static function should_show() {
		return self::decide(
			self::get_state( get_current_user_id() ),
			(int) get_option( self::INSTALLED_OPTION, 0 ),
			self::now(),
			WebMax::is_connected(),
			current_user_can( 'manage_options' ),
			self::is_plugin_page()
		);
	}

	/**
	 * Record a showing: count it and hold the next one for 30 days.
	 *
	 * @since 1.2.0
	 * @param int $user_id User ID.
	 * @return array New state.
	 */
	public static function record_showing( $user_id ) {
		$state            = self::get_state( $user_id );
		$state['shows']   = $state['shows'] + 1;
		$state['next_at'] = self::now() + self::SNOOZE_DAYS * DAY_IN_SECONDS;
		self::save_state( $user_id, $state );
		return $state;
	}

	/**
	 * Apply a user choice.
	 *
	 * @since 1.2.0
	 * @param int    $user_id User ID.
	 * @param string $choice  reviewed | later | dismiss.
	 * @return array|false New state, or false for an unknown choice.
	 */
	public static function apply_choice( $user_id, $choice ) {
		$state = self::get_state( $user_id );

		switch ( $choice ) {
			case 'later':
				// Snooze 30 days. The showing cap (2) still applies, so a
				// "Maybe later" on the second showing means never again.
				$state['next_at'] = self::now() + self::SNOOZE_DAYS * DAY_IN_SECONDS;
				break;
			case 'reviewed':
			case 'dismiss':
				$state['dismissed'] = true;
				break;
			default:
				return false;
		}

		self::save_state( $user_id, $state );
		return $state;
	}

	/**
	 * Fallback (no-JS) URL for a choice, nonce-protected.
	 *
	 * @since 1.2.0
	 * @param string $choice Choice.
	 * @return string
	 */
	public static function choice_url( $choice ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::AJAX_ACTION,
					'choice' => $choice,
				),
				admin_url( 'admin-post.php' )
			),
			self::NONCE_ACTION
		);
	}

	/**
	 * Print the notice (WebMax settings page only).
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public function render() {
		if ( ! self::should_show() ) {
			return;
		}

		self::record_showing( get_current_user_id() );

		$nonce = wp_create_nonce( self::NONCE_ACTION );

		$message = sprintf(
			/* translators: 1: opening link tag to the WordPress.org review form, 2: closing link tag, 3: opening link tag to the support forum, 4: closing link tag */
			__( 'If you\'ve been using WebMax Accessibility, would you leave an %1$shonest WordPress.org review%2$s — good or bad? If you need help with something, you can also start a topic in the %3$ssupport forum%4$s.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			'<a href="' . esc_url( self::REVIEW_URL ) . '" target="_blank" rel="noopener noreferrer" data-webmax-review-choice="reviewed">',
			'</a>',
			'<a href="' . esc_url( self::SUPPORT_URL ) . '" target="_blank" rel="noopener noreferrer">',
			'</a>'
		);
		?>
		<div class="notice notice-info is-dismissible webmax-review-notice" data-nonce="<?php echo esc_attr( $nonce ); ?>" data-action="<?php echo esc_attr( self::AJAX_ACTION ); ?>">
			<p><?php echo wp_kses( $message, array( 'a' => array( 'href' => true, 'target' => true, 'rel' => true, 'data-webmax-review-choice' => true ) ) ); ?></p>
			<p class="webmax-review-notice-actions">
				<a class="button button-primary" href="<?php echo esc_url( self::REVIEW_URL ); ?>" target="_blank" rel="noopener noreferrer" data-webmax-review-choice="reviewed"><?php esc_html_e( 'Leave a review', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></a>
				<a class="button" href="<?php echo esc_url( self::choice_url( 'later' ) ); ?>" data-webmax-review-choice="later"><?php esc_html_e( 'Maybe later', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></a>
				<a class="button-link" href="<?php echo esc_url( self::choice_url( 'dismiss' ) ); ?>" data-webmax-review-choice="dismiss"><?php esc_html_e( 'No thanks', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Validate the request (nonce + capability) and return the choice.
	 *
	 * @since 1.2.0
	 * @param string $source 'ajax' or 'post'.
	 * @return string Choice.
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
		$raw = isset( $_REQUEST['choice'] ) ? sanitize_key( wp_unslash( $_REQUEST['choice'] ) ) : '';
		return $raw;
	}

	/**
	 * AJAX handler.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public function ajax_handle() {
		$choice = $this->verified_choice( 'ajax' );
		if ( false === self::apply_choice( get_current_user_id(), $choice ) ) {
			wp_send_json_error( array( 'message' => __( 'Unknown action.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) ), 400 );
		}
		wp_send_json_success();
	}

	/**
	 * No-JS fallback handler (admin-post.php). Returns to the settings page.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public function post_handle() {
		$choice = $this->verified_choice( 'post' );
		self::apply_choice( get_current_user_id(), $choice );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PLUGIN_PAGE ) );
		exit;
	}
}
