<?php
/**
 * Plugin Name: BeeClean – Hide Admin Notices
 * Plugin URI: https://itbeesolution.com/beeclean
 * Description: Captures admin notices before they are displayed, stores them in a searchable log, and hides only the ones you allow it to hide. Critical WordPress notices are always protected.
 * Version: 2.0.0
 * Requires at least: 5.5
 * Requires PHP: 7.2
 * Author: ITBee Solution
 * Author URI: https://itbeesolution.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: beeclean-hide-admin-notices
 * Domain Path: /languages
 *
 * @package BeeClean
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BEECLEAN_VERSION', '2.0.0' );
define( 'BEECLEAN_FILE', __FILE__ );
define( 'BEECLEAN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BEECLEAN_URL', plugin_dir_url( __FILE__ ) );
define( 'BEECLEAN_BASENAME', plugin_basename( __FILE__ ) );

require_once BEECLEAN_DIR . 'includes/class-beeclean-settings.php';
require_once BEECLEAN_DIR . 'includes/class-beeclean-log.php';
require_once BEECLEAN_DIR . 'includes/class-beeclean-sources.php';
require_once BEECLEAN_DIR . 'includes/class-beeclean-classifier.php';
require_once BEECLEAN_DIR . 'includes/class-beeclean-capture.php';
require_once BEECLEAN_DIR . 'includes/class-beeclean-admin.php';
require_once BEECLEAN_DIR . 'includes/class-beeclean-actions.php';
require_once BEECLEAN_DIR . 'includes/class-beeclean-plugin.php';

/**
 * Returns the main plugin instance.
 *
 * @return BeeClean_Plugin
 */
function beeclean() {
	static $instance = null;

	if ( null === $instance ) {
		$instance = new BeeClean_Plugin();
	}

	return $instance;
}

/**
 * Runs on plugin activation.
 *
 * @return void
 */
function beeclean_activate() {
	BeeClean_Settings::install_defaults();
	update_option( 'beeclean_version', BEECLEAN_VERSION, false );
}
register_activation_hook( __FILE__, 'beeclean_activate' );

/**
 * Runs on plugin deactivation.
 *
 * Nothing is deleted here: stored notices and settings are kept so that
 * reactivating the plugin restores the previous state. Use the uninstall
 * routine (deleting the plugin) to remove all stored data.
 *
 * @return void
 */
function beeclean_deactivate() {
	delete_transient( 'beeclean_paused_until' );
}
register_deactivation_hook( __FILE__, 'beeclean_deactivate' );

beeclean()->init();
