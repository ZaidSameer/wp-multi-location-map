<?php
/**
 * The public-facing functionality of the plugin.
 *
 * @since      1.0.0
 * @package    WP_Multi_Location_Map
 */

class WP_Multi_Location_Map_Public {

    /**
     * The ID of this plugin.
     *
     * @since    1.0.0
     * @access   private
     * @var      string    $plugin_name    The ID of this plugin.
     */
    private $plugin_name;

    /**
     * The version of this plugin.
     *
     * @since    1.0.0
     * @access   private
     * @var      string    $version    The current version of this plugin.
     */
    private $version;

    /**
     * Initialize the class and set its properties.
     *
     * @since    1.0.0
     * @param      string    $plugin_name       The name of the plugin.
     * @param      string    $version    The version of this plugin.
     */
    public function __construct($plugin_name, $version) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
    }

    /**
     * Register the stylesheets for the public-facing side of the site.
     *
     * @since    1.0.0
     */
    public function enqueue_styles() {
        wp_enqueue_style(
            'leaflet',
            'https://unpkg.com/leaflet@1.7.1/dist/leaflet.css',
            array(),
            '1.7.1'
        );

        wp_enqueue_style(
            $this->plugin_name,
            WPLM_PLUGIN_URL . 'assets/css/wp-multi-location-map-public.css',
            array('leaflet'),
            $this->version,
            'all'
        );
    }

    /**
     * Register the JavaScript for the public-facing side of the site.
     *
     * @since    1.0.0
     */
    public function enqueue_scripts() {
        wp_register_script(
            'leaflet',
            'https://unpkg.com/leaflet@1.7.1/dist/leaflet.js',
            array(),
            '1.7.1',
            true
        );

        wp_enqueue_script('leaflet');

        wp_enqueue_script(
            $this->plugin_name,
            WPLM_PLUGIN_URL . 'assets/js/wp-multi-location-map-public.js',
            array('jquery', 'leaflet'),
            $this->version,
            true
        );

        wp_localize_script(
            $this->plugin_name,
            'wpMultiLocationMapDefaults',
            array(
                'defaultCenter' => array(
                    'lat' => (float) WP_Multi_Location_Map_Admin::DEFAULT_CENTER_LAT,
                    'lng' => (float) WP_Multi_Location_Map_Admin::DEFAULT_CENTER_LNG,
                ),
                'defaultZoom' => (float) WP_Multi_Location_Map_Admin::DEFAULT_ZOOM,
            )
        );
    }
}
