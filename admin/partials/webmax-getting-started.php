<?php
/**
 * "Get started in 3 steps" box (1.2.0). Included at the top of the Dashboard tab.
 *
 * @package Web_Accessibility_By_WebMax
 * @since   1.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WebMax_Getting_Started' ) || ! WebMax_Getting_Started::is_visible( get_current_user_id() ) ) {
	return;
}

$webmax_gs       = WebMax_Getting_Started::progress();
$webmax_gs_steps = array(
	'account'   => array(
		'title' => __( 'Create your free account', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
		'text'  => __( 'Enter an email and password on the Plan & Subscription tab to turn the toolbar on.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
		'link'  => WebMax_Admin::setup_url(),
		'label' => __( 'Create free account', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
		'attrs' => '',
	),
	'customize' => array(
		'title' => __( 'Customize the toolbar', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
		'text'  => __( 'Pick colors, position and language on the Customize Toolbar tab, then save.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
		'link'  => admin_url( 'admin.php?page=webmax-accessibility-for-wcag-section-508-ada-eaa-compliance&tab=settings' ),
		'label' => __( 'Customize Toolbar', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
		'attrs' => '',
	),
	'view'      => array(
		'title' => __( 'View your site', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
		'text'  => __( 'Open your site and look for the WebMax Accessibility Toolbar button.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
		'link'  => home_url( '/' ),
		'label' => __( 'View your site', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
		'attrs' => 'target="_blank" rel="noopener noreferrer" data-webmax-gs="viewed"',
	),
);
?>
<section class="webmax-card webmax-getting-started" id="webmax-getting-started" aria-labelledby="webmax-getting-started-title"
	data-nonce="<?php echo esc_attr( wp_create_nonce( WebMax_Getting_Started::NONCE_ACTION ) ); ?>"
	data-action="<?php echo esc_attr( WebMax_Getting_Started::AJAX_ACTION ); ?>">
	<h2 id="webmax-getting-started-title"><?php esc_html_e( 'Get started in 3 steps', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></h2>
	<p class="webmax-gs-progress-text" id="webmax-gs-progress-text">
		<?php
		echo esc_html(
			sprintf(
				/* translators: 1: number of steps done, 2: total number of steps */
				__( '%1$d of %2$d steps done', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ),
				(int) $webmax_gs['done'],
				(int) $webmax_gs['total']
			)
		);
		?>
	</p>
	<progress class="webmax-gs-progress" max="<?php echo esc_attr( (string) $webmax_gs['total'] ); ?>" value="<?php echo esc_attr( (string) $webmax_gs['done'] ); ?>" aria-labelledby="webmax-gs-progress-text"></progress>

	<ol class="webmax-gs-steps">
		<?php foreach ( $webmax_gs_steps as $webmax_gs_key => $webmax_gs_step ) : ?>
			<?php $webmax_gs_done = ! empty( $webmax_gs['steps'][ $webmax_gs_key ] ); ?>
			<li class="webmax-gs-step <?php echo $webmax_gs_done ? 'is-done' : ''; ?>">
				<span class="webmax-gs-mark dashicons <?php echo $webmax_gs_done ? 'dashicons-yes-alt' : 'dashicons-marker'; ?>" aria-hidden="true"></span>
				<div>
					<strong><?php echo esc_html( $webmax_gs_step['title'] ); ?></strong>
					<span class="screen-reader-text">
						<?php echo $webmax_gs_done ? esc_html__( '(done)', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) : esc_html__( '(not done yet)', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
					</span>
					<p class="description"><?php echo esc_html( $webmax_gs_step['text'] ); ?></p>
					<?php if ( ! $webmax_gs_done ) : ?>
						<a class="button" href="<?php echo esc_url( $webmax_gs_step['link'] ); ?>" <?php echo $webmax_gs_step['attrs']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static attribute string defined above. ?>><?php echo esc_html( $webmax_gs_step['label'] ); ?></a>
					<?php endif; ?>
				</div>
			</li>
		<?php endforeach; ?>
	</ol>

	<?php if ( $webmax_gs['complete'] ) : ?>
		<p class="webmax-gs-complete">
			<?php esc_html_e( 'All set. The WebMax Accessibility Toolbar is on your site.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
			<a class="button" href="<?php echo esc_url( WebMax_Getting_Started::hide_url() ); ?>" data-webmax-gs="hide"><?php esc_html_e( 'Hide this box', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></a>
		</p>
	<?php endif; ?>
</section>
