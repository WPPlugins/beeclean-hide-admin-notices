<?php
/**
 * Per-source rules: allow lists and time limited mutes.
 *
 * @package BeeClean
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tracks every source that has produced a notice and the rule applied to it.
 */
class BeeClean_Sources {

	/**
	 * Option name holding the source registry.
	 */
	const OPTION = 'beeclean_sources';

	/**
	 * Maximum number of sources tracked.
	 */
	const LIMIT = 100;

	/**
	 * In-request copy of the registry.
	 *
	 * @var array|null
	 */
	protected static $cache = null;

	/**
	 * True when the registry changed during this request.
	 *
	 * @var bool
	 */
	protected static $dirty = false;

	/**
	 * Returns the whole registry.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$stored = get_option( self::OPTION, array() );

			self::$cache = is_array( $stored ) ? $stored : array();
		}

		return self::$cache;
	}

	/**
	 * Returns a single source record.
	 *
	 * @param string $key Source key.
	 * @return array|null
	 */
	public static function get( $key ) {
		$all = self::all();

		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Records that a source produced a notice.
	 *
	 * @param string $key    Source key.
	 * @param string $name   Human readable name.
	 * @param bool   $hidden Whether the notice was hidden.
	 * @return void
	 */
	public static function touch( $key, $name, $hidden ) {
		$all = self::all();
		$now = time();

		if ( ! isset( $all[ $key ] ) ) {
			if ( count( $all ) >= self::LIMIT ) {
				return;
			}

			$all[ $key ] = array(
				'key'         => $key,
				'name'        => $name,
				'seen'        => 0,
				'hidden'      => 0,
				'last_seen'   => 0,
				'rule'        => 'default',
				'muted_until' => 0,
			);
		}

		$all[ $key ]['name']      = $name;
		$all[ $key ]['seen']      = (int) $all[ $key ]['seen'] + 1;
		$all[ $key ]['hidden']    = (int) $all[ $key ]['hidden'] + ( $hidden ? 1 : 0 );
		$previous_seen            = (int) $all[ $key ]['last_seen'];
		$all[ $key ]['last_seen'] = $now;

		self::$cache = $all;

		// Only write when the record is new or has not been updated recently.
		if ( ( $now - $previous_seen ) >= BeeClean_Log::TOUCH_INTERVAL ) {
			self::$dirty = true;
		}
	}

	/**
	 * Returns the rule that applies to a source.
	 *
	 * @param string $key Source key.
	 * @return string One of default, allow, mute.
	 */
	public static function rule_for( $key ) {
		$source = self::get( $key );

		if ( ! $source ) {
			return 'default';
		}

		$rule = isset( $source['rule'] ) ? $source['rule'] : 'default';

		if ( 'mute' === $rule ) {
			$until = isset( $source['muted_until'] ) ? (int) $source['muted_until'] : 0;

			if ( $until > 0 && $until < time() ) {
				return 'default';
			}
		}

		return $rule;
	}

	/**
	 * Applies a rule to a source.
	 *
	 * @param string $key   Source key.
	 * @param string $rule  One of default, allow, mute.
	 * @param int    $days  Days the mute lasts, 0 for no expiry.
	 * @return bool True when the rule was stored.
	 */
	public static function set_rule( $key, $rule, $days = 0 ) {
		$all = self::all();

		if ( ! isset( $all[ $key ] ) ) {
			return false;
		}

		if ( ! in_array( $rule, array( 'default', 'allow', 'mute' ), true ) ) {
			return false;
		}

		$all[ $key ]['rule']        = $rule;
		$all[ $key ]['muted_until'] = 0;

		if ( 'mute' === $rule && $days > 0 ) {
			$all[ $key ]['muted_until'] = time() + ( absint( $days ) * DAY_IN_SECONDS );
		}

		self::$cache = $all;
		self::$dirty = true;
		self::flush();

		return true;
	}

	/**
	 * Clears any expired mute so the stored state matches what is applied.
	 *
	 * @return void
	 */
	public static function clear_expired_mutes() {
		$all     = self::all();
		$now     = time();
		$changed = false;

		foreach ( $all as $key => $source ) {
			if ( ! isset( $source['rule'] ) || 'mute' !== $source['rule'] ) {
				continue;
			}

			$until = isset( $source['muted_until'] ) ? (int) $source['muted_until'] : 0;

			if ( $until > 0 && $until < $now ) {
				$all[ $key ]['rule']        = 'default';
				$all[ $key ]['muted_until'] = 0;
				$changed                    = true;
			}
		}

		if ( $changed ) {
			self::$cache = $all;
			self::$dirty = true;
			self::flush();
		}
	}

	/**
	 * Removes every tracked source.
	 *
	 * @return void
	 */
	public static function clear() {
		self::$cache = array();
		self::$dirty = true;
		self::flush();
	}

	/**
	 * Writes pending changes to the database.
	 *
	 * @return void
	 */
	public static function flush() {
		if ( ! self::$dirty ) {
			return;
		}

		self::$dirty = false;

		update_option( self::OPTION, self::all(), false );
	}
}
