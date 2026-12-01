<?php
/**
 * Storage for captured notices.
 *
 * @package BeeClean
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores captured notices in a single, size-capped option.
 *
 * A custom table is deliberately not used: the log is capped at a few hundred
 * short records, so a single autoload-disabled option keeps the plugin free of
 * schema upgrades and of any hand-written SQL.
 */
class BeeClean_Log {

	/**
	 * Option name holding the log.
	 */
	const OPTION = 'beeclean_log';

	/**
	 * Seconds to wait before refreshing the "last seen" value of a repeat notice.
	 */
	const TOUCH_INTERVAL = 300;

	/**
	 * Maximum stored length of the plain-text message.
	 */
	const MESSAGE_LIMIT = 400;

	/**
	 * Maximum stored length of the captured markup.
	 */
	const HTML_LIMIT = 1200;

	/**
	 * In-request copy of the log.
	 *
	 * @var array|null
	 */
	protected static $cache = null;

	/**
	 * True when the log changed during this request.
	 *
	 * @var bool
	 */
	protected static $dirty = false;

	/**
	 * Returns the whole log, newest first.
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
	 * Returns log entries sorted by the time they were last seen, newest first.
	 *
	 * @param array $args Optional filters: type, source, search.
	 * @return array
	 */
	public static function query( $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'type'   => '',
				'source' => '',
				'search' => '',
			)
		);

		$entries = self::all();

		if ( '' !== $args['type'] ) {
			$type    = $args['type'];
			$entries = array_filter(
				$entries,
				function ( $entry ) use ( $type ) {
					return isset( $entry['type'] ) && $entry['type'] === $type;
				}
			);
		}

		if ( '' !== $args['source'] ) {
			$source  = $args['source'];
			$entries = array_filter(
				$entries,
				function ( $entry ) use ( $source ) {
					return isset( $entry['source'] ) && $entry['source'] === $source;
				}
			);
		}

		if ( '' !== $args['search'] ) {
			$needle  = strtolower( $args['search'] );
			$entries = array_filter(
				$entries,
				function ( $entry ) use ( $needle ) {
					$haystack = strtolower( $entry['message'] . ' ' . $entry['source_name'] );

					return ( false !== strpos( $haystack, $needle ) );
				}
			);
		}

		uasort(
			$entries,
			function ( $a, $b ) {
				$a_time = isset( $a['last_seen'] ) ? (int) $a['last_seen'] : 0;
				$b_time = isset( $b['last_seen'] ) ? (int) $b['last_seen'] : 0;

				if ( $a_time === $b_time ) {
					return 0;
				}

				return ( $a_time > $b_time ) ? -1 : 1;
			}
		);

		return $entries;
	}

	/**
	 * Records a captured notice, or updates the existing record for it.
	 *
	 * @param array $notice {
	 *     Notice data.
	 *
	 *     @type string $signature   Stable hash identifying the notice.
	 *     @type string $type        One of success, info, warning, error.
	 *     @type string $source      Source key, e.g. a plugin basename.
	 *     @type string $source_name Human readable source name.
	 *     @type string $message     Plain text message.
	 *     @type string $html        Captured markup.
	 *     @type string $screen      Admin screen id the notice appeared on.
	 * }
	 * @return bool True when the notice is safely recorded.
	 */
	public static function record( $notice ) {
		if ( empty( $notice['signature'] ) ) {
			return false;
		}

		$log = self::all();
		$now = time();
		$sig = $notice['signature'];

		if ( isset( $log[ $sig ] ) ) {
			$log[ $sig ]['count'] = isset( $log[ $sig ]['count'] ) ? (int) $log[ $sig ]['count'] + 1 : 1;

			$last = isset( $log[ $sig ]['last_seen'] ) ? (int) $log[ $sig ]['last_seen'] : 0;

			if ( ( $now - $last ) < self::TOUCH_INTERVAL ) {
				// Seen again moments ago: keep the count in memory only, so that a
				// busy dashboard does not write to the database on every page load.
				self::$cache = $log;

				return true;
			}

			$log[ $sig ]['last_seen'] = $now;
			$log[ $sig ]['screen']    = isset( $notice['screen'] ) ? $notice['screen'] : '';
		} else {
			$log[ $sig ] = array(
				'signature'   => $sig,
				'type'        => isset( $notice['type'] ) ? $notice['type'] : 'info',
				'source'      => isset( $notice['source'] ) ? $notice['source'] : 'unknown',
				'source_name' => isset( $notice['source_name'] ) ? $notice['source_name'] : __( 'Unknown', 'beeclean-hide-admin-notices' ),
				'message'     => isset( $notice['message'] ) ? $notice['message'] : '',
				'html'        => isset( $notice['html'] ) ? $notice['html'] : '',
				'screen'      => isset( $notice['screen'] ) ? $notice['screen'] : '',
				'first_seen'  => $now,
				'last_seen'   => $now,
				'count'       => 1,
			);
		}

		self::$cache = self::prune( $log );
		self::$dirty = true;

		return true;
	}

	/**
	 * Applies the size and age limits to a log array.
	 *
	 * @param array $log Log entries.
	 * @return array
	 */
	public static function prune( $log ) {
		$days = (int) BeeClean_Settings::get( 'log_days', 30 );

		if ( $days > 0 ) {
			$cutoff = time() - ( $days * DAY_IN_SECONDS );

			foreach ( $log as $sig => $entry ) {
				$last = isset( $entry['last_seen'] ) ? (int) $entry['last_seen'] : 0;

				if ( $last < $cutoff ) {
					unset( $log[ $sig ] );
				}
			}
		}

		$limit = (int) BeeClean_Settings::get( 'log_limit', 100 );

		if ( $limit > 0 && count( $log ) > $limit ) {
			uasort(
				$log,
				function ( $a, $b ) {
					$a_time = isset( $a['last_seen'] ) ? (int) $a['last_seen'] : 0;
					$b_time = isset( $b['last_seen'] ) ? (int) $b['last_seen'] : 0;

					if ( $a_time === $b_time ) {
						return 0;
					}

					return ( $a_time > $b_time ) ? -1 : 1;
				}
			);

			$log = array_slice( $log, 0, $limit, true );
		}

		return $log;
	}

	/**
	 * Removes a single entry.
	 *
	 * @param string $signature Entry signature.
	 * @return void
	 */
	public static function delete( $signature ) {
		$log = self::all();

		if ( isset( $log[ $signature ] ) ) {
			unset( $log[ $signature ] );

			self::$cache = $log;
			self::$dirty = true;
			self::flush();
		}
	}

	/**
	 * Empties the log.
	 *
	 * @return void
	 */
	public static function clear() {
		self::$cache = array();
		self::$dirty = true;
		self::flush();
	}

	/**
	 * Returns the number of stored entries.
	 *
	 * @return int
	 */
	public static function count() {
		return count( self::all() );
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

	/**
	 * Reduces a message to the stored length.
	 *
	 * @param string $text Plain text.
	 * @return string
	 */
	public static function trim_message( $text ) {
		$text = trim( preg_replace( '/\s+/u', ' ', (string) $text ) );

		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $text, 0, self::MESSAGE_LIMIT );
		}

		return substr( $text, 0, self::MESSAGE_LIMIT );
	}
}
