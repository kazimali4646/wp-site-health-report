<?php
/**
 * Settings → Health Report.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_options_page( 'Health Report', 'Health Report', 'manage_options', 'wp-site-health-report', 'wpshr_render_settings' );
} );

add_action( 'admin_init', function () {
	register_setting( 'wpshr', 'wpshr_recipients', array(
		'sanitize_callback' => function ( $v ) {
			$emails = array_filter( array_map( 'sanitize_email', preg_split( '/[\s,]+/', (string) $v ) ), 'is_email' );
			return implode( ', ', $emails );
		},
	) );
	register_setting( 'wpshr', 'wpshr_frequency', array(
		'sanitize_callback' => function ( $v ) {
			return in_array( $v, array( 'wpshr_weekly', 'wpshr_monthly', 'off' ), true ) ? $v : 'wpshr_weekly';
		},
	) );
} );

add_action( 'admin_post_wpshr_test', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'wpshr_test' );
	$ok = wpshr_send();
	wp_safe_redirect( add_query_arg( array( 'page' => 'wp-site-health-report', 'sent' => $ok ? 1 : 0 ), admin_url( 'options-general.php' ) ) );
	exit;
} );

function wpshr_render_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$next = wp_next_scheduled( WPSHR_HOOK );
	?>
	<div class="wrap">
		<h1>Health Report</h1>
		<?php if ( isset( $_GET['sent'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice <?php echo $_GET['sent'] ? 'notice-success' : 'notice-error'; // phpcs:ignore ?>"><p>
				<?php echo $_GET['sent'] ? 'Test report sent.' : 'Could not send. Check your recipients and that your site can send email.'; // phpcs:ignore ?>
			</p></div>
		<?php endif; ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'wpshr' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="wpshr-to">Send to</label></th>
					<td>
						<input id="wpshr-to" type="text" class="regular-text" name="wpshr_recipients" value="<?php echo esc_attr( get_option( 'wpshr_recipients', get_option( 'admin_email' ) ) ); ?>">
						<p class="description">Comma-separated email addresses.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wpshr-freq">How often</label></th>
					<td>
						<select id="wpshr-freq" name="wpshr_frequency">
							<?php foreach ( array( 'wpshr_weekly' => 'Weekly (Monday 09:00)', 'wpshr_monthly' => 'Monthly', 'off' => 'Off' ) as $val => $label ) : ?>
								<option value="<?php echo esc_attr( $val ); ?>" <?php selected( get_option( 'wpshr_frequency', 'wpshr_weekly' ), $val ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<?php if ( $next ) : ?>
							<p class="description">Next report: <?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $next ) ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="wpshr_test">
			<?php wp_nonce_field( 'wpshr_test' ); ?>
			<?php submit_button( 'Send a test report now', 'secondary' ); ?>
		</form>
	</div>
	<?php
}
