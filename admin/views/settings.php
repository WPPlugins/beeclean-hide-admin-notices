<?php
/**
 * BeeClean settings screen.
 *
 * @package BeeClean
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require BEECLEAN_DIR . 'admin/views/partials/header.php';

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Flag set by the Settings API after its own nonce check.
$beeclean_saved = isset( $_GET['settings-updated'] ) && 'true' === sanitize_key( wp_unslash( $_GET['settings-updated'] ) );
?>

<?php if ( $beeclean_saved ) : ?>
	<div class="notice notice-success is-dismissible">
		<p><?php esc_html_e( 'Settings saved.', 'beeclean-hide-admin-notices' ); ?></p>
	</div>
<?php endif; ?>

<div class="beeclean-panel">
	<form action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" method="post">
		<?php
		settings_fields( 'beeclean_settings_group' );
		do_settings_sections( 'beeclean-settings' );
		submit_button();
		?>
	</form>
</div>

<div class="beeclean-panel">
	<h2><?php esc_html_e( 'Stored data', 'beeclean-hide-admin-notices' ); ?></h2>
	<p>
		<?php
		echo esc_html(
			sprintf(
				/* translators: %d: number of stored notices. */
				_n( 'BeeClean is currently holding %d notice.', 'BeeClean is currently holding %d notices.', BeeClean_Log::count(), 'beeclean-hide-admin-notices' ),
				BeeClean_Log::count()
			)
		);
		?>
	</p>
	<p>
		<a class="button beeclean-clear" href="<?php echo esc_url( BeeClean_Actions::url( 'beeclean_clear_log', array(), 'beeclean-settings' ) ); ?>">
			<?php esc_html_e( 'Clear the notice log', 'beeclean-hide-admin-notices' ); ?>
		</a>
	</p>
	<p class="description">
		<?php esc_html_e( 'Deleting the plugin removes its settings, the notice log and the source list from your database. Deactivating it leaves everything in place.', 'beeclean-hide-admin-notices' ); ?>
	</p>
</div>

<div class="beeclean-panel">
	<h2><?php esc_html_e( 'Privacy', 'beeclean-hide-admin-notices' ); ?></h2>
	<p><?php esc_html_e( 'BeeClean makes no external requests and collects no analytics. Captured notices are kept in your own database, with scripts, styles, security tokens and anything that looks like a key or password stripped out before anything is written.', 'beeclean-hide-admin-notices' ); ?></p>
</div>

</div>
