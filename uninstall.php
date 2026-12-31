<?php
/**
 * Removes everything the plugin stored.
 *
 * @package Kobi_AI
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Cleans up the current site.
 */
function kobi_ai_uninstall_site() {
	global $wpdb;

	delete_option( 'kobi_ai_settings' );
	delete_option( 'kobi_ai_cache_epoch' );
	delete_post_meta_by_key( '_kobi_ai_use' );
	wp_unschedule_hook( 'kobi_ai_refresh' );

	// Transient names are hashes, so they can only be found by prefix. In a persistent object cache they expire.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_kobi_ai_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_kobi_ai_' ) . '%'
		)
	);
}

if ( is_multisite() ) {
	$kobi_ai_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $kobi_ai_sites as $kobi_ai_site ) {
		switch_to_blog( $kobi_ai_site );
		kobi_ai_uninstall_site();
		restore_current_blog();
	}
} else {
	kobi_ai_uninstall_site();
}
