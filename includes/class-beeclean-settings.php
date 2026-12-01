<?php
/**
 * Settings storage, defaults and sanitization.
 *
 * @package BeeClean
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles the plugin settings option.
 */
class BeeClean_Settings {

	/**
	 * Option name holding the settings array.
	 */
	const OPTION = 'beeclean_settings';

	/**
	 * Cached settings for the current request.
	 *
	 * @var array|null
	 */
	protected static $cache = null;

	/**
	 * Returns the default settings.
	 *
	 * Notices classed as errors are not hidden by default: an administrator
	 * normally needs to act on them.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'          => 1,
			'hide_types'       => array( 'info', 'success' ),
			'log_enabled'      => 1,
			'log_limit'        => 100,
			'log_days'         => 30,
			'excluded_screens' => array( 'plugins', 'update-core', 'site-health', 'plugin-install', 'theme-install' ),
			'adminbar'         => 1,
		);
	}

	/**
	 * Returns the list of notice types BeeClean understands.
	 *
	 * @return array Type key => translated label.
	 */
	public static function types() {
		return array(
			'success' => __( 'Success', 'beeclean-hide-admin-notices' ),
			'info'    => __( 'Information', 'beeclean-hide-admin-notices' ),
			'warning' => __( 'Warning', 'beeclean-hide-admin-notices' ),
			'error'   => __( 'Error', 'beeclean-hide-admin-notices' ),
		);
	}

	/**
	 * Returns the admin screens that can be protected from hiding.
	 *
	 * @return array Screen id => translated label.
	 */
	public static function protectable_screens() {
		return array(
			'plugins'         => __( 'Plugins', 'beeclean-hide-admin-notices' ),
			'update-core'     => __( 'Updates', 'beeclean-hide-admin-notices' ),
			'site-health'     => __( 'Site Health', 'beeclean-hide-admin-notices' ),
			'plugin-install'  => __( 'Add Plugins', 'beeclean-hide-admin-notices' ),
			'theme-install'   => __( 'Add Themes', 'beeclean-hide-admin-notices' ),
			'themes'          => __( 'Themes', 'beeclean-hide-admin-notices' ),
			'tools'           => __( 'Tools', 'beeclean-hide-admin-notices' ),
			'options-general' => __( 'General Settings', 'beeclean-hide-admin-notices' ),
		);
	}

	/**
	 * Returns the allowed values for the log size limit.
	 *
	 * @return array
	 */
	public static function log_limits() {
		return array( 25, 50, 100, 250 );
	}

	/**
	 * Returns the allowed values for the log retention period, in days.
	 *
	 * @return array
	 */
	public static function log_day_options() {
		return array( 7, 14, 30, 90, 0 );
	}

	/**
	 * Returns all settings, merged over the defaults.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}

		$stored = get_option( self::OPTION, array() );

		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		self::$cache = wp_parse_args( $stored, self::defaults() );

		return self::$cache;
	}

	/**
	 * Returns a single setting.
	 *
	 * @param string $key      Setting key.
	 * @param mixed  $fallback Value returned when the key is unknown.
	 * @return mixed
	 */
	public static function get( $key, $fallback = null ) {
		$all = self::all();

		return isset( $all[ $key ] ) ? $all[ $key ] : $fallback;
	}

	/**
	 * Replaces the stored settings.
	 *
	 * @param array $settings Settings to store.
	 * @return void
	 */
	public static function update( $settings ) {
		self::$cache = null;
		update_option( self::OPTION, self::sanitize( $settings ) );
	}

	/**
	 * Writes the default settings if the plugin has never been configured.
	 *
	 * @return void
	 */
	public static function install_defaults() {
		$stored = get_option( self::OPTION, false );

		if ( false === $stored || ! is_array( $stored ) ) {
			add_option( self::OPTION, self::defaults() );
		}

		self::$cache = null;
	}

	/**
	 * Sanitizes a settings array coming from the settings form.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$defaults = self::defaults();
		$clean    = array();

		if ( ! is_array( $input ) ) {
			$input = array();
		}

		$clean['enabled']     = empty( $input['enabled'] ) ? 0 : 1;
		$clean['log_enabled'] = empty( $input['log_enabled'] ) ? 0 : 1;
		$clean['adminbar']    = empty( $input['adminbar'] ) ? 0 : 1;

		$types = array();

		if ( isset( $input['hide_types'] ) && is_array( $input['hide_types'] ) ) {
			foreach ( $input['hide_types'] as $type ) {
				$type = sanitize_key( $type );

				if ( array_key_exists( $type, self::types() ) ) {
					$types[] = $type;
				}
			}
		}

		$clean['hide_types'] = array_values( array_unique( $types ) );

		$limit              = isset( $input['log_limit'] ) ? absint( $input['log_limit'] ) : $defaults['log_limit'];
		$clean['log_limit'] = in_array( $limit, self::log_limits(), true ) ? $limit : $defaults['log_limit'];

		$days              = isset( $input['log_days'] ) ? absint( $input['log_days'] ) : $defaults['log_days'];
		$clean['log_days'] = in_array( $days, self::log_day_options(), true ) ? $days : $defaults['log_days'];

		$screens = array();

		if ( isset( $input['excluded_screens'] ) && is_array( $input['excluded_screens'] ) ) {
			$allowed = self::protectable_screens();

			foreach ( $input['excluded_screens'] as $screen ) {
				$screen = sanitize_key( $screen );

				if ( isset( $allowed[ $screen ] ) ) {
					$screens[] = $screen;
				}
			}
		}

		$clean['excluded_screens'] = array_values( array_unique( $screens ) );

		return $clean;
	}

	/**
	 * Tells whether BeeClean is currently paused.
	 *
	 * @return bool
	 */
	public static function is_paused() {
		$until = get_transient( 'beeclean_paused_until' );

		return ( $until && (int) $until > time() );
	}

	/**
	 * Returns the timestamp the pause expires at, or 0.
	 *
	 * @return int
	 */
	public static function paused_until() {
		$until = get_transient( 'beeclean_paused_until' );

		return $until ? (int) $until : 0;
	}

	/**
	 * Pauses hiding for a number of minutes.
	 *
	 * @param int $minutes Minutes to pause for.
	 * @return void
	 */
	public static function pause( $minutes ) {
		$minutes = max( 1, min( 240, absint( $minutes ) ) );
		$until   = time() + ( $minutes * MINUTE_IN_SECONDS );

		set_transient( 'beeclean_paused_until', $until, $minutes * MINUTE_IN_SECONDS );
	}

	/**
	 * Cancels an active pause.
	 *
	 * @return void
	 */
	public static function resume() {
		delete_transient( 'beeclean_paused_until' );
	}
}
