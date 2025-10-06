<?php
/**
 * Plugin Name: WP Multi Location Map
 * Plugin URI: https://github.com/zaidsameer/wp-multi-location-map
 * Description: A WordPress plugin to display a map with multiple locations using a shortcode.
 * Version: 1.0.0
 * Author: Zaid Sameer
 * Author URI: https://zaidsameer.com
 * Text Domain: wp-multi-location-map
 * Domain Path: /languages
 * License: GPL v2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 *
 * @package WP_Multi_Location_Map
 */

/**
 * Main plugin bootstrap file.
 *
 * @package WP_Multi_Location_Map
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Define plugin constants.
define( 'WPLM_VERSION', '1.0.0' );
define( 'WPLM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPLM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Include the main plugin class.
require_once WPLM_PLUGIN_DIR . 'includes/class-wp-multi-location-map.php';

/**
 * Begin execution of the plugin.
 *
 * @return void
 */
function run_wp_multi_location_map() {
	$plugin = new WP_Multi_Location_Map();
	$plugin->run();
}
run_wp_multi_location_map();
