<?php
/**
 * WordPress configuration for the tests.
 *
 * @package Kobi_AI
 */

define( 'ABSPATH', rtrim( getenv( 'WP_DIR' ), '/' ) . '/' );
define( 'DB_HOST', getenv( 'WP_DB_HOST' ) ? getenv( 'WP_DB_HOST' ) : 'localhost' );
define( 'DB_NAME', getenv( 'WP_DB_NAME' ) ? getenv( 'WP_DB_NAME' ) : 'wordpress_test' );
define( 'DB_USER', (string) getenv( 'WP_DB_USER' ) );
define( 'DB_PASSWORD', (string) getenv( 'WP_DB_PASSWORD' ) );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
define( 'WP_DEBUG', true );
define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'Kobi AI tests' );
define( 'WP_PHP_BINARY', 'php' );

$table_prefix = 'wptests_'; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals, WordPress.WP.GlobalVariablesOverride
