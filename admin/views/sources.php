<?php
/**
 * BeeClean sources screen.
 *
 * @package BeeClean
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require BEECLEAN_DIR . 'admin/views/partials/header.php';

$beeclean_sources = BeeClean_Sources::all();

uasort(
	$beeclean_sources,
	function ( $a, $b ) {
		$a_hidden = isset( $a['hidden'] ) ? (int) $a['hidden'] : 0;
		$b_hidden = isset( $b['hidden'] ) ? (int) $b['hidden'] : 0;

		if ( $a_hidden === $b_hidden ) {
			return 0;
		}

		return ( $a_hidden > $b_hidden ) ? -1 : 1;
	}
);
?>

<div class="beeclean-panel">
	<h2><?php esc_html_e( 'Where your notices come from', 'beeclean-hide-admin-notices' ); ?></h2>
	<p class="description">
		<?php esc_html_e( 'Every plugin, theme or must-use plugin that has printed an admin notice since BeeClean was activated. Allow a source to let all of its notices through, or mute one to hide everything it prints for a while.', 'beeclean-hide-admin-notices' ); ?>
	</p>
</div>

<?php if ( empty( $beeclean_sources ) ) : ?>
	<div class="beeclean-panel">
		<div class="beeclean-empty">
			<span class="dashicons dashicons-admin-plugins" aria-hidden="true"></span>
			<p><strong><?php esc_html_e( 'No sources recorded yet.', 'beeclean-hide-admin-notices' ); ?></strong></p>
			<p><?php esc_html_e( 'Sources appear here as soon as one of your plugins or themes prints an admin notice.', 'beeclean-hide-admin-notices' ); ?></p>
		</div>
	</div>
<?php else : ?>
	<table class="wp-list-table widefat fixed striped beeclean-table">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Source', 'beeclean-hide-admin-notices' ); ?></th>
				<th scope="col" class="beeclean-col-count"><?php esc_html_e( 'Notices', 'beeclean-hide-admin-notices' ); ?></th>
				<th scope="col" class="beeclean-col-count"><?php esc_html_e( 'Hidden', 'beeclean-hide-admin-notices' ); ?></th>
				<th scope="col" class="beeclean-col-rule"><?php esc_html_e( 'Rule', 'beeclean-hide-admin-notices' ); ?></th>
				<th scope="col" class="beeclean-col-actions"><?php esc_html_e( 'Actions', 'beeclean-hide-admin-notices' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ( $beeclean_sources as $beeclean_source ) : ?>
			<?php
			$beeclean_rule  = BeeClean_Sources::rule_for( $beeclean_source['key'] );
			$beeclean_until = isset( $beeclean_source['muted_until'] ) ? (int) $beeclean_source['muted_until'] : 0;
			?>
			<tr>
				<td>
					<strong><?php echo esc_html( $beeclean_source['name'] ); ?></strong>
					<div class="beeclean-muted"><?php echo esc_html( $beeclean_source['key'] ); ?></div>
				</td>
				<td><?php echo esc_html( number_format_i18n( (int) $beeclean_source['seen'] ) ); ?></td>
				<td><?php echo esc_html( number_format_i18n( (int) $beeclean_source['hidden'] ) ); ?></td>
				<td>
					<?php if ( 'allow' === $beeclean_rule ) : ?>
						<span class="beeclean-pill beeclean-pill-success"><?php esc_html_e( 'Always shown', 'beeclean-hide-admin-notices' ); ?></span>
					<?php elseif ( 'mute' === $beeclean_rule ) : ?>
						<span class="beeclean-pill beeclean-pill-warning"><?php esc_html_e( 'Muted', 'beeclean-hide-admin-notices' ); ?></span>
						<?php if ( $beeclean_until > 0 ) : ?>
							<div class="beeclean-muted">
								<?php
								echo esc_html(
									sprintf(
										/* translators: %s: human readable time difference. */
										__( 'Ends in %s', 'beeclean-hide-admin-notices' ),
										human_time_diff( time(), $beeclean_until )
									)
								);
								?>
							</div>
						<?php else : ?>
							<div class="beeclean-muted"><?php esc_html_e( 'No end date', 'beeclean-hide-admin-notices' ); ?></div>
						<?php endif; ?>
					<?php else : ?>
						<span class="beeclean-pill beeclean-pill-info"><?php esc_html_e( 'Normal rules', 'beeclean-hide-admin-notices' ); ?></span>
					<?php endif; ?>
				</td>
				<td class="beeclean-rule-actions">
					<?php if ( 'default' !== $beeclean_rule ) : ?>
						<a class="button button-small" href="
						<?php
						echo esc_url(
							BeeClean_Actions::url(
								'beeclean_source_rule',
								array(
									'source' => $beeclean_source['key'],
									'rule'   => 'default',
								),
								'beeclean-sources'
							)
						);
						?>
																">
							<?php esc_html_e( 'Reset', 'beeclean-hide-admin-notices' ); ?>
						</a>
					<?php endif; ?>

					<?php if ( 'allow' !== $beeclean_rule ) : ?>
						<a class="button button-small" href="
						<?php
						echo esc_url(
							BeeClean_Actions::url(
								'beeclean_source_rule',
								array(
									'source' => $beeclean_source['key'],
									'rule'   => 'allow',
								),
								'beeclean-sources'
							)
						);
						?>
																">
							<?php esc_html_e( 'Always show', 'beeclean-hide-admin-notices' ); ?>
						</a>
					<?php endif; ?>

					<a class="button button-small" href="
					<?php
					echo esc_url(
						BeeClean_Actions::url(
							'beeclean_source_rule',
							array(
								'source' => $beeclean_source['key'],
								'rule'   => 'mute',
								'days'   => 7,
							),
							'beeclean-sources'
						)
					);
					?>
															">
						<?php esc_html_e( 'Mute 7 days', 'beeclean-hide-admin-notices' ); ?>
					</a>

					<a class="button button-small" href="
					<?php
					echo esc_url(
						BeeClean_Actions::url(
							'beeclean_source_rule',
							array(
								'source' => $beeclean_source['key'],
								'rule'   => 'mute',
								'days'   => 30,
							),
							'beeclean-sources'
						)
					);
					?>
					">
						<?php esc_html_e( 'Mute 30 days', 'beeclean-hide-admin-notices' ); ?>
					</a>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>

	<p class="description beeclean-footnote">
		<?php esc_html_e( 'Muting hides every notice type from that source, including warnings. A mute ends on its own, so a plugin you silenced for a month starts speaking again afterwards. Security and update wording is protected even for a muted source.', 'beeclean-hide-admin-notices' ); ?>
	</p>
<?php endif; ?>

</div>
