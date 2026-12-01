<?php
/**
 * BeeClean notice log screen.
 *
 * @package BeeClean
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require BEECLEAN_DIR . 'admin/views/partials/header.php';

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read only filters on a listing screen.
$beeclean_filter_type   = isset( $_GET['bc_type'] ) ? sanitize_key( wp_unslash( $_GET['bc_type'] ) ) : '';
$beeclean_filter_source = isset( $_GET['bc_source'] ) ? sanitize_text_field( wp_unslash( $_GET['bc_source'] ) ) : '';
$beeclean_search        = isset( $_GET['bc_search'] ) ? sanitize_text_field( wp_unslash( $_GET['bc_search'] ) ) : '';
// phpcs:enable WordPress.Security.NonceVerification.Recommended

if ( ! array_key_exists( $beeclean_filter_type, BeeClean_Settings::types() ) ) {
	$beeclean_filter_type = '';
}

$beeclean_entries = BeeClean_Log::query(
	array(
		'type'   => $beeclean_filter_type,
		'source' => $beeclean_filter_source,
		'search' => $beeclean_search,
	)
);

$beeclean_allowed = get_option( 'beeclean_allowed', array() );
$beeclean_allowed = is_array( $beeclean_allowed ) ? $beeclean_allowed : array();
$beeclean_sources = BeeClean_Sources::all();
$beeclean_total   = BeeClean_Log::count();
$beeclean_kses    = beeclean()->capture()->allowed_html();
?>

<div class="beeclean-panel">
	<form method="get" class="beeclean-filters">
		<input type="hidden" name="page" value="beeclean-log">

		<label class="screen-reader-text" for="bc_search"><?php esc_html_e( 'Search notices', 'beeclean-hide-admin-notices' ); ?></label>
		<input type="search" id="bc_search" name="bc_search" value="<?php echo esc_attr( $beeclean_search ); ?>"
			placeholder="<?php esc_attr_e( 'Search notices', 'beeclean-hide-admin-notices' ); ?>">

		<label class="screen-reader-text" for="bc_type"><?php esc_html_e( 'Filter by type', 'beeclean-hide-admin-notices' ); ?></label>
		<select id="bc_type" name="bc_type">
			<option value=""><?php esc_html_e( 'All types', 'beeclean-hide-admin-notices' ); ?></option>
			<?php foreach ( BeeClean_Settings::types() as $beeclean_key => $beeclean_label ) : ?>
				<option value="<?php echo esc_attr( $beeclean_key ); ?>" <?php selected( $beeclean_filter_type, $beeclean_key ); ?>>
					<?php echo esc_html( $beeclean_label ); ?>
				</option>
			<?php endforeach; ?>
		</select>

		<label class="screen-reader-text" for="bc_source"><?php esc_html_e( 'Filter by source', 'beeclean-hide-admin-notices' ); ?></label>
		<select id="bc_source" name="bc_source">
			<option value=""><?php esc_html_e( 'All sources', 'beeclean-hide-admin-notices' ); ?></option>
			<?php foreach ( $beeclean_sources as $beeclean_source ) : ?>
				<option value="<?php echo esc_attr( $beeclean_source['key'] ); ?>" <?php selected( $beeclean_filter_source, $beeclean_source['key'] ); ?>>
					<?php echo esc_html( $beeclean_source['name'] ); ?>
				</option>
			<?php endforeach; ?>
		</select>

		<button type="submit" class="button"><?php esc_html_e( 'Filter', 'beeclean-hide-admin-notices' ); ?></button>

		<?php if ( '' !== $beeclean_search || '' !== $beeclean_filter_type || '' !== $beeclean_filter_source ) : ?>
			<a class="button button-link" href="<?php echo esc_url( admin_url( 'admin.php?page=beeclean-log' ) ); ?>">
				<?php esc_html_e( 'Reset', 'beeclean-hide-admin-notices' ); ?>
			</a>
		<?php endif; ?>

		<?php if ( $beeclean_total > 0 ) : ?>
			<a class="button button-secondary beeclean-clear" href="<?php echo esc_url( BeeClean_Actions::url( 'beeclean_clear_log', array(), 'beeclean-log' ) ); ?>">
				<?php esc_html_e( 'Clear log', 'beeclean-hide-admin-notices' ); ?>
			</a>
		<?php endif; ?>
	</form>
</div>

<?php if ( empty( $beeclean_entries ) ) : ?>
	<div class="beeclean-panel">
		<div class="beeclean-empty">
			<span class="dashicons dashicons-archive" aria-hidden="true"></span>
			<?php if ( 0 === $beeclean_total ) : ?>
				<p><strong><?php esc_html_e( 'The log is empty.', 'beeclean-hide-admin-notices' ); ?></strong></p>
				<p><?php esc_html_e( 'Every notice BeeClean hides is stored here with its type, source and message, so nothing is lost.', 'beeclean-hide-admin-notices' ); ?></p>
			<?php else : ?>
				<p><strong><?php esc_html_e( 'No notices match those filters.', 'beeclean-hide-admin-notices' ); ?></strong></p>
				<p>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=beeclean-log' ) ); ?>">
						<?php esc_html_e( 'Show every stored notice', 'beeclean-hide-admin-notices' ); ?>
					</a>
				</p>
			<?php endif; ?>
		</div>
	</div>
<?php else : ?>
	<table class="wp-list-table widefat fixed striped beeclean-table">
		<thead>
			<tr>
				<th scope="col" class="beeclean-col-type"><?php esc_html_e( 'Type', 'beeclean-hide-admin-notices' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Notice', 'beeclean-hide-admin-notices' ); ?></th>
				<th scope="col" class="beeclean-col-source"><?php esc_html_e( 'Source', 'beeclean-hide-admin-notices' ); ?></th>
				<th scope="col" class="beeclean-col-count"><?php esc_html_e( 'Seen', 'beeclean-hide-admin-notices' ); ?></th>
				<th scope="col" class="beeclean-col-when"><?php esc_html_e( 'Last seen', 'beeclean-hide-admin-notices' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ( $beeclean_entries as $beeclean_entry ) : ?>
			<?php $beeclean_is_allowed = in_array( $beeclean_entry['signature'], $beeclean_allowed, true ); ?>
			<tr>
				<td>
					<span class="beeclean-pill beeclean-pill-<?php echo esc_attr( $beeclean_entry['type'] ); ?>">
						<?php echo esc_html( $beeclean_entry['type'] ); ?>
					</span>
				</td>
				<td>
					<strong><?php echo esc_html( $beeclean_entry['message'] ); ?></strong>

					<?php if ( $beeclean_is_allowed ) : ?>
						<span class="beeclean-flag"><?php esc_html_e( 'Set to show again', 'beeclean-hide-admin-notices' ); ?></span>
					<?php endif; ?>

					<?php if ( ! empty( $beeclean_entry['html'] ) ) : ?>
						<details class="beeclean-details">
							<summary><?php esc_html_e( 'View the stored copy', 'beeclean-hide-admin-notices' ); ?></summary>
							<div class="beeclean-stored">
								<?php echo wp_kses( $beeclean_entry['html'], $beeclean_kses ); ?>
							</div>
							<p class="description">
								<?php esc_html_e( 'This is the copy BeeClean stored when the notice was hidden. It is a record, not a live notice.', 'beeclean-hide-admin-notices' ); ?>
							</p>
						</details>
					<?php endif; ?>

					<div class="row-actions beeclean-actions">
						<?php if ( $beeclean_is_allowed ) : ?>
							<span>
								<a href="<?php echo esc_url( BeeClean_Actions::url( 'beeclean_revoke_notice', array( 'signature' => $beeclean_entry['signature'] ), 'beeclean-log' ) ); ?>">
									<?php esc_html_e( 'Hide it again', 'beeclean-hide-admin-notices' ); ?>
								</a> |
							</span>
						<?php else : ?>
							<span>
								<a href="<?php echo esc_url( BeeClean_Actions::url( 'beeclean_allow_notice', array( 'signature' => $beeclean_entry['signature'] ), 'beeclean-log' ) ); ?>">
									<?php esc_html_e( 'Show this notice again', 'beeclean-hide-admin-notices' ); ?>
								</a> |
							</span>
						<?php endif; ?>
						<span class="trash">
							<a class="beeclean-delete" href="<?php echo esc_url( BeeClean_Actions::url( 'beeclean_delete_entry', array( 'signature' => $beeclean_entry['signature'] ), 'beeclean-log' ) ); ?>">
								<?php esc_html_e( 'Delete', 'beeclean-hide-admin-notices' ); ?>
							</a>
						</span>
					</div>
				</td>
				<td>
					<?php echo esc_html( $beeclean_entry['source_name'] ); ?>
					<?php if ( ! empty( $beeclean_entry['screen'] ) ) : ?>
						<span class="beeclean-muted"><?php echo esc_html( $beeclean_entry['screen'] ); ?></span>
					<?php endif; ?>
				</td>
				<td><?php echo esc_html( number_format_i18n( (int) $beeclean_entry['count'] ) ); ?></td>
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

	<p class="description beeclean-footnote">
		<?php esc_html_e( 'A notice can only be re-displayed by the plugin that created it. "Show this notice again" tells BeeClean to stop hiding it, so it appears the next time that plugin prints it.', 'beeclean-hide-admin-notices' ); ?>
	</p>
<?php endif; ?>

</div>
