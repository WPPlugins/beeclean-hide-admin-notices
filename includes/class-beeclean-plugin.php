<?php
/**
 * Wires the plugin together.
 *
 * @package BeeClean
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin container.
 */
class BeeClean_Plugin {

	/**
	 * Capture engine.
	 *
	 * @var BeeClean_Capture
	 */
	protected $capture;

	/**
	 * Admin screens.
	 *
	 * @var BeeClean_Admin
	 */
	protected $admin;

	/**
	 * Admin actions.
	 *
	 * @var BeeClean_Actions
	 */
	protected $actions;

	/**
	 * True once init() has run.
	 *
	 * @var bool
	 */
	protected $booted = false;

	/**
	 * Builds the plugin objects.
	 */
	public function __construct() {
		$this->capture = new BeeClean_Capture();
		$this->admin   = new BeeClean_Admin();
		$this->actions = new BeeClean_Actions();
	}

	/**
	 * Returns the capture engine.
	 *
	 * @return BeeClean_Capture
	 */
	public function capture() {
		return $this->capture;
	}

	/**
	 * Registers every hook the plugin needs.
	 *
	 * @return void
	 */
	public function init() {
		if ( $this->booted ) {
			return;
		}

		$this->booted = true;

		add_action( 'admin_init', array( $this, 'maybe_upgrade' ) );
		add_filter( 'plugin_action_links_' . BEECLEAN_BASENAME, array( $this, 'action_links' ) );

		$this->capture->init();
		$this->admin->init();
		$this->actions->init();
	}

	/**
	 * Writes defaults and clears expired rules after an update.
	 *
	 * @return void
	 */
	public function maybe_upgrade() {
		$stored = get_option( 'beeclean_version', '' );

		if ( BEECLEAN_VERSION === $stored ) {
			BeeClean_Sources::clear_expired_mutes();

			return;
		}

		BeeClean_Settings::install_defaults();
		BeeClean_Sources::clear_expired_mutes();

		update_option( 'beeclean_version', BEECLEAN_VERSION, false );
	}

	/**
	 * Adds a settings link on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function action_links( $links ) {
		$settings = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( admin_url( 'admin.php?page=beeclean-settings' ) ),
			esc_html__( 'Settings', 'beeclean-hide-admin-notices' )
		);

		array_unshift( $links, $settings );

		return $links;
	}
}
