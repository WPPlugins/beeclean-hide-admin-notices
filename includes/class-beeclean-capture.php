<?php
/**
 * Captures admin notices before WordPress prints them.
 *
 * @package BeeClean
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Intercepts the notice hooks and decides what is printed.
 *
 * Each callback registered on the notice hooks is detached and then run again,
 * one at a time, inside its own short lived output buffer. Running callbacks
 * individually is what makes it possible to tell which plugin produced which
 * notice, and it avoids buffering unrelated parts of the page.
 */
class BeeClean_Capture {

	/**
	 * Hooks that are intercepted.
	 *
	 * @var array
	 */
	protected $hooks = array( 'admin_notices', 'all_admin_notices' );

	/**
	 * Callbacks detached from each hook, keyed by hook name.
	 *
	 * @var array
	 */
	protected $stashed = array();

	/**
	 * Number of notices hidden during this request.
	 *
	 * @var int
	 */
	protected $hidden_count = 0;

	/**
	 * Hooks that have already been intercepted during this request.
	 *
	 * @var array
	 */
	protected $intercepted = array();

	/**
	 * Registers the interception hook.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'in_admin_header', array( $this, 'intercept' ), PHP_INT_MAX );
		add_action( 'shutdown', array( $this, 'persist' ), 1 );
	}

	/**
	 * Returns how many notices were hidden during this request.
	 *
	 * @return int
	 */
	public function hidden_count() {
		return $this->hidden_count;
	}

	/**
	 * Tells whether BeeClean should act on the current request.
	 *
	 * @return bool
	 */
	public function should_run() {
		if ( ! is_admin() ) {
			return false;
		}

		if ( wp_doing_ajax() || wp_doing_cron() ) {
			return false;
		}

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return false;
		}

		if ( is_network_admin() || is_user_admin() ) {
			// Network and user admin notices are left untouched. BeeClean stores
			// its settings per site, so acting there could hide a notice an
			// administrator has no BeeClean screen to review it on.
			return false;
		}

		if ( ! BeeClean_Settings::get( 'enabled' ) ) {
			return false;
		}

		// BeeClean never hides a notice it cannot keep a copy of. With the log
		// switched off there is nowhere to keep it, so nothing is hidden.
		if ( ! BeeClean_Settings::get( 'log_enabled' ) ) {
			return false;
		}

		if ( BeeClean_Settings::is_paused() ) {
			return false;
		}

