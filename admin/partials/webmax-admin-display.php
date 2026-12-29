<?php
/**
 * Main admin settings page markup.
 *
 * @package Web_Accessibility_By_WebMax
 * @since   1.0.0
 *
 * Variables available from display_plugin_admin_page():
 * @var array      $settings
 * @var array      $languages
 * @var array      $plans
 * @var bool       $is_active
 * @var bool       $is_connected
 * @var string     $active_tab
 * @var array|null $subscription
 * @var string     $billing_notice
 * @var array|null $dashboard
 * @var string     $dashboard_error
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap webmax-admin-wrap">
	<div class="webmax-header">
		<div class="webmax-header-left">
			<div class="webmax-brand">
				<img class="webmax-brand-logo" src="<?php echo esc_url( WEBMAX_PLUGIN_URL . 'admin/images/webmax-logo-tm.png' ); ?>" width="113" height="32" alt="" />
				<h1><?php esc_html_e( 'WebMax Accessibility Toolbar', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></h1>
			</div>
			<p class="webmax-site-url">
				<span class="dashicons dashicons-admin-site-alt3" aria-hidden="true"></span>
				<?php echo esc_html( home_url( '/' ) ); ?>
			</p>
		</div>
		<div class="webmax-header-right">
			<span class="webmax-status-badge <?php echo $is_active ? 'webmax-status-on' : 'webmax-status-off'; ?>">
				<span class="webmax-status-dot" aria-hidden="true"></span>
				<?php
				echo $is_active
					? esc_html__( 'Toolbar is on', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' )
					: esc_html__( 'Toolbar is off', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' );
				?>
			</span>
		</div>
	</div>

	<nav class="webmax-tabs nav-tab-wrapper" role="tablist" aria-label="<?php esc_attr_e( 'Settings tabs', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>">
		<a href="#webmax-tab-dashboard"
			class="nav-tab webmax-tab <?php echo ( 'dashboard' === $active_tab ) ? 'nav-tab-active' : ''; ?>"
			data-tab="dashboard"
			role="tab"
			aria-selected="<?php echo ( 'dashboard' === $active_tab ) ? 'true' : 'false'; ?>">
			<span class="dashicons dashicons-dashboard" aria-hidden="true"></span>
			<?php esc_html_e( 'Dashboard', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
		</a>
		<a href="#webmax-tab-settings"
			class="nav-tab webmax-tab <?php echo ( 'settings' === $active_tab ) ? 'nav-tab-active' : ''; ?>"
			data-tab="settings"
			role="tab"
			aria-selected="<?php echo ( 'settings' === $active_tab ) ? 'true' : 'false'; ?>">
			<span class="dashicons dashicons-admin-customizer" aria-hidden="true"></span>
			<?php esc_html_e( 'Customize Toolbar', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
		</a>
		<a href="#webmax-tab-subscription"
			class="nav-tab webmax-tab <?php echo ( 'subscription' === $active_tab ) ? 'nav-tab-active' : ''; ?>"
			data-tab="subscription"
			role="tab"
			aria-selected="<?php echo ( 'subscription' === $active_tab ) ? 'true' : 'false'; ?>">
			<span class="dashicons dashicons-cart" aria-hidden="true"></span>
			<?php esc_html_e( 'Plan & Subscription', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
		</a>
		<a href="#webmax-tab-statement"
			class="nav-tab webmax-tab <?php echo ( 'statement' === $active_tab ) ? 'nav-tab-active' : ''; ?>"
			data-tab="statement"
			role="tab"
			aria-selected="<?php echo ( 'statement' === $active_tab ) ? 'true' : 'false'; ?>">
			<span class="dashicons dashicons-media-text" aria-hidden="true"></span>
			<?php esc_html_e( 'Accessibility Statement', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
		</a>
	</nav>

	<div class="webmax-notices" id="webmax-notices" role="status" aria-live="polite"></div>

	<div class="webmax-tab-panels">
		<div id="webmax-tab-dashboard"
			class="webmax-tab-panel <?php echo ( 'dashboard' === $active_tab ) ? 'webmax-tab-panel-active' : ''; ?>"
			role="tabpanel"
			<?php echo ( 'dashboard' !== $active_tab ) ? 'hidden' : ''; ?>>
			<?php include WEBMAX_PLUGIN_DIR . 'admin/partials/webmax-dashboard-tab.php'; ?>
		</div>

		<div id="webmax-tab-settings"
			class="webmax-tab-panel <?php echo ( 'settings' === $active_tab ) ? 'webmax-tab-panel-active' : ''; ?>"
			role="tabpanel"
			<?php echo ( 'settings' !== $active_tab ) ? 'hidden' : ''; ?>>
			<?php include WEBMAX_PLUGIN_DIR . 'admin/partials/webmax-settings-tab.php'; ?>
		</div>

		<div id="webmax-tab-subscription"
			class="webmax-tab-panel <?php echo ( 'subscription' === $active_tab ) ? 'webmax-tab-panel-active' : ''; ?>"
			role="tabpanel"
			<?php echo ( 'subscription' !== $active_tab ) ? 'hidden' : ''; ?>>
			<?php include WEBMAX_PLUGIN_DIR . 'admin/partials/webmax-subscription-tab.php'; ?>
		</div>

		<div id="webmax-tab-statement"
			class="webmax-tab-panel <?php echo ( 'statement' === $active_tab ) ? 'webmax-tab-panel-active' : ''; ?>"
			role="tabpanel"
			<?php echo ( 'statement' !== $active_tab ) ? 'hidden' : ''; ?>>
			<?php include WEBMAX_PLUGIN_DIR . 'admin/partials/webmax-statement-tab.php'; ?>
		</div>
	</div>
</div>
