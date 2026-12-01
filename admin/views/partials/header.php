<?php
/**
 * Shared header for the BeeClean screens.
 *
 * @package BeeClean
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$beeclean_current = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'beeclean'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading the current screen only.

$beeclean_tabs = array(
	'beeclean'          => __( 'Dashboard', 'beeclean-hide-admin-notices' ),
	'beeclean-log'      => __( 'Notice Log', 'beeclean-hide-admin-notices' ),
	'beeclean-sources'  => __( 'Sources', 'beeclean-hide-admin-notices' ),
	'beeclean-settings' => __( 'Settings', 'beeclean-hide-admin-notices' ),
);

$beeclean_message = BeeClean_Actions::current_message();
?>
<div class="wrap beeclean-wrap">
	<h1 class="beeclean-title">
		<span class="dashicons dashicons-shield" aria-hidden="true"></span>
		<?php esc_html_e( 'BeeClean', 'beeclean-hide-admin-notices' ); ?>
	</h1>

	<nav class="nav-tab-wrapper beeclean-tabs" aria-label="<?php esc_attr_e( 'BeeClean sections', 'beeclean-hide-admin-notices' ); ?>">
		<?php foreach ( $beeclean_tabs as $beeclean_slug => $beeclean_label ) : ?>
			<a class="nav-tab <?php echo ( $beeclean_slug === $beeclean_current ) ? 'nav-tab-active' : ''; ?>"
				href="<?php echo esc_url( admin_url( 'admin.php?page=' . $beeclean_slug ) ); ?>">
				<?php echo esc_html( $beeclean_label ); ?>
			</a>
		<?php endforeach; ?>
	</nav>

	<?php if ( '' !== $beeclean_message ) : ?>
		<div class="notice notice-success is-dismissible">
			<p><?php echo esc_html( $beeclean_message ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( BeeClean_Settings::is_paused() ) : ?>
		<div class="notice notice-warning">
			<p>
				<?php
				printf(
					/* translators: %s: formatted time. */
					esc_html__( 'BeeClean is paused until %s. Every notice is being shown.', 'beeclean-hide-admin-notices' ),
					esc_html( date_i18n( get_option( 'time_format' ), BeeClean_Settings::paused_until() + ( (int) get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ) ) )
				);
				?>
				<a class="button button-small" href="<?php echo esc_url( BeeClean_Actions::url( 'beeclean_resume', array(), $beeclean_current ) ); ?>">
					<?php esc_html_e( 'Resume now', 'beeclean-hide-admin-notices' ); ?>
				</a>
			</p>
		</div>
	<?php endif; ?>