		return true;
	}

	/**
	 * Detaches the notice callbacks and installs the BeeClean runner.
	 *
	 * @return void
	 */
	public function intercept() {
		if ( ! $this->should_run() ) {
			return;
		}

		global $wp_filter;

		foreach ( $this->hooks as $hook ) {
			// in_admin_header normally fires once per request. If anything fires
			// it again, the hook must not be intercepted a second time: the
			// BeeClean runner would end up stashing itself and recursing.
			if ( isset( $this->intercepted[ $hook ] ) ) {
				continue;
			}

			if ( empty( $wp_filter[ $hook ] ) || ! ( $wp_filter[ $hook ] instanceof WP_Hook ) ) {
				continue;
			}

			$callbacks = $wp_filter[ $hook ]->callbacks;

			if ( empty( $callbacks ) ) {
				continue;
			}

			$snapshot = array();

			foreach ( $callbacks as $priority => $registered ) {
				foreach ( $registered as $entry ) {
					if ( ! isset( $entry['function'] ) ) {
						continue;
					}

					if ( $this->is_own_callback( $entry['function'] ) ) {
						continue;
					}

					$snapshot[] = array(
						'function' => $entry['function'],
						'priority' => $priority,
					);
				}
			}

			if ( empty( $snapshot ) ) {
				continue;
			}

			foreach ( $snapshot as $entry ) {
				remove_action( $hook, $entry['function'], $entry['priority'] );
			}

			$this->stashed[ $hook ]     = $snapshot;
			$this->intercepted[ $hook ] = true;

			add_action( $hook, array( $this, 'run_' . str_replace( '-', '_', $hook ) ), 10 );
		}
	}

	/**
	 * Tells whether a callback belongs to the capture engine itself.
	 *
	 * @param mixed $callback Hook callback.
	 * @return bool
	 */
	protected function is_own_callback( $callback ) {
		return ( is_array( $callback ) && isset( $callback[0] ) && $callback[0] === $this );
	}

	/**
	 * Runs the stashed admin_notices callbacks.
	 *
	 * @return void
	 */
	public function run_admin_notices() {
		$this->run_hook( 'admin_notices' );
	}

	/**
	 * Runs the stashed all_admin_notices callbacks.
	 *
	 * @return void
	 */
	public function run_all_admin_notices() {
		$this->run_hook( 'all_admin_notices' );
	}

	/**
	 * Runs every stashed callback for a hook and prints what survives.
	 *
	 * @param string $hook Hook name.
	 * @return void
	 */
	protected function run_hook( $hook ) {
		if ( empty( $this->stashed[ $hook ] ) ) {
			return;
		}

		// The state is read again here: BeeClean may have been switched off or
		// paused between the moment the hook was intercepted and the moment the
		// notices are printed. When it is no longer active, every callback is
		// run and printed exactly as WordPress would have printed it.
		$active = $this->should_run();

		foreach ( $this->stashed[ $hook ] as $entry ) {
			$this->run_callback( $entry['function'], $active );
		}
	}

	/**
	 * Runs one callback and prints its output unless it may be hidden.
	 *
	 * @param mixed $callback Hook callback.
	 * @param bool  $active   Whether BeeClean is allowed to hide anything.
	 * @return void
	 * @throws Throwable Re-thrown from the notice callback so that a failure
	 *                   behaves exactly as it would without BeeClean.
	 */
	protected function run_callback( $callback, $active = true ) {
		if ( ! is_callable( $callback ) ) {
			return;
		}

		$html = '';

		ob_start();

		try {
			call_user_func( $callback );
		} catch ( Throwable $error ) {
			// The callback failed exactly as it would without BeeClean. Release
			// whatever it printed and let the error surface normally.
			$html = ob_get_clean();

			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Unmodified output of another plugin.

			throw $error;
		}

		$html = ob_get_clean();

		if ( '' === trim( (string) $html ) ) {
			return;
		}

		if ( ! $active || ! $this->hide( $callback, $html ) ) {
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Unmodified output of another plugin.
		}
	}

	/**
	 * Decides whether a captured notice may be hidden, and records it if so.
	 *
	 * @param mixed  $callback Hook callback that produced the markup.
	 * @param string $html     Captured markup.
	 * @return bool True when the notice must not be printed.
	 */
	protected function hide( $callback, $html ) {
		$source = BeeClean_Classifier::identify_source( $callback );

		// BeeClean never hides its own messages.
		if ( BEECLEAN_BASENAME === $source['key'] ) {
			return false;
		}

		// WordPress core notices cover updates, paused plugins, recovery mode and
		// similar states an administrator has to see.
		if ( 'core' === $source['kind'] ) {
			return false;
		}

		$inspection = BeeClean_Classifier::inspect( $html );

		// Output that is not purely a notice is never touched and never tracked.
		if ( ! $inspection['is_notice'] ) {
			return false;
		}

		if ( $inspection['protected'] ) {
			BeeClean_Sources::touch( $source['key'], $source['name'], false );

			return false;
		}

		if ( $this->screen_is_excluded() ) {
			BeeClean_Sources::touch( $source['key'], $source['name'], false );

			return false;
		}

		if ( $this->signature_allowed( BeeClean_Classifier::signature( $source['key'], $inspection['type'], $inspection['text'] ) ) ) {
			BeeClean_Sources::touch( $source['key'], $source['name'], false );

			return false;
		}

		$rule = BeeClean_Sources::rule_for( $source['key'] );

		if ( 'allow' === $rule ) {
			BeeClean_Sources::touch( $source['key'], $source['name'], false );

			return false;
		}

		$hide_types = (array) BeeClean_Settings::get( 'hide_types', array() );
		$hide       = ( 'mute' === $rule ) || in_array( $inspection['type'], $hide_types, true );

		/**
		 * Filters the decision to hide a single notice.
		 *
		 * @since 2.0.0
		 *
		 * @param bool   $hide       Whether the notice will be hidden.
		 * @param array  $source     Source description.
		 * @param array  $inspection Result of inspecting the markup.
		 * @param string $html       Captured markup.
		 */
		$hide = (bool) apply_filters( 'beeclean_should_hide_notice', $hide, $source, $inspection, $html );

		if ( ! $hide ) {
			BeeClean_Sources::touch( $source['key'], $source['name'], false );

			return false;
		}

		if ( BeeClean_Settings::get( 'log_enabled' ) ) {
			$stored = BeeClean_Log::record(
				array(
					'signature'   => BeeClean_Classifier::signature( $source['key'], $inspection['type'], $inspection['text'] ),
					'type'        => $inspection['type'],
					'source'      => $source['key'],
					'source_name' => $source['name'],
					'message'     => BeeClean_Log::trim_message( $inspection['text'] ),
					'html'        => $this->store_html( $html ),
					'screen'      => $this->current_screen_id(),
				)
			);

			if ( ! $stored ) {
				// A notice is only ever hidden once a copy of it is safely kept.
				return false;
			}
		}

		BeeClean_Sources::touch( $source['key'], $source['name'], true );
		++$this->hidden_count;

		return true;
	}

	/**
	 * Prepares captured markup for storage.
	 *
	 * @param string $html Captured markup.
	 * @return string
	 */
	protected function store_html( $html ) {
		$html = BeeClean_Classifier::redact( $html );
		$html = wp_kses( $html, $this->allowed_html() );
		$html = trim( preg_replace( '/\s+/u', ' ', $html ) );

		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $html, 0, BeeClean_Log::HTML_LIMIT );
		}

		return substr( $html, 0, BeeClean_Log::HTML_LIMIT );
	}

	/**
	 * Returns the tags kept in a stored notice.
	 *
	 * @return array
	 */
	public function allowed_html() {
		return array(
			'p'      => array(),
			'div'    => array( 'class' => array() ),
			'span'   => array( 'class' => array() ),
			'strong' => array(),
			'em'     => array(),
			'b'      => array(),
			'i'      => array(),
			'code'   => array(),
			'br'     => array(),
			'ul'     => array(),
			'ol'     => array(),
			'li'     => array(),
			'a'      => array(
				'href'   => array(),
				'title'  => array(),
				'target' => array(),
				'rel'    => array(),
			),
		);
	}

	/**
	 * Tells whether the current screen is protected from hiding.
	 *
	 * @return bool
	 */
	protected function screen_is_excluded() {
		$excluded = (array) BeeClean_Settings::get( 'excluded_screens', array() );

		if ( empty( $excluded ) ) {
			return false;
		}

		return in_array( $this->current_screen_id(), $excluded, true );
	}

	/**
	 * Returns the current admin screen id.
	 *
	 * @return string
	 */
	protected function current_screen_id() {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return '';
		}

		$screen = get_current_screen();

		return ( $screen && isset( $screen->id ) ) ? (string) $screen->id : '';
	}

	/**
	 * Tells whether an administrator asked for this exact notice to be shown.
	 *
	 * @param string $signature Notice signature.
	 * @return bool
	 */
	protected function signature_allowed( $signature ) {
		$allowed = get_option( 'beeclean_allowed', array() );

		return ( is_array( $allowed ) && in_array( $signature, $allowed, true ) );
	}

	/**
	 * Writes anything collected during the request to the database.
	 *
	 * @return void
	 */
	public function persist() {
		BeeClean_Log::flush();
		BeeClean_Sources::flush();
	}
}
