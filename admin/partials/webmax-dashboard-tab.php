<?php
/**
 * Widget dashboard tab.
 *
 * @package Web_Accessibility_By_WebMax
 * @since   1.0.0
 *
 * @var array|null $dashboard
 * @var string     $dashboard_error
 * @var bool       $is_connected
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$webmax_subscription = is_array( $dashboard ) && isset( $dashboard['subscription'] ) && is_array( $dashboard['subscription'] )
	? $dashboard['subscription']
	: array();
$webmax_usage = is_array( $dashboard ) && isset( $dashboard['usage'] ) && is_array( $dashboard['usage'] )
	? $dashboard['usage']
	: array();
$webmax_audit = is_array( $dashboard ) && isset( $dashboard['audit'] ) && is_array( $dashboard['audit'] )
	? $dashboard['audit']
	: array();

$webmax_checked_page = is_array( $dashboard ) && ! empty( $dashboard['site']['domain'] )
	? (string) $dashboard['site']['domain']
	: home_url( '/' );

$webmax_status = isset( $webmax_subscription['status'] ) ? sanitize_key( $webmax_subscription['status'] ) : 'not_connected';
$webmax_is_status_active = ! empty( $webmax_subscription['active'] ) || 'active' === $webmax_status;
if ( $webmax_is_status_active ) {
	$webmax_status = 'active';
}
$webmax_status_label = ucwords( str_replace( '_', ' ', $webmax_status ) );
$webmax_limit        = isset( $webmax_usage['limit'] ) ? absint( $webmax_usage['limit'] ) : 0;
$webmax_remaining    = isset( $webmax_usage['remaining'] ) ? absint( $webmax_usage['remaining'] ) : 0;
$webmax_used         = isset( $webmax_usage['used'] ) ? absint( $webmax_usage['used'] ) : 0;
$webmax_percent_used = isset( $webmax_usage['percent_used'] ) ? min( 100, max( 0, (float) $webmax_usage['percent_used'] ) ) : 0;
?>
<div class="webmax-dashboard">
	<?php include WEBMAX_PLUGIN_DIR . 'admin/partials/webmax-getting-started.php'; ?>

	<?php if ( ! $is_connected ) : ?>
		<div class="notice notice-info inline">
			<p><?php esc_html_e( 'Connect your WebMax account under Plan & Subscription to view status, usage, and an automated check score.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p>
		</div>
	<?php elseif ( ! empty( $dashboard_error ) ) : ?>
		<div class="notice notice-error inline">
			<p><?php echo esc_html( $dashboard_error ); ?></p>
		</div>
	<?php endif; ?>

	<div class="webmax-dashboard-grid">
		<section class="webmax-card webmax-dashboard-stat">
			<span class="webmax-dashboard-label"><?php esc_html_e( 'Current Status', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></span>
			<strong class="webmax-dashboard-value <?php echo $webmax_is_status_active ? 'is-positive' : ''; ?>" id="webmax-dashboard-status">
				<?php echo esc_html( $webmax_status_label ); ?>
			</strong>
			<span class="description">
				<?php echo ! empty( $webmax_subscription['plan_label'] ) ? esc_html( $webmax_subscription['plan_label'] ) : esc_html__( 'No active plan', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
			</span>
		</section>

		<section class="webmax-card webmax-dashboard-stat">
			<span class="webmax-dashboard-label">
				<?php echo ! empty( $webmax_usage['is_trial'] ) ? esc_html__( 'Trial Limit', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) : esc_html__( 'Monthly Limit', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
			</span>
			<strong class="webmax-dashboard-value" id="webmax-dashboard-usage">
				<?php echo esc_html( number_format_i18n( $webmax_remaining ) ); ?>
				<span>/ <?php echo esc_html( number_format_i18n( $webmax_limit ) ); ?></span>
			</strong>
			<div class="webmax-usage-bar" aria-label="<?php esc_attr_e( 'Usage', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>">
				<span style="width: <?php echo esc_attr( (string) $webmax_percent_used ); ?>%"></span>
			</div>
			<?php if ( isset( $free_usage ) && is_array( $free_usage ) ) : ?>
				<p class="webmax-free-usage"><?php echo esc_html( WebMax_Free_Plan::usage_line( $free_usage ) ); ?></p>
			<?php endif; ?>
			<span class="description">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: number of used page views */
						__( '%s used', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
						number_format_i18n( $webmax_used )
					)
				);
				?>
			</span>
		</section>

	</div>

	<section class="webmax-card webmax-automated-check" aria-labelledby="webmax-automated-check-title">
		<div class="webmax-dashboard-section-heading">
			<div>
				<h2 id="webmax-automated-check-title"><?php esc_html_e( 'Automated check score (this page only)', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Some issues can only be found by a manual review.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p>
			</div>
			<button type="button" class="button button-primary" id="webmax-run-dashboard-audit" <?php disabled( ! $is_connected ); ?>>
				<?php echo empty( $webmax_audit ) ? esc_html__( 'Run automated check', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) : esc_html__( 'Run check again', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
			</button>
		</div>

		<p class="webmax-automated-check-score">
			<strong id="webmax-automated-score">
				<?php echo isset( $webmax_audit['without_widget_score'] ) && null !== $webmax_audit['without_widget_score'] ? esc_html( number_format_i18n( (float) $webmax_audit['without_widget_score'], 2 ) ) : '—'; ?>
			</strong>
		</p>

		<p class="description" id="webmax-audit-page">
			<?php
			printf(
				/* translators: %s: URL of the page that was checked */
				esc_html__( 'Page checked: %s (your home page, scanned with the WebMax widget turned off)', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				esc_html( $webmax_checked_page )
			);
			?>
		</p>
		<p class="description webmax-audit-time" id="webmax-audit-time">
			<?php
			if ( ! empty( $webmax_audit['audited_at'] ) ) {
				echo esc_html(
					sprintf(
						/* translators: %s: date and time of the last automated check */
						__( 'Last checked: %s', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
						$webmax_audit['audited_at']
					)
				);
			} else {
				esc_html_e( 'No automated check has been run yet.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' );
			}
			?>
		</p>
		<p class="description">
			<?php esc_html_e( 'This score comes from an automated scan of one page. It is not a compliance certification, and a high score does not mean the site is fully accessible.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
		</p>
	</section>
</div>
