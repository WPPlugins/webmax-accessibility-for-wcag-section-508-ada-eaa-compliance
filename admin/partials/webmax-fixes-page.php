<?php
/**
 * One-click changes admin page.
 *
 * @package Web_Accessibility_By_WebMax
 * @since   1.3.0
 *
 * @var array       $settings change id => bool
 * @var array       $describe change id => title/desc
 * @var array       $log      change log, newest first
 * @var array|false $preview  preview result
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$webmax_notice = isset( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
?>
<div class="wrap webmax-admin-wrap">
	<h1><?php esc_html_e( 'WebMax one-click changes', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></h1>
	<p>
		<?php esc_html_e( 'WebMax can make six changes to your pages. Each one helps with a common issue. They don\'t replace fixing your site. All six start switched off.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
	</p>
	<p>
		<?php esc_html_e( 'Nothing stored on your site is edited. The changes are added to each page as it is sent, so switching one off puts your pages back as they were. If your site uses a page cache, clear it to see the change right away.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>
	</p>

	<?php if ( 'saved' === $webmax_notice ) : ?>
		<div class="notice notice-success" role="status"><p><?php esc_html_e( 'Saved.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p></div>
	<?php elseif ( 'cleared' === $webmax_notice ) : ?>
		<div class="notice notice-success" role="status"><p><?php esc_html_e( 'Change log cleared.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p></div>
	<?php endif; ?>

	<h2><?php esc_html_e( 'Preview', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></h2>
	<p><?php esc_html_e( 'Preview loads your home page once, from your own site, and lists what WebMax would change. Nothing is changed by a preview.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="webmax_fixes_preview" />
		<?php wp_nonce_field( 'webmax_fixes_preview' ); ?>
		<?php submit_button( __( 'Preview on my home page', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ), 'secondary', 'submit', false ); ?>
	</form>

	<?php if ( is_array( $preview ) ) : ?>
		<div role="region" aria-label="<?php esc_attr_e( 'Preview result', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?>">
		<?php if ( ! empty( $preview['error'] ) ) : ?>
			<p><?php esc_html_e( 'The preview could not load your home page. Nothing was changed.', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p>
		<?php else : ?>
			<p>
				<?php
				/* translators: %d: number of changes WebMax would make. */
				echo esc_html( sprintf( _n( 'WebMax would make %d change on your home page.', 'WebMax would make %d changes on your home page.', (int) $preview['total'], 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ), (int) $preview['total'] ) );
				?>
			</p>
			<?php if ( ! empty( $preview['changes'] ) ) : ?>
				<table class="widefat striped">
					<thead><tr>
						<th scope="col"><?php esc_html_e( 'What', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Now', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></th>
						<th scope="col"><?php esc_html_e( 'After', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $preview['changes'] as $row ) : ?>
						<tr>
							<td><?php echo esc_html( $row['detail'] ); ?></td>
							<td><code><?php echo esc_html( $row['before'] ); ?></code></td>
							<td><code><?php echo esc_html( $row['after'] ); ?></code></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
			<?php if ( ! empty( $preview['skipped'] ) ) : ?>
				<h3><?php esc_html_e( 'Left alone (WebMax was not sure)', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></h3>
				<ul>
				<?php foreach ( $preview['skipped'] as $row ) : ?>
					<li><?php echo esc_html( $row['reason'] ); ?>: <code><?php echo esc_html( $row['detail'] ); ?></code></li>
				<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		<?php endif; ?>
		</div>
	<?php endif; ?>

	<h2><?php esc_html_e( 'Switches', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="webmax_fixes_save" />
		<?php wp_nonce_field( 'webmax_fixes_save' ); ?>
		<fieldset>
			<legend class="screen-reader-text"><?php esc_html_e( 'Turn changes on or off', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></legend>
			<?php foreach ( $describe as $id => $info ) : ?>
				<p>
					<label>
						<input type="checkbox" name="fixes[<?php echo esc_attr( $id ); ?>]" value="1" <?php checked( ! empty( $settings[ $id ] ) ); ?> />
						<strong><?php echo esc_html( $info['title'] ); ?></strong>
					</label><br />
					<span><?php echo esc_html( $info['desc'] ); ?></span>
				</p>
			<?php endforeach; ?>
		</fieldset>
		<?php submit_button( __( 'Save changes', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ) ); ?>
	</form>

	<h2><?php esc_html_e( 'Change log', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></h2>
	<?php if ( empty( $log ) ) : ?>
		<p><?php esc_html_e( 'Nothing yet. Each change WebMax makes to a page is listed here (up to the last 200).', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></p>
	<?php else : ?>
		<table class="widefat striped">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'When', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Change', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Page', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Before', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></th>
				<th scope="col"><?php esc_html_e( 'After', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $log as $row ) : ?>
				<tr>
					<td><?php echo esc_html( $row['time'] ); ?></td>
					<td><?php echo esc_html( isset( $describe[ $row['fix'] ] ) ? $describe[ $row['fix'] ]['title'] : $row['fix'] ); ?></td>
					<td><code><?php echo esc_html( $row['page'] ); ?></code></td>
					<td><code><?php echo esc_html( $row['before'] ); ?></code></td>
					<td><code><?php echo esc_html( $row['after'] ); ?></code></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="webmax_fixes_clear_log" />
			<?php wp_nonce_field( 'webmax_fixes_clear_log' ); ?>
			<?php submit_button( __( 'Clear change log', 'webmax-accessibility-for-wcag-section-508-ada-eaa-compliance' ), 'secondary' ); ?>
		</form>
	<?php endif; ?>
</div>
