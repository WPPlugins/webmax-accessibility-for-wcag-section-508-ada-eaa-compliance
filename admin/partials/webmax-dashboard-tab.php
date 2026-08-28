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
	<?php if ( ! $is_connected ) : ?>
		<div class="notice notice-info inline">
			<p><?php esc_html_e( 'Connect your WebMax account under Plan & Subscription to view status, usage, and accessibility scores.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p>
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

		<section class="webmax-card webmax-dashboard-stat webmax-current-score">
			<span class="webmax-dashboard-label"><?php esc_html_e( 'Current Accessibility Score', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></span>
			<strong class="webmax-dashboard-value" id="webmax-current-score">
				<?php echo isset( $webmax_audit['current_score'] ) && null !== $webmax_audit['current_score'] ? esc_html( number_format_i18n( (float) $webmax_audit['current_score'], 2 ) ) : '—'; ?>
			</strong>
			<span class="description"><?php esc_html_e( 'Latest measured score with WebMax loaded', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></span>
		</section>
	</div>

	<section class="webmax-card webmax-score-comparison">
		<div class="webmax-dashboard-section-heading">
			<div>
				<h2><?php esc_html_e( 'WebMax Improvement', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></h2>
				<p class="description"><?php esc_html_e( 'A real WebMax audit scans the same page with and without this plugin’s widget output.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p>
			</div>
			<button type="button" class="button button-primary" id="webmax-run-dashboard-audit" <?php disabled( ! $is_connected ); ?>>
				<?php echo empty( $webmax_audit ) ? esc_html__( 'Run Comparison Audit', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) : esc_html__( 'Run Again', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
			</button>
		</div>

		<div class="webmax-score-grid">
			<div class="webmax-score-box">
				<span><?php esc_html_e( 'Without WebMax', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></span>
				<strong id="webmax-score-without">
					<?php echo isset( $webmax_audit['without_widget_score'] ) && null !== $webmax_audit['without_widget_score'] ? esc_html( number_format_i18n( (float) $webmax_audit['without_widget_score'], 2 ) ) : '—'; ?>
				</strong>
			</div>
			<div class="webmax-score-arrow" aria-hidden="true">→</div>
			<div class="webmax-score-box is-with">
				<span><?php esc_html_e( 'With WebMax', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></span>
				<strong id="webmax-score-with">
					<?php echo isset( $webmax_audit['with_widget_score'] ) && null !== $webmax_audit['with_widget_score'] ? esc_html( number_format_i18n( (float) $webmax_audit['with_widget_score'], 2 ) ) : '—'; ?>
				</strong>
			</div>
			<div class="webmax-score-improvement">
				<span><?php esc_html_e( 'Measured change', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></span>
				<strong id="webmax-score-improvement">
					<?php
					if ( isset( $webmax_audit['improvement'] ) && null !== $webmax_audit['improvement'] ) {
						$webmax_improvement = (float) $webmax_audit['improvement'];
						echo esc_html( ( $webmax_improvement > 0 ? '+' : '' ) . number_format_i18n( $webmax_improvement, 2 ) );
					} else {
						echo '—';
					}
					?>
				</strong>
			</div>
		</div>

		<p class="description webmax-audit-time" id="webmax-audit-time">
			<?php
			if ( ! empty( $webmax_audit['audited_at'] ) ) {
				echo esc_html(
					sprintf(
						/* translators: %s: date and time of the last audit */
						__( 'Last audited: %s', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
						$webmax_audit['audited_at']
					)
				);
			} else {
				esc_html_e( 'No comparison audit has been run yet.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' );
			}
			?>
		</p>
		<p class="description">
			<?php esc_html_e( 'Scores are measured results from the WebMax audit service. A zero or negative change is displayed as measured and is not replaced with an estimate.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
		</p>
	</section>
</div>
