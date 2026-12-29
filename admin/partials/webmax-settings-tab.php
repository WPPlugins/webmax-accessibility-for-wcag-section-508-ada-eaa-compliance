<?php
/**
 * Widget customization settings tab.
 * Fields match WebMax "Customized installation" (dashboard widget editor).
 *
 * @package Web_Accessibility_By_WebMax
 * @since   1.0.0
 *
 * @var array $settings
 * @var array $languages
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$webmax_header_content = isset( $settings['header_content'] ) && '' !== $settings['header_content']
	? $settings['header_content']
	: ( isset( $settings['footer_content'] ) ? $settings['footer_content'] : '' );
?>
<div class="webmax-settings-layout">
	<?php if ( ! WebMax::is_connected() ) : ?>
		<div class="notice notice-info inline">
			<p>
				<?php esc_html_e( 'Connect your WebMax account under Plan & Subscription to sync customization with the cloud and activate the widget on this site.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
			</p>
		</div>
	<?php endif; ?>
	<div class="webmax-settings-form-col">
		<form id="webmax-settings-form" class="webmax-card" method="post" action="">
			<?php wp_nonce_field( 'webmax_nonce', 'webmax_nonce_field' ); ?>

			<section class="webmax-section">
				<h2><?php esc_html_e( 'Interface Customization', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></h2>

				<div class="webmax-field">
					<label for="webmax_interface_color"><?php esc_html_e( 'Interface Lead Color', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></label>
					<input type="text"
						id="webmax_interface_color"
						name="interface_color"
						class="webmax-color-picker"
						value="<?php echo esc_attr( $settings['interface_color'] ); ?>"
						data-default-color="#6A0DAD" />
				</div>

				<div class="webmax-field">
					<label for="webmax_header_content"><?php esc_html_e( 'Interface Header Content', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></label>
					<input type="text"
						id="webmax_header_content"
						name="header_content"
						class="regular-text"
						value="<?php echo esc_attr( $webmax_header_content ); ?>" />
				</div>

				<div class="webmax-field">
					<label for="webmax_interface_language"><?php esc_html_e( 'Interface Language', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></label>
					<select id="webmax_interface_language" name="interface_language">
						<?php foreach ( $languages as $webmax_code => $webmax_label ) : ?>
							<option value="<?php echo esc_attr( $webmax_code ); ?>" <?php selected( $settings['interface_language'], $webmax_code ); ?>>
								<?php echo esc_html( $webmax_label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="webmax-field">
					<label for="webmax_statement_link"><?php esc_html_e( 'Accessibility Statement Link', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></label>
					<input type="text"
						id="webmax_statement_link"
						name="statement_link"
						class="regular-text"
						value="<?php echo esc_attr( $settings['statement_link'] ); ?>"
						placeholder="#" />
				</div>

				<div class="webmax-field">
					<label for="webmax_interface_position"><?php esc_html_e( 'Interface Position', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></label>
					<select id="webmax_interface_position" name="interface_position">
						<option value="right" <?php selected( $settings['interface_position'], 'right' ); ?>><?php esc_html_e( 'Right', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></option>
						<option value="left" <?php selected( $settings['interface_position'], 'left' ); ?>><?php esc_html_e( 'Left', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></option>
					</select>
				</div>
			</section>

			<section class="webmax-section">
				<h2><?php esc_html_e( 'Trigger Customization', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></h2>

				<div class="webmax-field">
					<label for="webmax_trigger_color"><?php esc_html_e( 'Trigger Button Color', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></label>
					<input type="text"
						id="webmax_trigger_color"
						name="trigger_color"
						class="webmax-color-picker"
						value="<?php echo esc_attr( $settings['trigger_color'] ); ?>"
						data-default-color="#6A0DAD" />
				</div>

				<div class="webmax-field-row">
					<div class="webmax-field">
						<label for="webmax_trigger_v_position"><?php esc_html_e( 'Trigger Vertical Position', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></label>
						<select id="webmax_trigger_v_position" name="trigger_v_position">
							<option value="top" <?php selected( $settings['trigger_v_position'], 'top' ); ?>><?php esc_html_e( 'Top', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></option>
							<option value="bottom" <?php selected( $settings['trigger_v_position'], 'bottom' ); ?>><?php esc_html_e( 'Bottom', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></option>
						</select>
					</div>
					<div class="webmax-field">
						<label for="webmax_trigger_h_position"><?php esc_html_e( 'Trigger Horizontal Position', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></label>
						<select id="webmax_trigger_h_position" name="trigger_h_position">
							<option value="left" <?php selected( $settings['trigger_h_position'], 'left' ); ?>><?php esc_html_e( 'Left', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></option>
							<option value="right" <?php selected( $settings['trigger_h_position'], 'right' ); ?>><?php esc_html_e( 'Right', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></option>
						</select>
					</div>
				</div>

				<div class="webmax-field-row">
					<div class="webmax-field">
						<label for="webmax_trigger_size"><?php esc_html_e( 'Trigger Size', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></label>
						<select id="webmax_trigger_size" name="trigger_size">
							<option value="small" <?php selected( $settings['trigger_size'], 'small' ); ?>><?php esc_html_e( 'Small', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></option>
							<option value="medium" <?php selected( $settings['trigger_size'], 'medium' ); ?>><?php esc_html_e( 'Medium', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></option>
							<option value="large" <?php selected( $settings['trigger_size'], 'large' ); ?>><?php esc_html_e( 'Large', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></option>
						</select>
					</div>
					<div class="webmax-field">
						<label for="webmax_trigger_h_offset"><?php esc_html_e( 'Trigger Horizontal Offset', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></label>
						<input type="number"
							id="webmax_trigger_h_offset"
							name="trigger_h_offset"
							min="0"
							max="200"
							value="<?php echo esc_attr( (string) $settings['trigger_h_offset'] ); ?>" />
					</div>
				</div>

				<div class="webmax-field">
					<label for="webmax_trigger_v_offset"><?php esc_html_e( 'Trigger Vertical Offset', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></label>
					<input type="number"
						id="webmax_trigger_v_offset"
						name="trigger_v_offset"
						min="0"
						max="200"
						value="<?php echo esc_attr( (string) $settings['trigger_v_offset'] ); ?>" />
				</div>
			</section>

			<div class="webmax-form-actions">
				<button type="submit" class="button button-primary button-hero" id="webmax-save-settings">
					<?php esc_html_e( 'Save', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
				</button>
			</div>
		</form>
	</div>

	<div class="webmax-preview-col">
		<div class="webmax-card webmax-preview-card">
			<div class="webmax-preview-toolbar">
				<span class="webmax-preview-label"><?php esc_html_e( 'Live Preview', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></span>
			</div>
			<div class="webmax-preview-frame" id="webmax-preview-frame" data-device="desktop">
				<div class="webmax-preview-site">
					<div class="webmax-preview-chrome">
						<span></span><span></span><span></span>
					</div>
					<div class="webmax-preview-content">
						<div class="webmax-preview-hero"></div>
						<div class="webmax-preview-lines">
							<span></span><span></span><span></span>
						</div>
					</div>
					<div class="webmax-preview-trigger is-circle" id="webmax-preview-trigger" aria-hidden="true">
						<span class="dashicons dashicons-universal-access-alt"></span>
					</div>
					<aside class="webmax-preview-panel" id="webmax-preview-panel" aria-hidden="true">
						<div class="webmax-preview-panel-header" id="webmax-preview-header"><?php esc_html_e( 'WebMax', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></div>
						<div class="webmax-preview-panel-body">
							<span></span><span></span><span></span>
						</div>
						<div class="webmax-preview-panel-footer"><?php esc_html_e( 'Accessibility controls', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></div>
					</aside>
				</div>
			</div>
		</div>
	</div>

	<div class="webmax-card webmax-powered-by-card">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="webmax_save_powered_by" />
			<?php wp_nonce_field( 'webmax_save_powered_by' ); ?>
			<label for="webmax_powered_by">
				<input type="checkbox" id="webmax_powered_by" name="webmax_powered_by" value="1" <?php checked( WebMax_Free_Plan::powered_by_enabled() ); ?> />
				<?php esc_html_e( "Show a small 'Powered by WebMax' link under the toolbar.", 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
			</label>
			<p class="description"><?php esc_html_e( 'Off unless you turn it on.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p>
			<?php submit_button( __( 'Save', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ), 'secondary', 'submit', false ); ?>
		</form>
	</div>
</div>
