<?php
/**
 * Handles administrator actions submitted from the BeeClean screens.
 *
 * @package BeeClean
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and processes admin-post actions.
 */
class BeeClean_Actions {

	/**
	 * Capability required for every action on this screen.
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * Registers the action handlers.
	 *
	 * @return void
	 */
	public function init() {
		$actions = array(
			'beeclean_clear_log',
			'beeclean_delete_entry',
			'beeclean_allow_notice',
			'beeclean_revoke_notice',
			'beeclean_source_rule',
			'beeclean_pause',
			'beeclean_resume',
			'beeclean_toggle',
		);

		foreach ( $actions as $action ) {
			add_action( 'admin_post_' . $action, array( $this, str_replace( 'beeclean_', 'handle_', $action ) ) );
		}
	}

	/**
	 * Stops the request unless the user is allowed to perform the action.
	 *
	 * @param string $action Nonce action name.
	 * @return void
	 */
	protected function guard( $action ) {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die(
				esc_html__( 'You do not have permission to manage BeeClean.', 'beeclean-hide-admin-notices' ),
				esc_html__( 'Permission denied', 'beeclean-hide-admin-notices' ),
				array( 'response' => 403 )
			);
		}

		check_admin_referer( $action );
	}

	/**
	 * Sends the administrator back to the screen they came from.
	 *
	 * @param string $message Message code shown on arrival.
	 * @param string $page    BeeClean page slug to return to.
	 * @return void
	 */
	protected function back( $message, $page = 'beeclean' ) {
		$url = add_query_arg(
			array(
				'page'            => sanitize_key( $page ),
				'beeclean-notice' => sanitize_key( $message ),
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Reads the page the form was submitted from.
	 *
	 * @return string
	 */
	protected function return_page() {
		if ( empty( $_REQUEST['beeclean_page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The nonce and the capability are verified by guard() before any handler reads the request.
			return 'beeclean';
		}

		$page = sanitize_key( wp_unslash( $_REQUEST['beeclean_page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The nonce and the capability are verified by guard() before any handler reads the request.

		$allowed = array( 'beeclean', 'beeclean-log', 'beeclean-sources', 'beeclean-settings' );

		return in_array( $page, $allowed, true ) ? $page : 'beeclean';
	}

	/**
	 * Empties the notice log.
	 *
	 * @return void
	 */
	public function handle_clear_log() {
		$this->guard( 'beeclean_clear_log' );

		BeeClean_Log::clear();

		$this->back( 'log-cleared', $this->return_page() );
	}

	/**
	 * Deletes one entry from the notice log.
	 *
	 * @return void
	 */
	public function handle_delete_entry() {
		$this->guard( 'beeclean_delete_entry' );

		$signature = isset( $_REQUEST['signature'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['signature'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The nonce and the capability are verified by guard() before any handler reads the request.

		if ( preg_match( '/^[a-f0-9]{32}$/', $signature ) ) {
			BeeClean_Log::delete( $signature );
		}

		$this->back( 'entry-deleted', $this->return_page() );
	}

	/**
	 * Marks a notice so that it is shown again the next time it is produced.
	 *
	 * @return void
	 */
	public function handle_allow_notice() {
		$this->guard( 'beeclean_allow_notice' );

		$signature = isset( $_REQUEST['signature'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['signature'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The nonce and the capability are verified by guard() before any handler reads the request.

		if ( preg_match( '/^[a-f0-9]{32}$/', $signature ) ) {
			$allowed = get_option( 'beeclean_allowed', array() );
			$allowed = is_array( $allowed ) ? $allowed : array();

			if ( ! in_array( $signature, $allowed, true ) ) {
				$allowed[] = $signature;
				$allowed   = array_slice( $allowed, -200 );

				update_option( 'beeclean_allowed', $allowed, false );
			}
		}

		$this->back( 'notice-allowed', $this->return_page() );
	}

	/**
	 * Removes a notice from the always-show list.
	 *
	 * @return void
	 */
	public function handle_revoke_notice() {
		$this->guard( 'beeclean_revoke_notice' );

		$signature = isset( $_REQUEST['signature'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['signature'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The nonce and the capability are verified by guard() before any handler reads the request.

		if ( preg_match( '/^[a-f0-9]{32}$/', $signature ) ) {
			$allowed = get_option( 'beeclean_allowed', array() );
			$allowed = is_array( $allowed ) ? $allowed : array();
			$allowed = array_values( array_diff( $allowed, array( $signature ) ) );

			update_option( 'beeclean_allowed', $allowed, false );
		}

		$this->back( 'notice-revoked', $this->return_page() );
	}

	/**
	 * Applies a rule to one notice source.
	 *
	 * @return void
	 */
	public function handle_source_rule() {
		$this->guard( 'beeclean_source_rule' );

		$key  = isset( $_REQUEST['source'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['source'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The nonce and the capability are verified by guard() before any handler reads the request.
		$rule = isset( $_REQUEST['rule'] ) ? sanitize_key( wp_unslash( $_REQUEST['rule'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The nonce and the capability are verified by guard() before any handler reads the request.
		$days = isset( $_REQUEST['days'] ) ? absint( wp_unslash( $_REQUEST['days'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The nonce and the capability are verified by guard() before any handler reads the request.

		if ( $days > 365 ) {
			$days = 365;
		}

		if ( '' !== $key ) {
			BeeClean_Sources::set_rule( $key, $rule, $days );
		}

		$this->back( 'source-updated', $this->return_page() );
	}

	/**
	 * Pauses hiding for a short period.
	 *
	 * @return void
	 */
	public function handle_pause() {
		$this->guard( 'beeclean_pause' );

		$minutes = isset( $_REQUEST['minutes'] ) ? absint( wp_unslash( $_REQUEST['minutes'] ) ) : 10; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The nonce and the capability are verified by guard() before any handler reads the request.

		BeeClean_Settings::pause( $minutes );

		$this->back( 'paused', $this->return_page() );
	}

	/**
	 * Ends an active pause.
	 *
	 * @return void
	 */
	public function handle_resume() {
		$this->guard( 'beeclean_resume' );

		BeeClean_Settings::resume();

		$this->back( 'resumed', $this->return_page() );
	}

	/**
	 * Turns BeeClean on or off from the dashboard.
	 *
	 * @return void
	 */
	public function handle_toggle() {
		$this->guard( 'beeclean_toggle' );

		$settings            = BeeClean_Settings::all();
		$settings['enabled'] = empty( $settings['enabled'] ) ? 1 : 0;

		BeeClean_Settings::update( $settings );

		$this->back( empty( $settings['enabled'] ) ? 'disabled' : 'enabled', $this->return_page() );
	}

	/**
	 * Returns the message shown after an action, if any.
	 *
	 * @return string
	 */
	public static function current_message() {
		if ( empty( $_GET['beeclean-notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only message code set by this plugin when it redirects.
			return '';
		}

		$code = sanitize_key( wp_unslash( $_GET['beeclean-notice'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only message code set by this plugin when it redirects.

		$messages = array(
			'log-cleared'    => __( 'The notice log has been cleared.', 'beeclean-hide-admin-notices' ),
			'entry-deleted'  => __( 'The log entry has been deleted.', 'beeclean-hide-admin-notices' ),
			'notice-allowed' => __( 'That notice will be shown again the next time its plugin produces it.', 'beeclean-hide-admin-notices' ),
			'notice-revoked' => __( 'That notice is back under the normal BeeClean rules.', 'beeclean-hide-admin-notices' ),
			'source-updated' => __( 'The rule for that source has been saved.', 'beeclean-hide-admin-notices' ),
			'paused'         => __( 'BeeClean is paused. Every notice will be shown until the pause ends.', 'beeclean-hide-admin-notices' ),
			'resumed'        => __( 'BeeClean is active again.', 'beeclean-hide-admin-notices' ),
			'enabled'        => __( 'BeeClean is now enabled.', 'beeclean-hide-admin-notices' ),
			'disabled'       => __( 'BeeClean is now disabled. No notices will be hidden.', 'beeclean-hide-admin-notices' ),
		);

		return isset( $messages[ $code ] ) ? $messages[ $code ] : '';
	}

	/**
	 * Builds a nonce protected action URL.
	 *
	 * @param string $action Action name.
	 * @param array  $args   Extra query arguments.
	 * @param string $page   Page to return to.
	 * @return string
	 */
	public static function url( $action, $args = array(), $page = 'beeclean' ) {
		$args['action']        = $action;
		$args['beeclean_page'] = $page;

		return wp_nonce_url( add_query_arg( $args, admin_url( 'admin-post.php' ) ), $action );
	}
}
