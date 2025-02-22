<?php
/**
 * Turn the collected data into a simple HTML email.
 */

defined( 'ABSPATH' ) || exit;

function wpshr_issue_count( array $d ) {
	return count( $d['plugins']['updates'] ) + count( $d['themes'] )
		+ ( $d['wp']['latest'] ? 1 : 0 )
		+ ( $d['php']['eol'] ? 1 : 0 )
		+ ( $d['health']['critical'] ?? 0 )
		+ ( $d['disk'] && $d['disk']['percent'] >= 90 ? 1 : 0 );
}

function wpshr_subject( array $d ) {
	$n = wpshr_issue_count( $d );
	return $n
		/* translators: 1: site name, 2: number of items */
		? sprintf( _n( '[%1$s] Site report: %2$d item needs attention', '[%1$s] Site report: %2$d items need attention', $n, 'wp-site-health-report' ), $d['site'], $n )
		/* translators: %s: site name */
		: sprintf( __( '[%s] Site report: all good', 'wp-site-health-report' ), $d['site'] );
}

function wpshr_row( $label, $value, $warn = false ) {
	$color = $warn ? '#b32d2e' : '#1d2327';
	return '<tr><td style="padding:6px 12px 6px 0;color:#50575e">' . esc_html( $label ) . '</td>'
		. '<td style="padding:6px 0;font-weight:600;color:' . $color . '">' . wp_kses_post( $value ) . '</td></tr>';
}

function wpshr_render_email( array $d ) {
	$rows  = wpshr_row( 'WordPress', esc_html( $d['wp']['current'] ) . ( $d['wp']['latest'] ? ' → ' . esc_html( $d['wp']['latest'] ) . ' available' : ' (latest)' ), (bool) $d['wp']['latest'] );
	$rows .= wpshr_row( 'PHP', esc_html( $d['php']['version'] ) . ( $d['php']['eol'] ? ' (no longer supported)' : '' ) . ' · memory ' . esc_html( $d['php']['memory'] ), $d['php']['eol'] );
	$rows .= wpshr_row( 'Plugins', sprintf( '%d installed, %d inactive, %d updates', $d['plugins']['total'], $d['plugins']['inactive'], count( $d['plugins']['updates'] ) ), (bool) $d['plugins']['updates'] );
	$rows .= wpshr_row( 'Theme updates', (string) count( $d['themes'] ), (bool) $d['themes'] );
	if ( $d['disk'] ) {
		$rows .= wpshr_row( 'Disk', sprintf( '%d%% used (%s free)', $d['disk']['percent'], size_format( $d['disk']['free'] ) ), $d['disk']['percent'] >= 90 );
	}
	$rows .= wpshr_row( 'Database', size_format( $d['db_size'] ) );
	if ( $d['health'] ) {
		$rows .= wpshr_row( 'Site Health', sprintf( '%d critical, %d recommended', $d['health']['critical'], $d['health']['recommended'] ), $d['health']['critical'] > 0 );
	}
	$rows .= wpshr_row( 'Published this week', (string) $d['content']['published_this_week'] );
	$rows .= wpshr_row( 'Comments awaiting moderation', (string) $d['content']['pending_comments'], $d['content']['pending_comments'] > 0 );

	$updates = '';
	foreach ( array_merge( $d['plugins']['updates'], $d['themes'] ) as $u ) {
		$updates .= '<li>' . esc_html( $u['name'] ) . ': ' . esc_html( $u['from'] ) . ' → ' . esc_html( $u['to'] ) . '</li>';
	}

	ob_start();
	?>
	<div style="font-family:-apple-system,Segoe UI,Roboto,sans-serif;max-width:560px;margin:0 auto;color:#1d2327">
		<h2 style="margin:0 0 4px"><?php echo esc_html( $d['site'] ); ?></h2>
		<p style="margin:0 0 16px;color:#50575e"><a href="<?php echo esc_url( $d['url'] ); ?>"><?php echo esc_html( $d['url'] ); ?></a> · <?php echo esc_html( mysql2date( get_option( 'date_format' ), $d['generated'] ) ); ?></p>
		<table style="border-collapse:collapse;width:100%"><?php echo $rows; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in wpshr_row ?></table>
		<?php if ( $updates ) : ?>
			<h3 style="margin:20px 0 8px">Pending updates</h3>
			<ul style="margin:0;padding-left:18px"><?php echo $updates; // phpcs:ignore WordPress.Security.EscapeOutput ?></ul>
		<?php endif; ?>
		<p style="margin-top:24px"><a href="<?php echo esc_url( admin_url( 'update-core.php' ) ); ?>" style="background:#2271b1;color:#fff;padding:8px 14px;border-radius:4px;text-decoration:none">Open Updates</a></p>
		<p style="font-size:12px;color:#8c8f94">Sent by WP Site Health Report. Change or turn off under Settings → Health Report.</p>
	</div>
	<?php
	return ob_get_clean();
}
