<?php
/**
 * Plugin Name:       Simple Member Directory
 * Description:       A searchable member directory built on a custom post type, with a shortcode, a REST endpoint and an indexed lookup table for fast filtering.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Sadiq Usman Omotizi
 * Author URI:        https://omotech360.com
 * License:           GPL-2.0-or-later
 * Text Domain:       simple-member-directory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SMD_VERSION', '1.0.0' );
define( 'SMD_PATH', plugin_dir_path( __FILE__ ) );
define( 'SMD_URL', plugin_dir_url( __FILE__ ) );

require_once SMD_PATH . 'includes/class-smd-index.php';
require_once SMD_PATH . 'includes/class-smd-post-type.php';
require_once SMD_PATH . 'includes/class-smd-shortcode.php';
require_once SMD_PATH . 'includes/class-smd-rest.php';

register_activation_hook( __FILE__, array( 'SMD_Index', 'install' ) );
register_activation_hook( __FILE__, 'smd_flush_rewrites_on_activation' );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

/**
 * Register the post type before flushing so member URLs work right away.
 */
function smd_flush_rewrites_on_activation() {
	SMD_Post_Type::register();
	flush_rewrite_rules();
}

add_action(
	'plugins_loaded',
	function () {
		SMD_Index::maybe_upgrade();
		( new SMD_Post_Type() )->hooks();
		( new SMD_Shortcode() )->hooks();
		( new SMD_Rest() )->hooks();
	}
);
