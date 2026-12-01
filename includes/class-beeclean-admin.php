<?php
/**
 * Admin menus, settings registration and screen rendering.
 *
 * @package BeeClean
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the BeeClean admin area.
 */
class BeeClean_Admin {

	/**
	 * Capability required to see and change anything.
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * Page hook suffixes registered by the plugin.
	 *
	 * @var array
	 */
	protected $hooks = array();

	/**
	 * Registers the admin hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_bar_menu', array( $this, 'admin_bar' ), 100 );
	}

	/**
	 * Registers the BeeClean menu and its subpages.
	 *
	 * @return void
	 */
	public function register_menu() {
		$this->hooks['dashboard'] = add_menu_page(
			__( 'BeeClean', 'beeclean-hide-admin-notices' ),
			__( 'BeeClean', 'beeclean-hide-admin-notices' ),
			self::CAPABILITY,
			'beeclean',
			array( $this, 'render_dashboard' ),
			'dashicons-shield',
			65
		);

		$this->hooks['dashboard_sub'] = add_submenu_page(
			'beeclean',
			__( 'BeeClean Dashboard', 'beeclean-hide-admin-notices' ),
			__( 'Dashboard', 'beeclean-hide-admin-notices' ),
			self::CAPABILITY,
			'beeclean',
			array( $this, 'render_dashboard' )
		);

		$this->hooks['log'] = add_submenu_page(
			'beeclean',
			__( 'Hidden Notice Log', 'beeclean-hide-admin-notices' ),
			__( 'Notice Log', 'beeclean-hide-admin-notices' ),
			self::CAPABILITY,
			'beeclean-log',
			array( $this, 'render_log' )
		);

		$this->hooks['sources'] = add_submenu_page(
			'beeclean',
			__( 'Notice Sources', 'beeclean-hide-admin-notices' ),
			__( 'Sources', 'beeclean-hide-admin-notices' ),
			self::CAPABILITY,
			'beeclean-sources',
			array( $this, 'render_sources' )
		);

		$this->hooks['settings'] = add_submenu_page(
			'beeclean',
			__( 'BeeClean Settings', 'beeclean-hide-admin-notices' ),
			__( 'Settings', 'beeclean-hide-admin-notices' ),
			self::CAPABILITY,
			'beeclean-settings',
			array( $this, 'render_settings' )
		);
	}

	/**
	 * Registers the settings, sections and fields.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'beeclean_settings_group',
			BeeClean_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'BeeClean_Settings', 'sanitize' ),
				'default'           => BeeClean_Settings::defaults(),
				'show_in_rest'      => false,
			)
		);

		add_settings_section(
			'beeclean_section_general',
			__( 'General', 'beeclean-hide-admin-notices' ),
			array( $this, 'section_general' ),
			'beeclean-settings'
		);

		add_settings_field(
			'beeclean_enabled',
			__( 'Hide notices', 'beeclean-hide-admin-notices' ),
			array( $this, 'field_enabled' ),
			'beeclean-settings',
			'beeclean_section_general'
		);

		add_settings_field(
			'beeclean_hide_types',
			__( 'Notice types BeeClean may hide', 'beeclean-hide-admin-notices' ),
			array( $this, 'field_hide_types' ),
			'beeclean-settings',
			'beeclean_section_general'
		);

		add_settings_field(
			'beeclean_excluded_screens',
			__( 'Always show notices on', 'beeclean-hide-admin-notices' ),
			array( $this, 'field_excluded_screens' ),
			'beeclean-settings',
			'beeclean_section_general'
		);

		add_settings_field(
			'beeclean_adminbar',
			__( 'Toolbar indicator', 'beeclean-hide-admin-notices' ),
			array( $this, 'field_adminbar' ),
			'beeclean-settings',
			'beeclean_section_general'
		);

		add_settings_section(
			'beeclean_section_log',
			__( 'Notice log', 'beeclean-hide-admin-notices' ),
			array( $this, 'section_log' ),
			'beeclean-settings'
		);

		add_settings_field(
			'beeclean_log_enabled',
			__( 'Keep a log', 'beeclean-hide-admin-notices' ),
			array( $this, 'field_log_enabled' ),
			'beeclean-settings',
			'beeclean_section_log'
		);

		add_settings_field(
			'beeclean_log_limit',
			__( 'Entries kept', 'beeclean-hide-admin-notices' ),
			array( $this, 'field_log_limit' ),
			'beeclean-settings',
			'beeclean_section_log'
		);

		add_settings_field(
			'beeclean_log_days',
			__( 'Delete entries after', 'beeclean-hide-admin-notices' ),
			array( $this, 'field_log_days' ),
			'beeclean-settings',
			'beeclean_section_log'
		);
	}

	/**
	 * Describes the general section.
	 *
	 * @return void
	 */
	public function section_general() {
		echo '<p>' . esc_html__( 'BeeClean only hides a notice once it has stored a copy of it. WordPress core notices, settings confirmations and anything that reads as security or update related are always shown.', 'beeclean-hide-admin-notices' ) . '</p>';
	}

