<?php
/**
 * Works out where a notice came from, what it is, and whether it may be hidden.
 *
 * @package BeeClean
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classifies captured notice output.
 */
class BeeClean_Classifier {

	/**
	 * Cache of resolved plugin names.
	 *
	 * @var array
	 */
	protected static $plugin_names = array();

	/**
	 * Identifies the source of a hook callback.
	 *
	 * @param mixed $callback The callback registered on the notice hook.
	 * @return array {
	 *     @type string $key  Stable source key.
	 *     @type string $name Human readable name.
	 *     @type string $kind One of core, plugin, mu-plugin, theme, unknown.
	 * }
	 */
	public static function identify_source( $callback ) {
		$unknown = array(
			'key'  => 'unknown',
			'name' => __( 'Unknown source', 'beeclean-hide-admin-notices' ),
			'kind' => 'unknown',
		);

		$file = self::callback_file( $callback );

		if ( '' === $file ) {
			return $unknown;
		}

		$file = wp_normalize_path( $file );

		$plugin_dir = wp_normalize_path( WP_PLUGIN_DIR );

		if ( 0 === strpos( $file, trailingslashit( $plugin_dir ) ) ) {
			$relative = ltrim( substr( $file, strlen( trailingslashit( $plugin_dir ) ) ), '/' );
			$parts    = explode( '/', $relative );
			$folder   = $parts[0];

			$basename = self::plugin_basename_from_folder( $folder, $relative );

			return array(
				'key'  => $basename,
				'name' => self::plugin_name( $basename, $folder ),
				'kind' => 'plugin',
			);
		}

		if ( defined( 'WPMU_PLUGIN_DIR' ) ) {
			$mu_dir = wp_normalize_path( WPMU_PLUGIN_DIR );

			if ( 0 === strpos( $file, trailingslashit( $mu_dir ) ) ) {
				$relative = ltrim( substr( $file, strlen( trailingslashit( $mu_dir ) ) ), '/' );

				return array(
					'key'  => 'mu:' . $relative,
					/* translators: %s: must-use plugin file name. */
					'name' => sprintf( __( 'Must-use plugin: %s', 'beeclean-hide-admin-notices' ), $relative ),
					'kind' => 'mu-plugin',
				);
			}
		}

		$theme_root = wp_normalize_path( get_theme_root() );

		if ( 0 === strpos( $file, trailingslashit( $theme_root ) ) ) {
			$relative = ltrim( substr( $file, strlen( trailingslashit( $theme_root ) ) ), '/' );
			$parts    = explode( '/', $relative );
			$slug     = $parts[0];
			$theme    = wp_get_theme( $slug );

			return array(
				'key'  => 'theme:' . $slug,
				/* translators: %s: theme name. */
				'name' => sprintf( __( 'Theme: %s', 'beeclean-hide-admin-notices' ), $theme->exists() ? $theme->get( 'Name' ) : $slug ),
				'kind' => 'theme',
			);
		}

		$abspath = wp_normalize_path( ABSPATH );

		if ( 0 === strpos( $file, $abspath . 'wp-admin/' ) || 0 === strpos( $file, $abspath . 'wp-includes/' ) ) {
			return array(
				'key'  => 'core',
				'name' => __( 'WordPress core', 'beeclean-hide-admin-notices' ),
				'kind' => 'core',
			);
		}

		return $unknown;
	}

	/**
	 * Resolves the file a callback is defined in.
	 *
	 * @param mixed $callback Hook callback.
	 * @return string Absolute path, or an empty string.
	 */
	protected static function callback_file( $callback ) {
		try {
			if ( is_string( $callback ) && false !== strpos( $callback, '::' ) ) {
				$parts = explode( '::', $callback, 2 );

				if ( ! class_exists( $parts[0] ) ) {
					return '';
				}

				$reflection = new ReflectionMethod( $parts[0], $parts[1] );
			} elseif ( is_string( $callback ) ) {
				if ( ! function_exists( $callback ) ) {
					return '';
				}

				$reflection = new ReflectionFunction( $callback );
			} elseif ( $callback instanceof Closure ) {
				$reflection = new ReflectionFunction( $callback );
			} elseif ( is_array( $callback ) && 2 === count( $callback ) ) {
				$reflection = new ReflectionMethod( $callback[0], $callback[1] );
			} elseif ( is_object( $callback ) && method_exists( $callback, '__invoke' ) ) {
				$reflection = new ReflectionMethod( $callback, '__invoke' );
			} else {
				return '';
			}

			$file = $reflection->getFileName();

			return $file ? $file : '';
		} catch ( ReflectionException $e ) {
			return '';
		} catch ( Throwable $e ) {
			return '';
		}
	}

