<?php
/**
 * BeeClean dashboard screen.
 *
 * @package BeeClean
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require BEECLEAN_DIR . 'admin/views/partials/header.php';

$beeclean_log     = BeeClean_Log::query();
$beeclean_sources = BeeClean_Sources::all();
$beeclean_enabled = (bool) BeeClean_Settings::get( 'enabled' );
$beeclean_paused  = BeeClean_Settings::is_paused();
$beeclean_total   = 0;

foreach ( $beeclean_log as $beeclean_entry ) {
	$beeclean_total += isset( $beeclean_entry['count'] ) ? (int) $beeclean_entry['count'] : 0;
}

if ( $beeclean_paused ) {
	$beeclean_state_class = 'is-paused';
	$beeclean_state_label = __( 'Paused', 'beeclean-hide-admin-notices' );
} elseif ( $beeclean_enabled ) {
	$beeclean_state_class = 'is-active';
	$beeclean_state_label = __( 'Active', 'beeclean-hide-admin-notices' );
} else {
	$beeclean_state_class = 'is-off';
	$beeclean_state_label = __( 'Off', 'beeclean-hide-admin-notices' );
}
?>

<div class="beeclean-cards">
	<div class="beeclean-card beeclean-card-status <?php echo esc_attr( $beeclean_state_class ); ?>">
		<span class="beeclean-card-label"><?php esc_html_e( 'Status', 'beeclean-hide-admin-notices' ); ?></span>
		<span class="beeclean-card-value"><?php echo esc_html( $beeclean_state_label ); ?></span>
		<a class="button button-small" href="<?php echo esc_url( BeeClean_Actions::url( 'beeclean_toggle' ) ); ?>">
			<?php echo $beeclean_enabled ? esc_html__( 'Turn off', 'beeclean-hide-admin-notices' ) : esc_html__( 'Turn on', 'beeclean-hide-admin-notices' ); ?>
		</a>
	</div>

	<div class="beeclean-card">
		<span class="beeclean-card-label"><?php esc_html_e( 'Notices in the log', 'beeclean-hide-admin-notices' ); ?></span>
		<span class="beeclean-card-value"><?php echo esc_html( number_format_i18n( count( $beeclean_log ) ) ); ?></span>
		<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=beeclean-log' ) ); ?>">
			<?php esc_html_e( 'Open the log', 'beeclean-hide-admin-notices' ); ?>
		</a>
	</div>

	<div class="beeclean-card">
		<span class="beeclean-card-label"><?php esc_html_e( 'Times hidden', 'beeclean-hide-admin-notices' ); ?></span>
		<span class="beeclean-card-value"><?php echo esc_html( number_format_i18n( $beeclean_total ) ); ?></span>
		<span class="beeclean-card-note"><?php esc_html_e( 'Across every page load', 'beeclean-hide-admin-notices' ); ?></span>
	</div>

	<div class="beeclean-card">
		<span class="beeclean-card-label"><?php esc_html_e( 'Sources seen', 'beeclean-hide-admin-notices' ); ?></span>
		<span class="beeclean-card-value"><?php echo esc_html( number_format_i18n( count( $beeclean_sources ) ) ); ?></span>
		<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=beeclean-sources' ) ); ?>">
			<?php esc_html_e( 'Manage sources', 'beeclean-hide-admin-notices' ); ?>
		</a>
	</div>
</div>

<div class="beeclean-panel">
	<h2><?php esc_html_e( 'How BeeClean decides', 'beeclean-hide-admin-notices' ); ?></h2>
	<ul class="beeclean-rules">
		<li><?php esc_html_e( 'A notice is hidden only after a copy of it has been stored.', 'beeclean-hide-admin-notices' ); ?></li>
		<li><?php esc_html_e( 'WordPress core notices are never hidden: updates, paused plugins, recovery mode and the password nag always appear.', 'beeclean-hide-admin-notices' ); ?></li>
		<li><?php esc_html_e( 'Anything that reads as security, update or data related stays visible, whatever the settings say.', 'beeclean-hide-admin-notices' ); ?></li>
		<li><?php esc_html_e( 'Confirmations from a form you just submitted are always shown.', 'beeclean-hide-admin-notices' ); ?></li>
		<li><?php esc_html_e( 'Output that is not purely a notice, such as a script or a form, is left alone.', 'beeclean-hide-admin-notices' ); ?></li>
	</ul>
</div>

<div class="beeclean-panel">
	<h2><?php esc_html_e( 'Recently hidden', 'beeclean-hide-admin-notices' ); ?></h2>

	<?php if ( empty( $beeclean_log ) ) : ?>
		<div class="beeclean-empty">
			<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
			<p><strong><?php esc_html_e( 'Nothing has been hidden yet.', 'beeclean-hide-admin-notices' ); ?></strong></p>
			<p>
				<?php
				if ( $beeclean_enabled ) {
					esc_html_e( 'Browse your dashboard for a minute. As soon as a plugin prints a notice BeeClean may hide, it will appear here.', 'beeclean-hide-admin-notices' );
				} else {
					esc_html_e( 'BeeClean is switched off, so every notice is being shown. Turn it on to start capturing.', 'beeclean-hide-admin-notices' );
				}
				?>
			</p>
		</div>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped beeclean-table">
			<thead>
				<tr>
					<th scope="col" class="beeclean-col-type"><?php esc_html_e( 'Type', 'beeclean-hide-admin-notices' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Notice', 'beeclean-hide-admin-notices' ); ?></th>
					<th scope="col" class="beeclean-col-source"><?php esc_html_e( 'Source', 'beeclean-hide-admin-notices' ); ?></th>
					<th scope="col" class="beeclean-col-when"><?php esc_html_e( 'Last seen', 'beeclean-hide-admin-notices' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( array_slice( $beeclean_log, 0, 5, true ) as $beeclean_entry ) : ?>
				<tr>
					<td>
						<span class="beeclean-pill beeclean-pill-<?php echo esc_attr( $beeclean_entry['type'] ); ?>">
							<?php echo esc_html( $beeclean_entry['type'] ); ?>
						</span>
					</td>
					<td><?php echo esc_html( $beeclean_entry['message'] ); ?></td>
					<td><?php echo esc_html( $beeclean_entry['source_name'] ); ?></td>
					<td>
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: human readable time difference. */
								__( '%s ago', 'beeclean-hide-admin-notices' ),
								human_time_diff( (int) $beeclean_entry['last_seen'] )
							)
						);
						?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>

</div>
