<?php
/**
 * Plugin Name:       WP Site Health Report
 * Description:       Emails a weekly report with pending updates, PHP and WordPress versions, disk space, database size and Site Health issues.
 * Version:           1.1.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Kazim Ali
 * License:           GPL-2.0-or-later
 * Text Domain:       wp-site-health-report
 */

defined( 'ABSPATH' ) || exit;

define( 'WPSHR_VERSION', '1.1.0' );
define( 'WPSHR_HOOK', 'wpshr_send_report' );

require_once __DIR__ . '/includes/collect.php';
require_once __DIR__ . '/includes/email.php';

if ( is_admin() ) {
	require_once __DIR__ . '/includes/settings.php';
}

add_action( WPSHR_HOOK, 'wpshr_send' );

add_filter( 'cron_schedules', function ( $schedules ) {
	$schedules['wpshr_weekly'] = array(
		'interval' => WEEK_IN_SECONDS,
		'display'  => __( 'Once weekly', 'wp-site-health-report' ),
	);
	$schedules['wpshr_monthly'] = array(
		'interval' => 30 * DAY_IN_SECONDS,
		'display'  => __( 'Once monthly', 'wp-site-health-report' ),
	);
	return $schedules;
} );

/**
 * (Re)schedule for the next Monday 09:00 site time.
 */
function wpshr_schedule() {
	wp_clear_scheduled_hook( WPSHR_HOOK );
	$freq = get_option( 'wpshr_frequency', 'wpshr_weekly' );
	if ( 'off' === $freq ) {
		return;
	}
	$next = new DateTime( 'next monday 09:00', wp_timezone() );
	wp_schedule_event( $next->getTimestamp(), $freq, WPSHR_HOOK );
}

register_activation_hook( __FILE__, 'wpshr_schedule' );
register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( WPSHR_HOOK );
} );
add_action( 'update_option_wpshr_frequency', 'wpshr_schedule' );

function wpshr_send() {
	$to = array_filter( array_map( 'sanitize_email', preg_split( '/[\s,]+/', (string) get_option( 'wpshr_recipients', get_option( 'admin_email' ) ) ) ) );
	if ( ! $to ) {
		return false;
	}
	$data = wpshr_collect();
	return wp_mail(
		$to,
		wpshr_subject( $data ),
		wpshr_render_email( $data ),
		array( 'Content-Type: text/html; charset=UTF-8' )
	);
}
