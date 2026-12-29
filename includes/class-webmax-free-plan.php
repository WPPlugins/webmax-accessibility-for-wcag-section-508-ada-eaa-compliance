<?php
/**
 * Free plan: usage line, 80% / 100% admin notices, "Powered by" opt-in (Hub ID 645, plugin 1.1.0).
 *
 * The plugin never decides the cap: webmax.co does (FREE_PLAN_OVER_CAP, decided "pause" on Dec 7, 2026).
 * The plugin shows what the server reports: the usage block from the dashboard endpoint, or a 429 "free_cap"
 * answer seen by the init proxy. Nothing here contacts webmax.co before the site is connected.
 *
 * All customer-visible strings are DRAFTS for ANNE, then Dianne (COPY-FOR-ANNE.md, rows W1-W12).
 *
 * @package Web_Accessibility_By_WebMax
 * @since   1.1.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Free plan helpers and admin notices.
 *
 * @since 1.1.0
 */
class WebMax_Free_Plan {

	const TEXT_DOMAIN       = 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance';
	const USAGE_TRANSIENT   = 'webmax_free_usage';
	const DISMISS_OPTION    = 'webmax_free_notice_dismissed';
	const CAP_SEEN_OPTION   = 'webmax_free_cap_seen';
	const POWERED_BY_OPTION = 'webmax_powered_by';
	const UPGRADE_URL       = 'https://webmax.co/pricing-plans';
	const PLUGIN_SCREEN     = 'toplevel_page_webmax-accessibility-for-wcag-section-508-ada-eaa-compliance';

	/**
	 * Register hooks.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
		add_action( 'wp_ajax_webmax_dismiss_free_notice', array( $this, 'ajax_dismiss' ) );
		add_action( 'admin_post_webmax_save_powered_by', array( $this, 'handle_powered_by' ) );
		add_action( 'wp_footer', array( $this, 'render_powered_by' ) );
	}

	/**
	 * Current UTC month, e.g. 2026-12.
	 *
	 * @since 1.1.0
	 * @return string
	 */
	public static function current_period() {
		return gmdate( 'Y-m' );
	}

