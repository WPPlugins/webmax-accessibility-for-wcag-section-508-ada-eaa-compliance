<?php
/**
 * Plan & subscription tab (Hub ID 712 — matched to live webmax.co/pricing-plans Hub ID 711).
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

$webmax_td = 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance';

// Match API plan IDs (starter, business, pro) while strictly excluding any retired Trial Plan / Start Trial row.
$webmax_plan_ids = array(
	'starter'  => 0,
	'business' => 0,
	'pro'      => 0,
);
if ( is_array( $plans ) ) {
	foreach ( $plans as $webmax_plan_key => $webmax_plan ) {
		$webmax_raw_name = isset( $webmax_plan['name'] ) ? strtolower( trim( (string) $webmax_plan['name'] ) ) : '';
		$webmax_raw_slug = isset( $webmax_plan['slug'] ) ? strtolower( trim( (string) $webmax_plan['slug'] ) ) : '';
		if ( false !== strpos( $webmax_raw_name, 'trial' ) || false !== strpos( $webmax_raw_slug, 'trial' ) ) {
			continue;
		}
		$webmax_pid = isset( $webmax_plan['id'] ) ? (int) $webmax_plan['id'] : (int) $webmax_plan_key;
		if ( false !== strpos( $webmax_raw_name, 'starter' ) || 'starter' === $webmax_raw_slug ) {
			$webmax_plan_ids['starter'] = $webmax_pid;
		} elseif ( false !== strpos( $webmax_raw_name, 'business' ) || 'business' === $webmax_raw_slug ) {
			$webmax_plan_ids['business'] = $webmax_pid;
		} elseif ( false !== strpos( $webmax_raw_name, 'pro' ) || 'pro' === $webmax_raw_slug ) {
			$webmax_plan_ids['pro'] = $webmax_pid;
		}
	}
}

// Determine current plan key without changing any license or limit checks.
$webmax_current_plan = '';
if ( $is_connected && is_array( $free_usage ) ) {
	$webmax_current_plan = 'free';
} elseif ( $is_connected && is_array( $subscription ) ) {
	$webmax_sub_status = isset( $subscription['status'] ) ? strtolower( (string) $subscription['status'] ) : '';
	$webmax_sub_name   = isset( $subscription['plan_name'] ) ? strtolower( (string) $subscription['plan_name'] ) : ( isset( $subscription['plan'] ) ? strtolower( (string) $subscription['plan'] ) : '' );
	if ( in_array( $webmax_sub_status, array( 'active', 'paid' ), true ) || '' !== $webmax_sub_name ) {
		if ( false !== strpos( $webmax_sub_name, 'pro' ) ) {
			$webmax_current_plan = 'pro';
		} elseif ( false !== strpos( $webmax_sub_name, 'business' ) ) {
			$webmax_current_plan = 'business';
		} elseif ( false !== strpos( $webmax_sub_name, 'starter' ) ) {
			$webmax_current_plan = 'starter';
		} elseif ( false !== strpos( $webmax_sub_name, 'free' ) ) {
			$webmax_current_plan = 'free';
		}
	}
}

$webmax_paid_rank = array(
	'free'     => 0,
	'starter'  => 1,
	'business' => 2,
	'pro'      => 3,
);
$webmax_curr_rank = isset( $webmax_paid_rank[ $webmax_current_plan ] ) ? $webmax_paid_rank[ $webmax_current_plan ] : -1;

$webmax_cards = array(
	array(
		'key'            => 'free',
		'name'           => 'Free',
		'badge'          => '',
		'badge_class'    => '',
		'featured'       => false,
		'who'            => 'Try the toolbar on a small site',
		'monthly'        => '$0',
		'yearly'         => '$0',
		'sub_monthly'    => 'WordPress & Wix: no card needed',
		'sub_yearly'     => 'WordPress & Wix: no card needed',
		'views'          => 'Up to 1,000 page views a month',
		'lead'           => 'Includes:',
		'default_cta'    => '',
		'bullets'        => array(
			'The full WebMax Accessibility Toolbar, on every page of your 1 site',
			'WordPress and Wix: no card needed',
			'Shopify: Free plan, no charge',
		),
	),
	array(
		'key'            => 'starter',
		'name'           => 'Starter',
		'badge'          => '',
		'badge_class'    => '',
		'featured'       => false,
		'who'            => 'Cover an active small business site',
		'monthly'        => '$19',
		'yearly'         => '$190',
		'sub_monthly'    => 'Or $190 / year (Two months free)',
		'sub_yearly'     => 'One-time annual charge · Two months free',
		'views'          => 'Up to 100k page views a month',
		'lead'           => 'Everything in Free, plus:',
		'default_cta'    => 'Choose Starter',
		'bullets'        => array(
			'Up to 100k page views a month',
			'Works on every page of your site',
			'1 site per paid widget (add more anytime)',
			'Short code snippet for other websites',
			'Email support',
		),
	),
	array(
		'key'            => 'business',
		'name'           => 'Business',
		'badge'          => 'Most Popular',
		'badge_class'    => 'wm-wp-badge--popular',
		'featured'       => true,
		'who'            => 'For growing stores and higher-traffic sites',
		'monthly'        => '$49',
		'yearly'         => '$490',
		'sub_monthly'    => 'Or $490 / year (Two months free)',
		'sub_yearly'     => 'One-time annual charge · Two months free',
		'views'          => 'Up to 1M page views a month',
		'lead'           => 'Everything in Starter, plus:',
		'default_cta'    => 'Choose Business',
		'bullets'        => array(
			"Up to 1M page views a month (10 times Starter's limit)",
			'Works on every page of your site',
			'1 site per paid widget (add more anytime)',
			'Short code snippet for other websites',
			'Email support',
		),
	),
	array(
		'key'            => 'pro',
		'name'           => 'Pro',
		'badge'          => 'Hands-on help',
		'badge_class'    => 'wm-wp-badge--hands-on',
		'featured'       => false,
		'who'            => 'Hands-on fixes by our team',
		'monthly'        => '$99',
		'yearly'         => '$990',
		'sub_monthly'    => 'Or $990 / year (Two months free)',
		'sub_yearly'     => 'One-time annual charge · Two months free',
		'views'          => 'Up to 5M page views a month',
		'lead'           => 'Everything in Business, plus:',
		'default_cta'    => 'Choose Pro',
		'bullets'        => array(
			'Up to 5M page views a month',
			"Up to 2 hours a month of simple fixes by our team. Unused time doesn't carry over.",
			'Works on every page of your site',
			'1 site per paid widget (add more anytime)',
			'Short code snippet for other websites',
			'Email support',
		),
	),
);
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
						$webmax_label  = isset( $subscription['plan_name'] ) ? $subscription['plan_name'] : $webmax_status;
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

			<?php if ( is_array( $free_usage ) ) : ?>
				<p class="webmax-free-usage" id="webmax-free-usage"><?php echo esc_html( WebMax_Free_Plan::usage_line( $free_usage ) ); ?></p>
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
						data-text-login="<?php esc_attr_e( 'Need a free account? Create one', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>">
						<?php esc_html_e( 'Already have a WebMax account? Sign in', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
					</button>
				</p>
			</form>
		</div>
	<?php endif; ?>

	<div class="webmax-plans wm-wp-plans712" data-billing="monthly">
		<h2><?php esc_html_e( 'Plans', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></h2>

		<?php if ( ! empty( $plans_error ) ) : ?>
			<div class="notice notice-error inline">
				<p><?php echo esc_html( $plans_error ); ?></p>
			</div>
		<?php endif; ?>

		<div class="wm-wp-billing-wrap">
			<input type="hidden" id="webmax_billing_period" name="billing_period" value="monthly" />
			<div class="wm-wp-toggle" role="group" aria-label="<?php esc_attr_e( 'Billing period', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>">
				<button type="button" class="wm-wp-toggle-btn" data-billing-choice="monthly" aria-pressed="true"><?php esc_html_e( 'Monthly', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></button>
				<button type="button" class="wm-wp-toggle-btn" data-billing-choice="yearly" aria-pressed="false">
					<span><?php esc_html_e( 'Yearly', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></span>
					<span class="wm-wp-toggle-pill"><?php esc_html_e( 'Two months free', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></span>
				</button>
			</div>
			<p class="wm-wp-billing-note"><?php esc_html_e( 'Monthly plans can be canceled anytime. Switch to Yearly for Two months free.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p>
		</div>

		<div class="webmax-plans-grid wm-wp-grid">
			<?php foreach ( $webmax_cards as $webmax_card ) : ?>
				<?php
				$webmax_key        = $webmax_card['key'];
				$webmax_is_current = ( '' !== $webmax_current_plan && $webmax_current_plan === $webmax_key );
				$webmax_card_rank  = isset( $webmax_paid_rank[ $webmax_key ] ) ? $webmax_paid_rank[ $webmax_key ] : 0;
				$webmax_plan_id    = isset( $webmax_plan_ids[ $webmax_key ] ) ? (int) $webmax_plan_ids[ $webmax_key ] : 0;
				$webmax_cta_label  = $webmax_card['default_cta'];
				if ( 'free' !== $webmax_key && $webmax_curr_rank > 0 && $webmax_card_rank > $webmax_curr_rank ) {
					$webmax_cta_label = 'Upgrade';
				}
				?>
				<div class="webmax-card webmax-plan-card wm-wp-card<?php echo $webmax_card['featured'] ? ' wm-wp-card--featured' : ''; ?>" data-plan-card="<?php echo esc_attr( $webmax_key ); ?>">
					<div class="wm-wp-card-top">
						<h3><?php echo esc_html( $webmax_card['name'] ); ?></h3>
						<?php if ( '' !== $webmax_card['badge'] ) : ?>
							<span class="wm-wp-badge <?php echo esc_attr( $webmax_card['badge_class'] ); ?>"><?php echo esc_html( $webmax_card['badge'] ); ?></span>
						<?php endif; ?>
					</div>
					<p class="wm-wp-who"><?php echo esc_html( $webmax_card['who'] ); ?></p>
					<div class="wm-wp-price-box">
						<p class="webmax-plan-price wm-wp-price">
							<span class="wm-wp-price-amount" data-price-monthly="<?php echo esc_attr( $webmax_card['monthly'] ); ?>" data-price-yearly="<?php echo esc_attr( $webmax_card['yearly'] ); ?>"><?php echo esc_html( $webmax_card['monthly'] ); ?></span>
							<span class="wm-wp-price-period" data-period-monthly="/ month" data-period-yearly="/ year">/ month</span>
						</p>
						<p class="wm-wp-price-sub" data-sub-monthly="<?php echo esc_attr( $webmax_card['sub_monthly'] ); ?>" data-sub-yearly="<?php echo esc_attr( $webmax_card['sub_yearly'] ); ?>"><?php echo esc_html( $webmax_card['sub_monthly'] ); ?></p>
						<p class="webmax-plan-visits wm-wp-views"><?php echo esc_html( $webmax_card['views'] ); ?></p>
					</div>

					<div class="wm-wp-cta-group">
						<?php if ( $webmax_is_current ) : ?>
							<span class="wm-wp-current-badge"><?php esc_html_e( 'Current plan', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></span>
						<?php elseif ( 'free' === $webmax_key ) : ?>
							<?php if ( ! $is_connected ) : ?>
								<a class="button" href="#webmax-setup-card"><?php esc_html_e( 'Start free on WordPress', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></a>
							<?php endif; ?>
						<?php elseif ( $is_connected && $webmax_plan_id > 0 ) : ?>
							<button type="button"
								class="button button-primary webmax-checkout-btn wm-wp-btn-primary"
								data-plan-id="<?php echo esc_attr( (string) $webmax_plan_id ); ?>">
								<?php echo esc_html( $webmax_cta_label ); ?>
							</button>
						<?php else : ?>
							<a class="button button-primary wm-wp-btn-primary" href="<?php echo esc_url( WebMax_Free_Plan::UPGRADE_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $webmax_cta_label ); ?></a>
						<?php endif; ?>
					</div>

					<p class="wm-wp-lead"><strong><?php echo esc_html( $webmax_card['lead'] ); ?></strong></p>
					<ul class="webmax-plan-features wm-wp-bullets">
						<?php foreach ( $webmax_card['bullets'] as $webmax_bullet ) : ?>
							<li>
								<span class="dashicons dashicons-yes" aria-hidden="true"></span>
								<span><?php echo esc_html( $webmax_bullet ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="wm-wp-compare">
			<h3><?php esc_html_e( 'Compare features', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></h3>
			<p class="wm-wp-compare-intro"><?php esc_html_e( 'Every plan includes the full WebMax Accessibility Toolbar. Paid plans add higher monthly page views, a short code snippet for other websites, and email support. Pro adds hands-on fixes by our team.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p>
			<div class="wm-wp-table-wrap" tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Compare features', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>">
				<table class="wm-wp-table">
					<thead>
						<tr>
							<th scope="col">Feature</th>
							<th scope="col">Free</th>
							<th scope="col">Starter</th>
							<th scope="col" class="wm-wp-col-featured">Business</th>
							<th scope="col">Pro</th>
						</tr>
					</thead>
					<tbody>
						<tr class="wm-wp-cat"><th colspan="5" scope="colgroup">Toolbar for visitors</th></tr>
						<tr><th scope="row">Full WebMax Accessibility Toolbar</th><td>Yes</td><td>Yes</td><td class="wm-wp-col-featured">Yes</td><td>Yes</td></tr>
						<tr><th scope="row">Font size, line height and letter spacing controls</th><td>Yes</td><td>Yes</td><td class="wm-wp-col-featured">Yes</td><td>Yes</td></tr>
						<tr><th scope="row">Dark and light contrast options, readable font</th><td>Yes</td><td>Yes</td><td class="wm-wp-col-featured">Yes</td><td>Yes</td></tr>
						<tr><th scope="row">Changes happen in the visitor's own browser</th><td>Yes</td><td>Yes</td><td class="wm-wp-col-featured">Yes</td><td>Yes</td></tr>

						<tr class="wm-wp-cat"><th colspan="5" scope="colgroup">Site and page-view limits</th></tr>
						<tr><th scope="row">Sites</th><td>1</td><td>1 site per paid widget (add more anytime)</td><td class="wm-wp-col-featured">1 site per paid widget (add more anytime)</td><td>1 site per paid widget (add more anytime)</td></tr>
						<tr><th scope="row">Page views a month</th><td>Up to 1,000</td><td>Up to 100k</td><td class="wm-wp-col-featured">Up to 1M</td><td>Up to 5M</td></tr>
						<tr><th scope="row">Works on every page of your site</th><td>Yes (1 site, up to 1,000 views)</td><td>Yes</td><td class="wm-wp-col-featured">Yes</td><td>Yes</td></tr>

						<tr class="wm-wp-cat"><th colspan="5" scope="colgroup">Platforms</th></tr>
						<tr><th scope="row">WordPress</th><td>Start free, no card</td><td>Yes</td><td class="wm-wp-col-featured">Yes</td><td>Yes</td></tr>
						<tr><th scope="row">Wix</th><td>Start free, no card</td><td>Yes</td><td class="wm-wp-col-featured">Yes</td><td>Yes</td></tr>
						<tr><th scope="row">Shopify</th><td>Free plan, no charge</td><td>Yes</td><td class="wm-wp-col-featured">Yes</td><td>Yes</td></tr>
						<tr><th scope="row">Other websites (short code snippet)</th><td>—</td><td>Yes</td><td class="wm-wp-col-featured">Yes</td><td>Yes</td></tr>

						<tr class="wm-wp-cat"><th colspan="5" scope="colgroup">Free tools (no plan needed)</th></tr>
						<tr><th scope="row">Free scan of one public page</th><td>Yes</td><td>Yes</td><td class="wm-wp-col-featured">Yes</td><td>Yes</td></tr>
						<tr><th scope="row">Free PDF accessibility checker</th><td>Yes</td><td>Yes</td><td class="wm-wp-col-featured">Yes</td><td>Yes</td></tr>
						<tr><th scope="row">Free accessibility statement generator</th><td>Yes</td><td>Yes</td><td class="wm-wp-col-featured">Yes</td><td>Yes</td></tr>

						<tr class="wm-wp-cat"><th colspan="5" scope="colgroup">Support and team help</th></tr>
						<tr><th scope="row">Email support</th><td>—</td><td>Yes</td><td class="wm-wp-col-featured">Yes</td><td>Yes</td></tr>
						<tr><th scope="row">Simple fixes by our team</th><td>—</td><td>—</td><td class="wm-wp-col-featured">—</td><td>Up to 2 hours a month (unused time doesn't carry over)</td></tr>

						<tr class="wm-wp-cat"><th colspan="5" scope="colgroup">Billing</th></tr>
						<tr><th scope="row">Yearly price (Two months free, one-time annual charge)</th><td>$0</td><td>$190</td><td class="wm-wp-col-featured">$490</td><td>$990</td></tr>
					</tbody>
				</table>
			</div>
			<p class="wm-wp-footnote"><strong><?php esc_html_e( "It helps visitors. It doesn't replace fixing your site.", 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></strong></p>
			<p class="wm-wp-footnote"><?php esc_html_e( "Yearly plans: cancel within 30 days of purchase for a full refund. After 30 days, yearly plans aren't refunded. Monthly plans are paid one month at a time and don't renew automatically. A month you've paid for isn't refunded. If we charged you by mistake, we'll make it right.", 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p>
		</div>
	</div>
</div>
