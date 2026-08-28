<?php
/**
 * Accessibility statement tab.
 *
 * @package Web_Accessibility_By_WebMax
 * @since   1.0.0
 *
 * @var bool $is_connected
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="webmax-statement-layout">
	<div class="webmax-card">
		<div class="webmax-statement-header">
			<h2><?php esc_html_e( 'Accessibility Statement', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></h2>
			<?php if ( $is_connected ) : ?>
				<button type="button" class="button" id="webmax-print-statement">
					<span class="dashicons dashicons-printer" aria-hidden="true"></span>
					<?php esc_html_e( 'Print', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
				</button>
			<?php endif; ?>
		</div>

		<?php if ( ! $is_connected ) : ?>
			<div class="webmax-statement-empty">
				<span class="dashicons dashicons-lock" aria-hidden="true"></span>
				<p>
					<?php esc_html_e( 'Connect your account in the Plan & Subscription tab to view and print your accessibility statement.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
				</p>
			</div>
		<?php else : ?>
			<div id="webmax-statement-content" class="webmax-statement-content">
				<p class="description"><?php esc_html_e( 'Loading statement…', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
</div>