	/**
	 * Keep only a well-formed free-plan usage block from the dashboard endpoint.
	 *
	 * @since 1.1.0
	 * @param mixed $usage The "usage" array from GET /api/v1/sites/{appId}/dashboard.
	 * @return array|null
	 */
	public static function normalize_usage( $usage ) {
		if ( ! is_array( $usage ) || ! isset( $usage['plan'] ) || 'free' !== $usage['plan'] ) {
			return null;
		}

		$limit = isset( $usage['limit'] ) ? absint( $usage['limit'] ) : 0;
		if ( $limit <= 0 ) {
			return null;
		}
		$used     = min( $limit, isset( $usage['used'] ) ? absint( $usage['used'] ) : 0 );
		$state    = isset( $usage['state'] ) && in_array( $usage['state'], array( 'ok', 'warn', 'capped' ), true ) ? $usage['state'] : 'ok';
		$behavior = isset( $usage['over_cap_behavior'] ) && 'keep_showing' === $usage['over_cap_behavior'] ? 'keep_showing' : 'pause';
		$period   = isset( $usage['period'] ) && preg_match( '/^\d{4}-\d{2}$/', (string) $usage['period'] ) ? (string) $usage['period'] : self::current_period();
		$resets   = isset( $usage['resets_on'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $usage['resets_on'] ) ? (string) $usage['resets_on'] : '';

		return array(
			'used'              => $used,
			'limit'             => $limit,
			'state'             => $state,
			'over_cap_behavior' => $behavior,
			'paused'            => ! empty( $usage['paused'] ),
			'period'            => $period,
			'resets_on'         => $resets,
		);
	}

	/**
	 * Cache the usage block for the notices (1 hour), so the main Dashboard needs no extra call.
	 *
	 * @since 1.1.0
	 * @param mixed $usage Dashboard usage block.
	 * @return array|null
	 */
	public static function remember_usage( $usage ) {
		$normalized = self::normalize_usage( $usage );
		if ( null === $normalized ) {
			delete_transient( self::USAGE_TRANSIENT );
			return null;
		}
		set_transient( self::USAGE_TRANSIENT, $normalized, HOUR_IN_SECONDS );
		return $normalized;
	}

	/**
	 * Cached usage, if any.
	 *
	 * @since 1.1.0
	 * @return array|null
	 */
	public static function cached_usage() {
		$cached = get_transient( self::USAGE_TRANSIENT );
		return is_array( $cached ) ? $cached : null;
	}

	/**
	 * The init proxy saw webmax.co answer 429 "free_cap": remember it for this month (no site key stored).
	 *
	 * @since 1.1.0
	 * @param int   $status   Upstream HTTP status.
	 * @param mixed $upstream Upstream JSON body.
	 * @return bool Whether it was recorded.
	 */
	public static function record_cap_from_proxy( $status, $upstream ) {
		if ( 429 !== (int) $status || ! is_array( $upstream ) || ! isset( $upstream['reason'] ) || 'free_cap' !== $upstream['reason'] ) {
			return false;
		}
		$resets = isset( $upstream['resets_on'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $upstream['resets_on'] ) ? (string) $upstream['resets_on'] : '';
		$value  = array(
			'period'    => self::current_period(),
			'resets_on' => $resets,
		);
		if ( get_option( self::CAP_SEEN_OPTION ) !== $value ) {
			update_option( self::CAP_SEEN_OPTION, $value, false );
		}
		return true;
	}

	/**
	 * Format a Y-m-d date for display.
	 *
	 * @since 1.1.0
	 * @param string $ymd Date.
	 * @return string
	 */
	public static function format_date( $ymd ) {
		$ts = strtotime( $ymd . ' 00:00:00 UTC' );
		if ( ! $ts ) {
			return '';
		}
		return function_exists( 'wp_date' ) ? wp_date( 'F j, Y', $ts, new DateTimeZone( 'UTC' ) ) : gmdate( 'F j, Y', $ts );
	}

	/**
	 * First day of next UTC month (fallback when the server gave no date).
	 *
	 * @since 1.1.0
	 * @return string
	 */
	public static function next_reset() {
		return gmdate( 'Y-m-d', gmmktime( 0, 0, 0, (int) gmdate( 'n' ) + 1, 1, (int) gmdate( 'Y' ) ) );
	}

	/**
	 * Usage line, e.g. "120 of 1,000 free page views used this month. The count starts again on January 1, 2027."
	 *
	 * @since 1.1.0
	 * @param array $usage Normalized usage.
	 * @return string
	 */
	public static function usage_line( $usage ) {
		$date = self::format_date( '' !== $usage['resets_on'] ? $usage['resets_on'] : self::next_reset() );
		return sprintf(
			/* translators: 1: page views used, 2: monthly limit, 3: date the count starts again */
			__( '%1$s of %2$s free page views used this month. The count starts again on %3$s.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
			number_format_i18n( $usage['used'] ),
			number_format_i18n( $usage['limit'] ),
			$date
		);
	}

	/**
	 * Which notice to show, if any. Pure: no output, no options read.
	 *
	 * @since 1.1.0
	 * @param array|null $usage     Normalized usage (or null).
	 * @param array      $dismissed kind => period dismissed.
	 * @param array|null $cap_seen  Value of CAP_SEEN_OPTION.
	 * @param string     $period    Current UTC month.
	 * @return array|null { kind: warn|cap, text: string }
	 */
	public static function notice_for( $usage, $dismissed, $cap_seen, $period ) {
		$dismissed = is_array( $dismissed ) ? $dismissed : array();
		$state     = null;
		$behavior  = 'pause';
		$used      = 0;
		$limit     = 1000;
		$resets    = '';

		if ( is_array( $usage ) && isset( $usage['period'] ) && $usage['period'] === $period ) {
			$state    = $usage['state'];
			$behavior = $usage['over_cap_behavior'];
			$used     = $usage['used'];
			$limit    = $usage['limit'];
			$resets   = $usage['resets_on'];
		}
		if ( is_array( $cap_seen ) && isset( $cap_seen['period'] ) && $cap_seen['period'] === $period ) {
			$state    = 'capped';
			$behavior = 'pause';
			$used     = $limit;
			$resets   = ! empty( $cap_seen['resets_on'] ) ? $cap_seen['resets_on'] : $resets;
		}

		if ( 'capped' === $state ) {
			$kind = 'cap';
		} elseif ( 'warn' === $state ) {
			$kind = 'warn';
		} else {
			return null;
		}
		if ( isset( $dismissed[ $kind ] ) && $dismissed[ $kind ] === $period ) {
			return null;
		}

		$date = self::format_date( '' !== $resets ? $resets : self::next_reset() );
		if ( 'warn' === $kind ) {
			$text = sprintf(
				/* translators: 1: page views used, 2: monthly limit */
				__( 'You\'ve used %1$s of your %2$s free page views this month. If you expect more visitors, you can see the plans any time.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				number_format_i18n( $used ),
				number_format_i18n( $limit )
			);
		} elseif ( 'keep_showing' === $behavior ) {
			$text = sprintf(
				/* translators: %s: monthly limit */
				__( 'You\'ve used all %s free page views this month. The toolbar is still running for your visitors. See the plans to pick one that fits your traffic.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				number_format_i18n( $limit )
			);
		} else {
			$text = sprintf(
				/* translators: 1: monthly limit, 2: date the count starts again */
				__( 'You\'ve used all %1$s free page views this month. The toolbar is paused until %2$s, when the count starts again. See the plans to turn it back on right away.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				number_format_i18n( $limit ),
				$date
			);
		}

		return array(
			'kind' => $kind,
			'text' => $text,
		);
	}

	/**
	 * Admin notice on the main Dashboard and the plugin's own screen, for admins only.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function render_notice() {
		if ( ! current_user_can( 'manage_options' ) || ! WebMax::is_connected() ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', self::PLUGIN_SCREEN ), true ) ) {
			return;
		}

		$usage = self::cached_usage();
		if ( null === $usage && 'dashboard' === $screen->id && false === get_transient( 'webmax_free_usage_checked' ) ) {
			// At most once an hour, only for a connected site, short timeout: refresh usage for the main Dashboard.
			set_transient( 'webmax_free_usage_checked', 1, HOUR_IN_SECONDS );
			$settings = WebMax::get_settings();
			$result   = WebMax_API::get_dashboard( $settings['app_id'], 5 );
			if ( ! is_wp_error( $result ) && isset( $result['usage'] ) ) {
				$usage = self::remember_usage( $result['usage'] );
			}
		}

		$notice = self::notice_for(
			$usage,
			(array) get_option( self::DISMISS_OPTION, array() ),
			get_option( self::CAP_SEEN_OPTION, null ),
			self::current_period()
		);
		if ( null === $notice ) {
			return;
		}

		$nonce = wp_create_nonce( 'webmax_dismiss_free_notice' );
		echo '<div class="notice notice-info is-dismissible webmax-free-notice" data-kind="' . esc_attr( $notice['kind'] ) . '" data-nonce="' . esc_attr( $nonce ) . '">';
		echo '<p>' . esc_html( $notice['text'] ) . ' <a href="' . esc_url( self::UPGRADE_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'See plans', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) . '</a></p>';
		echo '</div>';
		$script = "(function(){document.addEventListener('click',function(e){var b=e.target&&e.target.closest?e.target.closest('.webmax-free-notice .notice-dismiss'):null;if(!b)return;var n=b.closest('.webmax-free-notice');var d=new FormData();d.append('action','webmax_dismiss_free_notice');d.append('kind',n.getAttribute('data-kind'));d.append('nonce',n.getAttribute('data-nonce'));if(window.fetch&&window.ajaxurl){fetch(window.ajaxurl,{method:'POST',body:d,credentials:'same-origin'});}});})();";
		if ( function_exists( 'wp_print_inline_script_tag' ) ) {
			wp_print_inline_script_tag( $script );
		}
	}

	/**
	 * Store "dismissed for this month" for one notice kind.
	 *
	 * @since 1.1.0
	 * @param string $kind warn|cap.
	 * @return bool
	 */
	public static function dismiss( $kind ) {
		if ( ! in_array( $kind, array( 'warn', 'cap' ), true ) ) {
			return false;
		}
		$dismissed          = (array) get_option( self::DISMISS_OPTION, array() );
		$dismissed[ $kind ] = self::current_period();
		update_option( self::DISMISS_OPTION, $dismissed, false );
		return true;
	}

	/**
	 * AJAX: dismiss a free-plan notice for the current month.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function ajax_dismiss() {
		check_ajax_referer( 'webmax_dismiss_free_notice', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$kind = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : '';
		if ( ! self::dismiss( $kind ) ) {
			wp_send_json_error( null, 400 );
		}
		wp_send_json_success();
	}

	/**
	 * Whether the opt-in "Powered by WebMax" link is on. Off by default.
	 *
	 * @since 1.1.0
	 * @return bool
	 */
	public static function powered_by_enabled() {
		return '1' === get_option( self::POWERED_BY_OPTION, '0' );
	}

	/**
	 * Admin-post handler: save the "Powered by" checkbox.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function handle_powered_by() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ), 403 );
		}
		check_admin_referer( 'webmax_save_powered_by' );
		$on = isset( $_POST['webmax_powered_by'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['webmax_powered_by'] ) );
		update_option( self::POWERED_BY_OPTION, $on ? '1' : '0', false );
		wp_safe_redirect( admin_url( 'admin.php?page=webmax-accessibility-for-wcag-section-508-ada-eaa-compliance&tab=settings' ) );
		exit;
	}

	/**
	 * Front end: the small opt-in link, only when the owner turned it on and the toolbar loads.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function render_powered_by() {
		if ( ! self::powered_by_enabled() || ! WebMax::is_connected() ) {
			return;
		}
		echo '<p class="webmax-powered-by" style="text-align:center;font-size:12px;margin:8px 0;"><a href="' . esc_url( 'https://webmax.co/' ) . '" rel="noopener">' . esc_html__( 'Powered by WebMax', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) . '</a></p>';
	}
}
