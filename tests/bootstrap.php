<?php
/**
 * Loads WordPress with the plugin active.
 *
 * @package Kobi_AI
 */

if ( ! getenv( 'WP_DIR' ) ) {
	fwrite( STDERR, "Set WP_DIR to a copy of WordPress. See README.md.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	exit( 1 );
}

require_once dirname( __DIR__ ) . '/vendor/autoload.php';
putenv( 'WP_PHPUNIT__TESTS_CONFIG=' . __DIR__ . '/wp-config.php' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions

$kobi_ai_wp_phpunit = getenv( 'WP_PHPUNIT__DIR' );
require_once $kobi_ai_wp_phpunit . '/includes/functions.php';
tests_add_filter(
	'muplugins_loaded',
	static function () {
		require dirname( __DIR__ ) . '/kobi-ai.php';
	}
);
require $kobi_ai_wp_phpunit . '/includes/bootstrap.php';