	/**
	 * Finds the plugin basename for a plugin folder.
	 *
	 * @param string $folder   Plugin folder name.
	 * @param string $relative Path of the file relative to the plugins directory.
	 * @return string
	 */
	protected static function plugin_basename_from_folder( $folder, $relative ) {
		if ( $folder === $relative ) {
			// Single file plugin living directly in the plugins directory.
			return $relative;
		}

		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugins = get_plugins();

		foreach ( array_keys( $plugins ) as $basename ) {
			if ( 0 === strpos( $basename, $folder . '/' ) ) {
				return $basename;
			}
		}

		return $folder . '/' . $folder . '.php';
	}

	/**
	 * Returns the display name of a plugin.
	 *
	 * @param string $basename Plugin basename.
	 * @param string $folder   Plugin folder, used as a fallback.
	 * @return string
	 */
	protected static function plugin_name( $basename, $folder ) {
		if ( isset( self::$plugin_names[ $basename ] ) ) {
			return self::$plugin_names[ $basename ];
		}

		$name = $folder;
		$file = WP_PLUGIN_DIR . '/' . $basename;

		if ( file_exists( $file ) ) {
			if ( ! function_exists( 'get_plugin_data' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}

			$data = get_plugin_data( $file, false, false );

			if ( ! empty( $data['Name'] ) ) {
				$name = $data['Name'];
			}
		}

		self::$plugin_names[ $basename ] = $name;

		return $name;
	}

	/**
	 * Inspects captured markup.
	 *
	 * @param string $html Markup produced by one notice callback.
	 * @return array {
	 *     @type bool   $is_notice True when the markup contains only notice elements.
	 *     @type string $type      Highest severity found.
	 *     @type string $text      Plain text of the notice.
	 *     @type bool   $protected True when the markup must never be hidden.
	 * }
	 */
	public static function inspect( $html ) {
		$result = array(
			'is_notice' => false,
			'type'      => 'info',
			'text'      => '',
			'protected' => false,
		);

		if ( '' === trim( (string) $html ) ) {
			return $result;
		}

		if ( ! class_exists( 'DOMDocument' ) ) {
			// Without the DOM extension BeeClean cannot verify what it would be
			// hiding, so it leaves the notice alone.
			return $result;
		}

		$previous = libxml_use_internal_errors( true );
		$document = new DOMDocument();
		$loaded   = $document->loadHTML(
			'<?xml encoding="utf-8" ?><div id="beeclean-capture-root">' . $html . '</div>'
		);
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		if ( ! $loaded ) {
			return $result;
		}

		$root = $document->getElementById( 'beeclean-capture-root' );

		if ( ! $root ) {
			return $result;
		}

		$severities = array();
		$texts      = array();
		$elements   = 0;

		// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOMDocument properties are defined by the PHP DOM extension.
		foreach ( $root->childNodes as $node ) {
			if ( XML_TEXT_NODE === $node->nodeType ) {
				if ( '' !== trim( $node->textContent ) ) {
					// Loose text next to a notice: do not touch this output.
					return $result;
				}

				continue;
			}

			if ( XML_COMMENT_NODE === $node->nodeType ) {
				continue;
			}

			if ( XML_ELEMENT_NODE !== $node->nodeType ) {
				return $result;
			}

			$tag = strtolower( $node->nodeName );

			if ( in_array( $tag, array( 'script', 'style', 'iframe', 'form', 'input' ), true ) ) {
				// Markup that does more than display a message is never removed.
				return $result;
			}

			$classes = $node->hasAttribute( 'class' ) ? $node->getAttribute( 'class' ) : '';

			if ( ! self::is_notice_class( $classes ) ) {
				return $result;
			}

			++$elements;
			$severities[] = self::severity_from_class( $classes );
			$texts[]      = $node->textContent;

			if ( self::has_protected_class( $classes ) ) {
				$result['protected'] = true;
			}
		}

		// phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase

		if ( 0 === $elements ) {
			return $result;
		}

		$result['is_notice'] = true;
		$result['type']      = self::highest_severity( $severities );
		$result['text']      = trim( preg_replace( '/\s+/u', ' ', implode( ' ', $texts ) ) );

		if ( self::matches_protected_pattern( $result['text'] ) ) {
			$result['protected'] = true;
		}

		return $result;
	}

	/**
	 * Tells whether a class attribute marks an admin notice.
	 *
	 * @param string $classes Class attribute value.
	 * @return bool
	 */
	protected static function is_notice_class( $classes ) {
		$list = preg_split( '/\s+/', strtolower( trim( $classes ) ) );

		if ( ! $list ) {
			return false;
		}

		$markers = array( 'notice', 'error', 'updated', 'update-nag', 'update-message' );

		foreach ( $list as $class ) {
			if ( in_array( $class, $markers, true ) ) {
				return true;
			}

			if ( 0 === strpos( $class, 'notice-' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Maps a class attribute to a severity.
	 *
	 * @param string $classes Class attribute value.
	 * @return string
	 */
	protected static function severity_from_class( $classes ) {
		$classes = ' ' . strtolower( $classes ) . ' ';

		if ( false !== strpos( $classes, 'notice-error' ) || preg_match( '/\serror\s/', $classes ) ) {
			return 'error';
		}

		if ( false !== strpos( $classes, 'notice-warning' ) || false !== strpos( $classes, 'update-nag' ) ) {
			return 'warning';
		}

		if ( false !== strpos( $classes, 'notice-success' ) || preg_match( '/\supdated\s/', $classes ) ) {
			return 'success';
		}

		return 'info';
	}

	/**
	 * Returns the most severe value in a list.
	 *
	 * @param array $severities Severity values.
	 * @return string
	 */
	protected static function highest_severity( $severities ) {
		$order = array(
			'info'    => 0,
			'success' => 1,
			'warning' => 2,
			'error'   => 3,
		);
		$best  = 'info';

		foreach ( $severities as $severity ) {
			if ( isset( $order[ $severity ] ) && $order[ $severity ] > $order[ $best ] ) {
				$best = $severity;
			}
		}

		return $best;
	}

	/**
	 * Tells whether a class attribute marks a notice that must stay visible.
	 *
	 * @param string $classes Class attribute value.
	 * @return bool
	 */
	protected static function has_protected_class( $classes ) {
		$classes = strtolower( $classes );

		/**
		 * Filters the class names that make a notice permanently visible.
		 *
		 * @since 2.0.0
		 *
		 * @param array $classes Class names.
		 */
		$protected = apply_filters(
			'beeclean_protected_classes',
			array( 'settings-error', 'update-message', 'notice-alt' )
		);

		foreach ( (array) $protected as $class ) {
			if ( false !== strpos( $classes, strtolower( $class ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Tells whether notice text looks too important to hide.
	 *
	 * @param string $text Plain text of the notice.
	 * @return bool
	 */
	protected static function matches_protected_pattern( $text ) {
		/**
		 * Filters the phrases that make a notice permanently visible.
		 *
		 * @since 2.0.0
		 *
		 * @param array $patterns Lower case phrases.
		 */
		$patterns = apply_filters(
			'beeclean_protected_patterns',
			array(
				'security',
				'vulnerab',
				'malware',
				'critical',
				'fatal error',
				'php version',
				'recovery mode',
				'insecure',
				'compromis',
				'action required',
				'data loss',
				'backup failed',
				'database error',
				'disk space',
			)
		);

		$text = strtolower( $text );

		foreach ( (array) $patterns as $pattern ) {
			if ( '' !== $pattern && false !== strpos( $text, strtolower( $pattern ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Removes values that should not be written to the database.
	 *
	 * @param string $html Captured markup.
	 * @return string
	 */
	public static function redact( $html ) {
		$html = (string) $html;

		// Drop anything executable or style related before storing.
		$html = preg_replace( '#<script\b[^>]*>.*?</script>#is', '', $html );
		$html = preg_replace( '#<style\b[^>]*>.*?</style>#is', '', $html );

		// Replace credentials and one time tokens carried in links.
		$html = preg_replace(
			'/((?:_wpnonce|nonce|key|token|secret|password|pwd|auth|api[_-]?key|licen[sc]e[_-]?key)=)[^&"\'\s<>]+/i',
			'$1[redacted]',
			$html
		);

		return (string) $html;
	}

	/**
	 * Builds a stable identifier for a notice.
	 *
	 * @param string $source Source key.
	 * @param string $type   Severity.
	 * @param string $text   Plain text message.
	 * @return string
	 */
	public static function signature( $source, $type, $text ) {
		$normalized = strtolower( trim( preg_replace( '/\s+/u', ' ', (string) $text ) ) );

		// Numbers change between page loads (counts, dates, versions); ignoring
		// them keeps one notice from filling the log with near-identical rows.
		$normalized = preg_replace( '/\d+/', '#', $normalized );

		if ( function_exists( 'mb_substr' ) ) {
			$normalized = mb_substr( $normalized, 0, 300 );
		} else {
			$normalized = substr( $normalized, 0, 300 );
		}

		return md5( $source . '|' . $type . '|' . $normalized );
	}
}