	/**
	 * Describes the log section.
	 *
	 * @return void
	 */
	public function section_log() {
		echo '<p>' . esc_html__( 'Captured notices are stored in your own database. Nothing is sent anywhere.', 'beeclean-hide-admin-notices' ) . '</p>';
	}

	/**
	 * Renders the master switch.
	 *
	 * @return void
	 */
	public function field_enabled() {
		$this->checkbox( 'enabled', __( 'Hide the notice types selected below', 'beeclean-hide-admin-notices' ) );
	}

	/**
	 * Renders the toolbar switch.
	 *
	 * @return void
	 */
	public function field_adminbar() {
		$this->checkbox( 'adminbar', __( 'Show how many notices were hidden in the toolbar', 'beeclean-hide-admin-notices' ) );
	}

	/**
	 * Renders the log switch.
	 *
	 * @return void
	 */
	public function field_log_enabled() {
		$this->checkbox( 'log_enabled', __( 'Store every notice BeeClean hides', 'beeclean-hide-admin-notices' ) );
		echo '<p class="description">' . esc_html__( 'BeeClean never hides a notice it cannot keep a copy of. Turning the log off therefore stops it hiding anything at all.', 'beeclean-hide-admin-notices' ) . '</p>';
	}

	/**
	 * Renders the hideable types field.
	 *
	 * @return void
	 */
	public function field_hide_types() {
		$selected = (array) BeeClean_Settings::get( 'hide_types', array() );

		echo '<fieldset>';

		foreach ( BeeClean_Settings::types() as $key => $label ) {
			printf(
				'<label class="beeclean-choice"><input type="checkbox" name="%1$s[hide_types][]" value="%2$s" %3$s> %4$s</label>',
				esc_attr( BeeClean_Settings::OPTION ),
				esc_attr( $key ),
				checked( in_array( $key, $selected, true ), true, false ),
				esc_html( $label )
			);
		}

		echo '</fieldset>';
		echo '<p class="description">' . esc_html__( 'Error notices are left visible by default because they usually need an answer.', 'beeclean-hide-admin-notices' ) . '</p>';
	}

	/**
	 * Renders the protected screens field.
	 *
	 * @return void
	 */
	public function field_excluded_screens() {
		$selected = (array) BeeClean_Settings::get( 'excluded_screens', array() );

		echo '<fieldset>';

		foreach ( BeeClean_Settings::protectable_screens() as $key => $label ) {
			printf(
				'<label class="beeclean-choice"><input type="checkbox" name="%1$s[excluded_screens][]" value="%2$s" %3$s> %4$s</label>',
				esc_attr( BeeClean_Settings::OPTION ),
				esc_attr( $key ),
				checked( in_array( $key, $selected, true ), true, false ),
				esc_html( $label )
			);
		}

		echo '</fieldset>';
		echo '<p class="description">' . esc_html__( 'Screens where a notice is usually the answer to something you just did.', 'beeclean-hide-admin-notices' ) . '</p>';
	}

	/**
	 * Renders the log size field.
	 *
	 * @return void
	 */
	public function field_log_limit() {
		$current = (int) BeeClean_Settings::get( 'log_limit', 100 );

		echo '<select name="' . esc_attr( BeeClean_Settings::OPTION ) . '[log_limit]">';

		foreach ( BeeClean_Settings::log_limits() as $limit ) {
			printf(
				'<option value="%1$d" %2$s>%3$s</option>',
				esc_attr( $limit ),
				selected( $current, $limit, false ),
				esc_html(
					sprintf(
						/* translators: %d: number of log entries. */
						_n( '%d notice', '%d notices', $limit, 'beeclean-hide-admin-notices' ),
						$limit
					)
				)
			);
		}

		echo '</select>';
	}

	/**
	 * Renders the retention field.
	 *
	 * @return void
	 */
	public function field_log_days() {
		$current = (int) BeeClean_Settings::get( 'log_days', 30 );

		echo '<select name="' . esc_attr( BeeClean_Settings::OPTION ) . '[log_days]">';

		foreach ( BeeClean_Settings::log_day_options() as $days ) {
			if ( 0 === $days ) {
				$label = __( 'Never', 'beeclean-hide-admin-notices' );
			} else {
				/* translators: %d: number of days. */
				$label = sprintf( _n( '%d day', '%d days', $days, 'beeclean-hide-admin-notices' ), $days );
			}

			printf(
				'<option value="%1$d" %2$s>%3$s</option>',
				esc_attr( $days ),
				selected( $current, $days, false ),
				esc_html( $label )
			);
		}

		echo '</select>';
	}

