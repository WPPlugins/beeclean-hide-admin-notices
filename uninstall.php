<?php
/**
 * Removes everything BeeClean stored.
 *
 * @package BeeClean
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Deletes the plugin options for the current site.
 *
 * @return void
 */
function beeclean_delete_site_data() {
	$options = array(
		'beeclean_settings',
		'beeclean_log',
		'beeclean_sources',
		'beeclean_allowed',
		'beeclean_version',
	);

	foreach ( $options as $option ) {
		delete_option( $option );
	}

	delete_transient( 'beeclean_paused_until' );
}

if ( is_multisite() ) {
	$beeclean_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $beeclean_sites as $beeclean_site_id ) {
		switch_to_blog( $beeclean_site_id );
		beeclean_delete_site_data();
		restore_current_blog();
	}
} else {
	beeclean_delete_site_data();
}
