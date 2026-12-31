<?php
/**
 * Plugin Name:       WebMax Accessibility Widget for WCAG, ADA, Section 508 & EAA
 * Plugin URI:        https://webmax.co/integrations/wordpress
 * Description:       Add a WebMax accessibility widget so visitors can adjust text, contrast, and navigation for WCAG, Section 508, ADA, and EAA needs.
 * Version:           1.3.0
 * Requires at least: 5.0
 * Requires PHP:      7.4
 * Author:            WebMax
 * Author URI:        https://webmax.co/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       webmax-accessibility-for-wcag-section-508-ada-eaa-compliance
 * Domain Path:       /languages
 *
 * @package Web_Accessibility_By_WebMax
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Current plugin version.
 */
define( 'WEBMAX_VERSION', '1.3.0' );

/**
 * Plugin directory path (with trailing slash).
 */
define( 'WEBMAX_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Plugin directory URL (with trailing slash).
 */
define( 'WEBMAX_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Plugin basename.
 */
define( 'WEBMAX_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Script query version parameter.
 */
define( 'WEBMAX_SCRIPT_VERSION', '1.0.1' );

/**
 * Backend API base URL (Laravel /api/v1).
 */
define( 'WEBMAX_API_BASE_URL', 'https://webmax.co/api/v1/' );

/**
 * The code that runs during plugin activation.
 *
 * @since 1.0.0
 * @return void
 */
function webmax_activate() {
	require_once WEBMAX_PLUGIN_DIR . 'includes/class-webmax-activator.php';
	WebMax_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 *
 * @since 1.0.0
 * @return void
 */
function webmax_deactivate() {
	require_once WEBMAX_PLUGIN_DIR . 'includes/class-webmax-deactivator.php';
	WebMax_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'webmax_activate' );
register_deactivation_hook( __FILE__, 'webmax_deactivate' );

/**
 * Begins execution of the plugin.
 *
 * @since 1.0.0
 * @return void
 */
function webmax_run() {
	require_once WEBMAX_PLUGIN_DIR . 'includes/class-webmax-loader.php';
	require_once WEBMAX_PLUGIN_DIR . 'includes/class-webmax-i18n.php';
	require_once WEBMAX_PLUGIN_DIR . 'includes/class-webmax-api.php';
	require_once WEBMAX_PLUGIN_DIR . 'includes/class-webmax-rest.php';
	require_once WEBMAX_PLUGIN_DIR . 'includes/class-webmax-free-plan.php';
	require_once WEBMAX_PLUGIN_DIR . 'includes/class-webmax-review-notice.php';
	require_once WEBMAX_PLUGIN_DIR . 'includes/class-webmax-getting-started.php';
	require_once WEBMAX_PLUGIN_DIR . 'includes/class-webmax-fixes-engine.php';
	require_once WEBMAX_PLUGIN_DIR . 'includes/class-webmax-fixes.php';
	require_once WEBMAX_PLUGIN_DIR . 'admin/class-webmax-admin.php';
	require_once WEBMAX_PLUGIN_DIR . 'public/class-webmax-public.php';
	require_once WEBMAX_PLUGIN_DIR . 'includes/class-webmax.php';

	$plugin = new WebMax();
	$plugin->run();
}

webmax_run();
