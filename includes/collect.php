<?php
/**
 * Gather the numbers for the report.
 */

defined( 'ABSPATH' ) || exit;

function wpshr_collect() {
	return array(
		'site'      => get_bloginfo( 'name' ),
		'url'       => home_url( '/' ),
		'generated' => current_time( 'mysql' ),
		'wp'        => wpshr_core(),
		'php'       => wpshr_php(),
		'plugins'   => wpshr_plugin_updates(),
		'themes'    => wpshr_theme_updates(),
		'disk'      => wpshr_disk(),
		'db_size'   => wpshr_db_size(),
		'health'    => wpshr_site_health(),
		'content'   => wpshr_content(),
	);
}

function wpshr_core() {
	require_once ABSPATH . 'wp-admin/includes/update.php';
	wp_version_check();
	$latest = null;
	foreach ( (array) get_core_updates() as $u ) {
		if ( isset( $u->response ) && 'upgrade' === $u->response ) {
			$latest = $u->current;
			break;
		}
	}
	return array(
		'current' => get_bloginfo( 'version' ),
		'latest'  => $latest,
	);
}

function wpshr_php() {
	// Versions that no longer get security fixes, per php.net.
	$eol = version_compare( PHP_VERSION, apply_filters( 'wpshr_min_supported_php', '8.1' ), '<' );
	return array(
		'version' => PHP_VERSION,
		'eol'     => $eol,
		'memory'  => ini_get( 'memory_limit' ),
	);
}

function wpshr_plugin_updates() {
	wp_update_plugins();
	$updates = get_site_transient( 'update_plugins' );
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$all  = get_plugins();
	$list = array();
	foreach ( (array) ( $updates->response ?? array() ) as $file => $info ) {
		if ( isset( $all[ $file ] ) ) {
			$list[] = array(
				'name' => $all[ $file ]['Name'],
				'from' => $all[ $file ]['Version'],
				'to'   => $info->new_version,
			);
		}
	}
	return array(
		'total'    => count( $all ),
		'inactive' => count( $all ) - count( (array) get_option( 'active_plugins', array() ) ),
		'updates'  => $list,
	);
}

function wpshr_theme_updates() {
	wp_update_themes();
	$updates = get_site_transient( 'update_themes' );
	$list    = array();
	foreach ( (array) ( $updates->response ?? array() ) as $slug => $info ) {
		$theme  = wp_get_theme( $slug );
		$list[] = array(
			'name' => $theme->get( 'Name' ),
			'from' => $theme->get( 'Version' ),
			'to'   => $info['new_version'],
		);
	}
	return $list;
}

function wpshr_disk() {
	$free  = function_exists( 'disk_free_space' ) ? @disk_free_space( ABSPATH ) : false;  // phpcs:ignore WordPress.PHP.NoSilencedErrors
	$total = function_exists( 'disk_total_space' ) ? @disk_total_space( ABSPATH ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
	if ( ! $free || ! $total ) {
		return null; // often disabled on shared hosting
	}
	return array(
		'free'    => $free,
		'total'   => $total,
		'percent' => round( ( 1 - $free / $total ) * 100 ),
	);
}

function wpshr_db_size() {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare(
		'SELECT SUM(data_length + index_length) FROM information_schema.TABLES WHERE table_schema = %s',
		DB_NAME
	) );
}

/**
 * Site Health results are cached by core when someone opens Tools → Site Health.
 */
function wpshr_site_health() {
	$cached = get_transient( 'health-check-site-status-result' );
	if ( ! $cached ) {
		return null;
	}
	$counts = json_decode( $cached, true );
	return array(
		'good'        => (int) ( $counts['good'] ?? 0 ),
		'recommended' => (int) ( $counts['recommended'] ?? 0 ),
		'critical'    => (int) ( $counts['critical'] ?? 0 ),
	);
}

function wpshr_content() {
	$week = gmdate( 'Y-m-d H:i:s', time() - WEEK_IN_SECONDS );
	$new  = new WP_Query( array(
		'post_type'      => 'any',
		'post_status'    => 'publish',
		'date_query'     => array( array( 'after' => $week, 'column' => 'post_date_gmt' ) ),
		'fields'         => 'ids',
		'posts_per_page' => 1,
		'no_found_rows'  => false,
	) );
	$comments = get_comments( array(
		'status'     => 'hold',
		'count'      => true,
	) );
	return array(
		'published_this_week' => (int) $new->found_posts,
		'pending_comments'    => (int) $comments,
	);
}
