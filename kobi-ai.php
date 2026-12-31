<?php
/**
 * Plugin Name:       Kobi AI
 * Plugin URI:        https://github.com/whoamimi/kobi-wordpress-plugin
 * Description:       Show readers how reliable the record behind a post is: AI use, sources and dates in a pill, or a Kobi certificate for a GitHub repository.
 * Version:           1.2.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            whoamimi
 * Author URI:        https://github.com/whoamimi
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kobi-ai
 *
 * @package Kobi_AI
 */

namespace Kobi_AI;

defined( 'ABSPATH' ) || exit;

const VERSION     = '1.2.0';
const PLUGIN_FILE = __FILE__;

require_once __DIR__ . '/includes/class-client.php';
require_once __DIR__ . '/includes/class-post-facts.php';
require_once __DIR__ . '/includes/class-renderer.php';
require_once __DIR__ . '/includes/class-settings.php';

add_action( 'init', array( Renderer::class, 'register' ) );
add_action( 'init', array( Post_Facts::class, 'register' ) );
// After wpautop (10) and shortcodes (11), so that neither changes the added markup.
add_filter( 'the_content', array( Renderer::class, 'add_to_post' ), 20 );
add_action( Client::REFRESH_HOOK, array( Client::class, 'refresh' ) );

if ( is_admin() ) {
	Settings::register_hooks();
}

register_deactivation_hook(
	__FILE__,
	static function () {
		wp_unschedule_hook( Client::REFRESH_HOOK );
	}
);