	/**
	 * Renders a single checkbox bound to a setting.
	 *
	 * @param string $key   Setting key.
	 * @param string $label Field label.
	 * @return void
	 */
	protected function checkbox( $key, $label ) {
		printf(
			'<label class="beeclean-choice"><input type="checkbox" name="%1$s[%2$s]" value="1" %3$s> %4$s</label>',
			esc_attr( BeeClean_Settings::OPTION ),
			esc_attr( $key ),
			checked( (bool) BeeClean_Settings::get( $key ), true, false ),
			esc_html( $label )
		);
	}

	/**
	 * Loads the stylesheet and script on BeeClean screens only.
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( ! in_array( $hook_suffix, $this->hooks, true ) ) {
			return;
		}

		wp_enqueue_style(
			'beeclean-admin',
			BEECLEAN_URL . 'assets/css/admin.css',
			array(),
			BEECLEAN_VERSION
		);

		wp_enqueue_script(
			'beeclean-admin',
			BEECLEAN_URL . 'assets/js/admin.js',
			array(),
			BEECLEAN_VERSION,
			true
		);

		wp_localize_script(
			'beeclean-admin',
			'beecleanL10n',
			array(
				'confirmClear'  => __( 'Clear the whole notice log? The stored copies cannot be recovered.', 'beeclean-hide-admin-notices' ),
				'confirmDelete' => __( 'Delete this entry from the log?', 'beeclean-hide-admin-notices' ),
			)
		);
	}

	/**
	 * Adds the toolbar indicator.
	 *
	 * @param WP_Admin_Bar $admin_bar Toolbar instance.
	 * @return void
	 */
	public function admin_bar( $admin_bar ) {
		if ( ! is_admin() || ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		if ( ! BeeClean_Settings::get( 'adminbar' ) ) {
			return;
		}

		$hidden = beeclean()->capture()->hidden_count();

		if ( BeeClean_Settings::is_paused() ) {
			$title = __( 'BeeClean paused', 'beeclean-hide-admin-notices' );
		} elseif ( ! BeeClean_Settings::get( 'enabled' ) ) {
			$title = __( 'BeeClean off', 'beeclean-hide-admin-notices' );
		} else {
			/* translators: %d: number of notices hidden on the current screen. */
			$title = sprintf( _n( '%d notice hidden', '%d notices hidden', $hidden, 'beeclean-hide-admin-notices' ), $hidden );
		}

		$admin_bar->add_node(
			array(
				'id'    => 'beeclean',
				'title' => '<span class="ab-icon dashicons dashicons-shield" aria-hidden="true"></span><span class="ab-label">' . esc_html( $title ) . '</span>',
				'href'  => admin_url( 'admin.php?page=beeclean' ),
			)
		);

		$admin_bar->add_node(
			array(
				'id'     => 'beeclean-log',
				'parent' => 'beeclean',
				'title'  => __( 'Open the notice log', 'beeclean-hide-admin-notices' ),
				'href'   => admin_url( 'admin.php?page=beeclean-log' ),
			)
		);

		if ( BeeClean_Settings::is_paused() ) {
			$admin_bar->add_node(
				array(
					'id'     => 'beeclean-resume',
					'parent' => 'beeclean',
					'title'  => __( 'Resume hiding', 'beeclean-hide-admin-notices' ),
					'href'   => BeeClean_Actions::url( 'beeclean_resume' ),
				)
			);
		} else {
			$admin_bar->add_node(
				array(
					'id'     => 'beeclean-pause',
					'parent' => 'beeclean',
					'title'  => __( 'Show all notices for 10 minutes', 'beeclean-hide-admin-notices' ),
					'href'   => BeeClean_Actions::url( 'beeclean_pause', array( 'minutes' => 10 ) ),
				)
			);
		}
	}

	/**
	 * Stops rendering if the current user may not be here.
	 *
	 * @return void
	 */
	protected function guard_screen() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die(
				esc_html__( 'You do not have permission to view this page.', 'beeclean-hide-admin-notices' ),
				esc_html__( 'Permission denied', 'beeclean-hide-admin-notices' ),
				array( 'response' => 403 )
			);
		}
	}

	/**
	 * Renders the dashboard screen.
	 *
	 * @return void
	 */
	public function render_dashboard() {
		$this->guard_screen();
		require BEECLEAN_DIR . 'admin/views/dashboard.php';
	}

	/**
	 * Renders the notice log screen.
	 *
	 * @return void
	 */
	public function render_log() {
		$this->guard_screen();
		require BEECLEAN_DIR . 'admin/views/log.php';
	}

	/**
	 * Renders the sources screen.
	 *
	 * @return void
	 */
	public function render_sources() {
		$this->guard_screen();
		require BEECLEAN_DIR . 'admin/views/sources.php';
	}

	/**
	 * Renders the settings screen.
	 *
	 * @return void
	 */
	public function render_settings() {
		$this->guard_screen();
		require BEECLEAN_DIR . 'admin/views/settings.php';
	}
}
