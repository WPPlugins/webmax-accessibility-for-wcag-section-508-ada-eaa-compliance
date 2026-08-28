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

	<div class="webmax-card webmax-account-card">
		<h2><?php esc_html_e( 'Account', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></h2>

		<?php if ( $is_connected ) : ?>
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
		<?php else : ?>
			<p class="description">
				<?php esc_html_e( 'Connect your WebMax account to sync settings, activate the widget, and purchase a plan. Passwords are sent securely to WebMax and are never stored in WordPress.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
			</p>

			<form id="webmax-connect-form" class="webmax-connect-form" method="post" action="">
				<?php wp_nonce_field( 'webmax_nonce', 'webmax_connect_nonce_field' ); ?>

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
						autocomplete="current-password" />
				</div>

				<div class="webmax-connect-actions">
					<button type="submit" class="button button-primary" name="auth_action" value="login" id="webmax-login-btn">
						<?php esc_html_e( 'Log In', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
					</button>
					<button type="submit" class="button" name="auth_action" value="register" id="webmax-register-btn">
						<?php esc_html_e( 'Create Account', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
					</button>
				</div>
			</form>
		<?php endif; ?>
	</div>

	<div class="webmax-plans">
		<h2><?php esc_html_e( 'Choose a Plan', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Plans are provided by WebMax. Payment is completed on webmax.co using the same checkout flow as the WebMax dashboard.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
		</p>

		<?php if ( empty( $plans ) ) : ?>
			<?php if ( ! empty( $plans_error ) ) : ?>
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
