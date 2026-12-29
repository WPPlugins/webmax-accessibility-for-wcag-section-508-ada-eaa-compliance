<?php
/**
 * Plan & subscription tab.
 *
 * @package Web_Accessibility_By_WebMax
 * @since   1.0.0
 *
 * @var array      $settings
 * @var array      $plans
 * @var bool       $is_connected
 * @var array|null $subscription
 * @var string     $billing_notice
 * @var string     $plans_error
 * @var array|null $free_usage  Free plan usage (1.1.0), null when not on the free plan or not connected.
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="webmax-subscription-layout">
	<?php if ( 'success' === $billing_notice ) : ?>
		<div class="notice notice-success inline">
			<p><?php esc_html_e( 'Payment completed. Click Refresh Status if your plan does not update right away.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p>
		</div>
	<?php elseif ( 'cancel' === $billing_notice ) : ?>
		<div class="notice notice-warning inline">
			<p><?php esc_html_e( 'Checkout was cancelled. No changes were made.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p>
		</div>
	<?php endif; ?>

	<?php
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only; nothing is changed by this flag.
	$webmax_just_connected = $is_connected && isset( $_GET['connected'] ) && '1' === $_GET['connected'];
	?>
	<?php if ( $webmax_just_connected ) : ?>
		<div class="webmax-live-banner" id="webmax-live-banner" role="status">
			<div class="webmax-live-banner-text">
				<h2><?php esc_html_e( 'Your toolbar is live', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></h2>
				<p class="webmax-plain-line"><?php esc_html_e( "It helps visitors. It doesn't replace fixing your site.", 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p>
			</div>
			<a class="button button-primary webmax-btn-violet" id="webmax-view-site" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View your site', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></a>
		</div>
	<?php endif; ?>

	<?php if ( $is_connected ) : ?>
	<div class="webmax-card webmax-account-card">
		<h2><?php esc_html_e( 'Account', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></h2>

		<div class="webmax-account-connected">
			<p>
				<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
				<?php
				echo esc_html__( 'Connected as', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) . ' ';
				echo '<strong>' . esc_html( $settings['account_email'] ) . '</strong>';
				?>
			</p>
			<?php if ( ! empty( $settings['app_id'] ) ) : ?>
				<p class="description">
					<?php
					echo esc_html__( 'Site app ID:', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) . ' ';
					echo '<code>' . esc_html( $settings['app_id'] ) . '</code>';
					?>
				</p>
			<?php endif; ?>
			<?php if ( ! empty( $settings['account_domain'] ) ) : ?>
				<p class="description">
					<?php
					echo esc_html__( 'Domain:', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) . ' ';
					echo esc_html( $settings['account_domain'] );
					?>
				</p>
			<?php endif; ?>

			<?php if ( is_array( $subscription ) ) : ?>
				<div class="webmax-subscription-status">
					<p>
						<strong><?php esc_html_e( 'Subscription', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>:</strong>
						<?php
						$webmax_status = isset( $subscription['status'] ) ? $subscription['status'] : '';
						$webmax_plan   = isset( $subscription['plan_label'] ) ? $subscription['plan_label'] : '';
						$webmax_type   = isset( $subscription['plan_type'] ) ? $subscription['plan_type'] : '';
						$webmax_label  = trim( $webmax_plan . ( $webmax_type ? ' · ' . $webmax_type : '' ) . ( $webmax_status ? ' (' . $webmax_status . ')' : '' ) );
						echo esc_html( $webmax_label ? $webmax_label : __( 'None', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) );
						?>
					</p>
					<?php if ( ! empty( $subscription['expires_at'] ) ) : ?>
						<p class="description">
							<?php
							printf(
								/* translators: %s: expiry date */
								esc_html__( 'Expires: %s', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
								esc_html( $subscription['expires_at'] )
							);
							?>
						</p>
					<?php endif; ?>
					<?php if ( ! empty( $subscription['payment_status'] ) && 'unpaid' === $subscription['payment_status'] ) : ?>
						<p class="description">
							<?php esc_html_e( 'You have an unpaid order. Choose a plan again or complete payment on WebMax.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
						</p>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<p>
				<button type="button" class="button button-primary" id="webmax-manage-billing">
					<?php esc_html_e( 'Manage on WebMax', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
				</button>
				<button type="button" class="button" id="webmax-refresh-subscription">
					<?php esc_html_e( 'Refresh Status', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
				</button>
				<button type="button" class="button" id="webmax-disconnect-account">
					<?php esc_html_e( 'Disconnect Account', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
				</button>
			</p>
		</div>
	</div>
	<?php else : ?>
		<div class="webmax-card webmax-setup-card" id="webmax-setup-card">
			<img class="webmax-setup-logo" src="<?php echo esc_url( WEBMAX_PLUGIN_URL . 'admin/images/webmax-icon-128.png' ); ?>" width="48" height="48" alt="" />
			<h2 class="webmax-setup-title"><?php esc_html_e( 'Turn on your Free WebMax Accessibility Toolbar (1,000 page views/month, no card)', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></h2>

			<form id="webmax-connect-form" class="webmax-connect-form" method="post" action="" data-mode="register">
				<?php wp_nonce_field( 'webmax_nonce', 'webmax_connect_nonce_field' ); ?>
				<input type="hidden" name="auth_action" id="webmax_auth_action" value="register" />

				<div class="webmax-field">
					<label for="webmax_account_email"><?php esc_html_e( 'Email', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></label>
					<input type="email"
						id="webmax_account_email"
						name="email"
						class="regular-text"
						required
						autocomplete="username" />
				</div>

				<div class="webmax-field">
					<label for="webmax_account_password"><?php esc_html_e( 'Password', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></label>
					<input type="password"
						id="webmax_account_password"
						name="password"
						class="regular-text"
						required
						autocomplete="new-password" />
				</div>

				<div class="webmax-connect-actions">
					<button type="submit" class="button button-primary button-hero webmax-btn-violet" id="webmax-connect-submit"
						data-label-register="<?php esc_attr_e( 'Create Free Account & Turn On Toolbar', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>"
						data-label-login="<?php esc_attr_e( 'Sign In & Turn On Toolbar', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>">
						<?php esc_html_e( 'Create Free Account & Turn On Toolbar', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
					</button>
				</div>

				<p class="webmax-mode-toggle">
					<button type="button" class="webmax-link-button" id="webmax-mode-toggle"
						data-text-register="<?php esc_attr_e( 'Already have a WebMax account? Sign in', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>"
						data-text-login="<?php esc_attr_e( 'New to WebMax? Create a free account', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>">
						<?php esc_html_e( 'Already have a WebMax account? Sign in', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
					</button>
				</p>
			</form>

			<p class="description webmax-setup-note"><?php esc_html_e( 'Passwords are sent securely to WebMax and are never stored in WordPress.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p>
			<p class="webmax-plain-line"><?php esc_html_e( "It helps visitors. It doesn't replace fixing your site.", 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p>
		</div>

	<?php endif; ?>


	<div class="webmax-card webmax-plan-card webmax-free-plan-card" id="webmax-free-plan-card">
		<h2><?php esc_html_e( 'Free', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></h2>
		<?php if ( $is_connected && is_array( $free_usage ) ) : ?>
			<p><strong><?php esc_html_e( 'Your current plan', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></strong></p>
		<?php endif; ?>
		<p><?php esc_html_e( 'Free. The full WebMax Accessibility Toolbar for one site. Up to 1,000 page views a month. No card needed.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p>
		<?php if ( $is_connected && is_array( $free_usage ) ) : ?>
			<p class="webmax-free-usage" id="webmax-free-usage"><?php echo esc_html( WebMax_Free_Plan::usage_line( $free_usage ) ); ?></p>
			<p><a class="button" href="<?php echo esc_url( WebMax_Free_Plan::UPGRADE_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See plans', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></a></p>
		<?php elseif ( ! $is_connected ) : ?>
			<p class="description"><?php esc_html_e( 'Connect your WebMax account to start the free plan.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p>
		<?php endif; ?>
	</div>

	<div class="webmax-plans">
		<h2><?php esc_html_e( 'Choose a Plan', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Plans are provided by WebMax. Payment is completed on webmax.co using the same checkout flow as the WebMax dashboard.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
		</p>

		<?php if ( empty( $plans ) ) : ?>
			<?php if ( ! $is_connected ) : ?>
				<p class="description">
					<?php esc_html_e( 'Connect your WebMax account to see the plans here.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
					<a href="<?php echo esc_url( WebMax_Free_Plan::UPGRADE_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See plans', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></a>
				</p>
			<?php elseif ( ! empty( $plans_error ) ) : ?>
				<div class="notice notice-error inline">
					<p><?php echo esc_html( $plans_error ); ?></p>
				</div>
			<?php else : ?>
				<p class="description"><?php esc_html_e( 'No plans are available right now. Try again later.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p>
			<?php endif; ?>
		<?php else : ?>
			<div class="webmax-field" style="margin-bottom: 16px;">
				<label for="webmax_billing_period"><?php esc_html_e( 'Billing period', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></label>
				<select id="webmax_billing_period" name="billing_period">
					<option value="monthly"><?php esc_html_e( 'Monthly', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></option>
					<option value="yearly"><?php esc_html_e( 'Yearly', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></option>
				</select>
			</div>

			<div class="webmax-plans-grid">
				<?php foreach ( $plans as $webmax_plan_key => $webmax_plan ) : ?>
					<?php
					$webmax_plan_id = isset( $webmax_plan['id'] ) ? (int) $webmax_plan['id'] : (int) $webmax_plan_key;
					$webmax_monthly = isset( $webmax_plan['monthly_price'] ) ? (float) $webmax_plan['monthly_price'] : 0;
					$webmax_yearly  = isset( $webmax_plan['yearly_price'] ) ? (float) $webmax_plan['yearly_price'] : 0;
					?>
					<div class="webmax-card webmax-plan-card"
						data-monthly="<?php echo esc_attr( (string) $webmax_monthly ); ?>"
						data-yearly="<?php echo esc_attr( (string) $webmax_yearly ); ?>">
						<h3><?php echo esc_html( $webmax_plan['name'] ); ?></h3>
						<?php if ( ! empty( $webmax_plan['visits'] ) ) : ?>
							<p class="webmax-plan-visits"><?php echo esc_html( $webmax_plan['visits'] ); ?></p>
						<?php endif; ?>
						<p class="webmax-plan-price" data-price-label>
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: price amount */
									__( '$%s / month', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
									number_format_i18n( $webmax_monthly, 2 )
								)
							);
							?>
						</p>
						<?php if ( ! empty( $webmax_plan['features'] ) ) : ?>
							<ul class="webmax-plan-features">
								<?php foreach ( $webmax_plan['features'] as $webmax_feature ) : ?>
									<li>
										<span class="dashicons dashicons-yes" aria-hidden="true"></span>
										<?php echo esc_html( $webmax_feature ); ?>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
						<?php if ( $is_connected ) : ?>
							<button type="button"
								class="button button-primary webmax-checkout-btn"
								data-plan-id="<?php echo esc_attr( (string) $webmax_plan_id ); ?>">
								<?php echo esc_html( $webmax_plan['cta'] ); ?>
							</button>
						<?php else : ?>
							<button type="button" class="button" disabled>
								<?php esc_html_e( 'Connect account to subscribe', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
							</button>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</div>
