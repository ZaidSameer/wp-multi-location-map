<?php
/**
 * The main plugin class.
 *
 * @since      1.0.0
 * @package    WP_Multi_Location_Map
 */

class WP_Multi_Location_Map {

    /**
     * The loader that's responsible for maintaining and registering all hooks that power
     * the plugin.
     *
     * @since    1.0.0
     * @access   protected
     * @var      WP_Multi_Location_Map_Loader    $loader    Maintains and registers all hooks for the plugin.
     */
    protected $loader;

    /**
     * The unique identifier of this plugin.
     *
     * @since    1.0.0
     * @access   protected
     * @var      string    $plugin_name    The string used to uniquely identify this plugin.
     */
    protected $plugin_name;

    /**
     * The current version of the plugin.
     *
     * @since    1.0.0
     * @access   protected
     * @var      string    $version    The current version of the plugin.
     */
    protected $version;

    /**
     * Define the core functionality of the plugin.
     *
     * @since    1.0.0
     */
    public function __construct() {
        $this->version = WPLM_VERSION;
        $this->plugin_name = 'wp-multi-location-map';
        
        $this->load_dependencies();
        $this->define_admin_hooks();
        $this->define_public_hooks();
        $this->define_shortcode();
    }

    /**
     * Load the required dependencies for this plugin.
     *
     * @since    1.0.0
     * @access   private
     */
    private function load_dependencies() {
        /**
         * The class responsible for orchestrating the actions and filters of the
         * core plugin.
         */
        require_once WPLM_PLUGIN_DIR . 'includes/class-wp-multi-location-map-loader.php';
        
        /**
         * The class responsible for defining all actions that occur in the admin area.
         */
        require_once WPLM_PLUGIN_DIR . 'includes/class-wp-multi-location-map-admin.php';
        
        /**
         * The class responsible for defining all actions that occur in the public-facing
         * side of the site.
         */
        require_once WPLM_PLUGIN_DIR . 'includes/class-wp-multi-location-map-public.php';
        
        /**
         * The class responsible for handling the shortcode.
         */
        require_once WPLM_PLUGIN_DIR . 'includes/class-wp-multi-location-map-shortcode.php';

        $this->loader = new WP_Multi_Location_Map_Loader();
    }

    /**
     * Register all of the hooks related to the admin area functionality
     * of the plugin.
     *
     * @since    1.0.0
     * @access   private
     */
    private function define_admin_hooks() {
        $plugin_admin = new WP_Multi_Location_Map_Admin($this->get_plugin_name(), $this->get_version());
        
        $this->loader->add_action('init', $plugin_admin, 'register_post_type');
        $this->loader->add_action('init', $plugin_admin, 'maybe_migrate_legacy_settings', 20);
        $this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_styles');
        $this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts');
        $this->loader->add_action('add_meta_boxes', $plugin_admin, 'add_meta_boxes');
        $this->loader->add_action('save_post', $plugin_admin, 'save_map');
        $this->loader->add_filter('use_block_editor_for_post_type', $plugin_admin, 'disable_block_editor', 10, 2);
        $this->loader->add_filter('manage_' . WP_Multi_Location_Map_Admin::POST_TYPE . '_posts_columns', $plugin_admin, 'add_admin_columns');
        $this->loader->add_action('manage_' . WP_Multi_Location_Map_Admin::POST_TYPE . '_posts_custom_column', $plugin_admin, 'render_admin_column', 10, 2);
        $this->loader->add_action('admin_menu', $plugin_admin, 'add_settings_page');
        $this->loader->add_action('admin_init', $plugin_admin, 'register_settings');
    }

    /**
     * Register all of the hooks related to the public-facing functionality
     * of the plugin.
     *
     * @since    1.0.0
     * @access   private
     */
    private function define_public_hooks() {
        $plugin_public = new WP_Multi_Location_Map_Public($this->get_plugin_name(), $this->get_version());
        
        $this->loader->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_styles');
        $this->loader->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_scripts');
    }

    /**
     * Register the shortcode for the plugin.
     *
     * @since    1.0.0
     * @access   private
     */
    private function define_shortcode() {
        $plugin_shortcode = new WP_Multi_Location_Map_Shortcode($this->get_plugin_name(), $this->get_version());
        
        $this->loader->add_shortcode('wp_multi_location_map', $plugin_shortcode, 'shortcode_callback');
    }

    /**
     * Run the loader to execute all of the hooks with WordPress.
     *
     * @since    1.0.0
     */
    public function run() {
        $this->loader->run();
    }

    /**
     * The name of the plugin used to uniquely identify it within the context of
     * WordPress and to define internationalization functionality.
     *
     * @since     1.0.0
     * @return    string    The name of the plugin.
     */
    public function get_plugin_name() {
        return $this->plugin_name;
    }

    /**
     * The reference to the class that orchestrates the hooks with the plugin.
     *
     * @since     1.0.0
     * @return    WP_Multi_Location_Map_Loader    Orchestrates the hooks of the plugin.
     */
    public function get_loader() {
        return $this->loader;
    }

    /**
     * Retrieve the version number of the plugin.
     *
     * @since     1.0.0
     * @return    string    The version number of the plugin.
     */
    public function get_version() {
        return $this->version;
    }
}
