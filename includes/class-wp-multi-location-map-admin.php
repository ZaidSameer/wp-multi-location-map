<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @since      1.0.0
 * @package    WP_Multi_Location_Map
 */

class WP_Multi_Location_Map_Admin {

    const POST_TYPE = 'wplm_map';
    const META_CENTER = '_wplm_center';
    const META_ZOOM = '_wplm_zoom';
    const META_LOCATIONS = '_wplm_locations';
    const META_SHOW_POPUPS = '_wplm_show_popups';
    const META_WIDTH = '_wplm_width';
    const META_HEIGHT = '_wplm_height';
    const META_CSS_CLASS = '_wplm_css_class';
    const META_POPUP_RTL = '_wplm_popup_rtl';
    const META_LANGUAGE = '_wplm_language';
    const META_TILE_PROVIDER = '_wplm_tile_provider';
    const META_TILE_CUSTOM_URL = '_wplm_tile_custom_url';
    const META_TILE_CUSTOM_ATTRIBUTION = '_wplm_tile_custom_attribution';
    const OPTION_DEFAULT_CENTER = 'wplm_default_center';
    const OPTION_DEFAULT_ZOOM = 'wplm_default_zoom';
    const OPTION_DEFAULT_WIDTH = 'wplm_default_width';
    const OPTION_DEFAULT_HEIGHT = 'wplm_default_height';
    const OPTION_DEFAULT_LANGUAGE = 'wplm_default_language';
    const OPTION_TILE_PROVIDER = 'wplm_tile_provider';
    const OPTION_TILE_CUSTOM_URL = 'wplm_tile_custom_url';
    const OPTION_TILE_CUSTOM_ATTRIBUTION = 'wplm_tile_custom_attribution';
    const OPTION_MIGRATED = 'wplm_legacy_migrated';
    const DEFAULT_CENTER_LAT = 33.2769042;
    const DEFAULT_CENTER_LNG = 40.4144618;
    const DEFAULT_ZOOM = 7.0;
    const DEFAULT_WIDTH = '100%';
    const DEFAULT_HEIGHT = '400px';
    const DEFAULT_LANGUAGE = 'en';
    const SUPPORTED_LANGUAGES = array('en', 'ar');

    /**
     * The ID of this plugin.
     *
     * @since    1.0.0
     * @access   private
     * @var      string
     */
    private $plugin_name;

    /**
     * The version of this plugin.
     *
     * @since    1.0.0
     * @access   private
     * @var      string
     */
    private $version;

    /**
     * Initialize the class and set its properties.
     *
     * @since    1.0.0
     * @param      string    $plugin_name       The name of the plugin.
     * @param      string    $version           The version of this plugin.
     */
    public function __construct($plugin_name, $version) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
    }

    /**
     * Register the custom post type used to store maps.
     *
     * @since    1.1.0
     */
    public function register_post_type() {
        $labels = array(
            'name'               => __('Maps', 'wp-multi-location-map'),
            'singular_name'      => __('Map', 'wp-multi-location-map'),
            'add_new'            => __('Add New Map', 'wp-multi-location-map'),
            'add_new_item'       => __('Add New Map', 'wp-multi-location-map'),
            'edit_item'          => __('Edit Map', 'wp-multi-location-map'),
            'new_item'           => __('New Map', 'wp-multi-location-map'),
            'view_item'          => __('View Map', 'wp-multi-location-map'),
            'search_items'       => __('Search Maps', 'wp-multi-location-map'),
            'not_found'          => __('No maps found.', 'wp-multi-location-map'),
            'not_found_in_trash' => __('No maps found in Trash.', 'wp-multi-location-map'),
            'all_items'          => __('Maps', 'wp-multi-location-map'),
            'menu_name'          => __('Maps', 'wp-multi-location-map'),
        );

        $args = array(
            'labels'             => $labels,
            'public'             => false,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'show_in_rest'       => false,
            'supports'           => array('title'),
            'menu_icon'          => 'dashicons-location-alt',
            'hierarchical'       => false,
            'has_archive'        => false,
            'rewrite'            => false,
            'capability_type'    => 'post',
            'show_in_rest' => true, // Enables Gutenberg editor

        );

        register_post_type(self::POST_TYPE, $args);
    }

    /**
     * Register global settings for default map values.
     */
    public function register_settings() {
        $option_group = $this->plugin_name . '_settings';

        register_setting(
            $option_group,
            self::OPTION_DEFAULT_CENTER,
            array(
                'type'              => 'string',
                'sanitize_callback' => array($this, 'sanitize_latlng'),
                'default'           => self::DEFAULT_CENTER_LAT . ',' . self::DEFAULT_CENTER_LNG,
            )
        );

        register_setting(
            $option_group,
            self::OPTION_DEFAULT_ZOOM,
            array(
                'type'              => 'number',
                'sanitize_callback' => array($this, 'sanitize_zoom'),
                'default'           => self::DEFAULT_ZOOM,
            )
        );

        register_setting(
            $option_group,
            self::OPTION_DEFAULT_WIDTH,
            array(
                'type'              => 'string',
                'sanitize_callback' => array($this, 'sanitize_dimension'),
                'default'           => self::DEFAULT_WIDTH,
            )
        );

        register_setting(
            $option_group,
            self::OPTION_DEFAULT_HEIGHT,
            array(
                'type'              => 'string',
                'sanitize_callback' => array($this, 'sanitize_dimension'),
                'default'           => self::DEFAULT_HEIGHT,
            )
        );

        register_setting(
            $option_group,
            self::OPTION_DEFAULT_LANGUAGE,
            array(
                'type'              => 'string',
                'sanitize_callback' => array($this, 'sanitize_language'),
                'default'           => self::DEFAULT_LANGUAGE,
            )
        );

        register_setting(
            $option_group,
            self::OPTION_TILE_PROVIDER,
            array(
                'type'              => 'string',
                'sanitize_callback' => array($this, 'sanitize_tile_provider'),
                'default'           => 'osm',
            )
        );

        register_setting(
            $option_group,
            self::OPTION_TILE_CUSTOM_URL,
            array(
                'type'              => 'string',
                'sanitize_callback' => array($this, 'sanitize_tile_url'),
                'default'           => '',
            )
        );

        register_setting(
            $option_group,
            self::OPTION_TILE_CUSTOM_ATTRIBUTION,
            array(
                'type'              => 'string',
                'sanitize_callback' => array($this, 'sanitize_tile_attribution'),
                'default'           => '',
            )
        );
    }

    /**
     * Add settings submenu under the Maps menu.
     */
    public function add_settings_page() {
        add_submenu_page(
            'edit.php?post_type=' . self::POST_TYPE,
            __('Global Map Settings', 'wp-multi-location-map'),
            __('Settings', 'wp-multi-location-map'),
            'manage_options',
            $this->plugin_name . '_settings',
            array($this, 'render_settings_page')
        );
    }

    /**
     * Render the global settings page.
     */
    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        $option_group = $this->plugin_name . '_settings';
        $default_center = get_option(self::OPTION_DEFAULT_CENTER, self::DEFAULT_CENTER_LAT . ',' . self::DEFAULT_CENTER_LNG);
        $default_zoom = get_option(self::OPTION_DEFAULT_ZOOM, self::DEFAULT_ZOOM);
        $default_width = get_option(self::OPTION_DEFAULT_WIDTH, self::DEFAULT_WIDTH);
        $default_height = get_option(self::OPTION_DEFAULT_HEIGHT, self::DEFAULT_HEIGHT);
        $default_language = get_option(self::OPTION_DEFAULT_LANGUAGE, self::DEFAULT_LANGUAGE);
        $tile_provider = get_option(self::OPTION_TILE_PROVIDER, 'osm');
        $custom_tile_url = get_option(self::OPTION_TILE_CUSTOM_URL, '');
        $custom_tile_attr = get_option(self::OPTION_TILE_CUSTOM_ATTRIBUTION, '');
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Global Map Settings', 'wp-multi-location-map'); ?></h1>
            <form action="options.php" method="post">
                <?php
                settings_fields($option_group);
                ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="wplm-global-default-center"><?php esc_html_e('Default Center (lat,lng)', 'wp-multi-location-map'); ?></label></th>
                        <td>
                            <input type="text" id="wplm-global-default-center" name="<?php echo esc_attr(self::OPTION_DEFAULT_CENTER); ?>" value="<?php echo esc_attr($default_center); ?>" class="regular-text" />
                            <p class="description"><?php esc_html_e('Used as the initial center for new maps when no specific value is provided.', 'wp-multi-location-map'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="wplm-global-default-zoom"><?php esc_html_e('Default Zoom', 'wp-multi-location-map'); ?></label></th>
                        <td>
                            <input type="number" step="0.1" min="1" max="18" id="wplm-global-default-zoom" name="<?php echo esc_attr(self::OPTION_DEFAULT_ZOOM); ?>" value="<?php echo esc_attr($default_zoom); ?>" class="small-text" />
                            <p class="description"><?php esc_html_e('Used as the initial zoom level for new maps.', 'wp-multi-location-map'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="wplm-global-default-width"><?php esc_html_e('Default Width', 'wp-multi-location-map'); ?></label></th>
                        <td>
                            <input type="text" id="wplm-global-default-width" name="<?php echo esc_attr(self::OPTION_DEFAULT_WIDTH); ?>" value="<?php echo esc_attr($default_width); ?>" class="regular-text" />
                            <p class="description"><?php esc_html_e('Accepts CSS units such as %, px, etc.', 'wp-multi-location-map'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="wplm-global-default-height"><?php esc_html_e('Default Height', 'wp-multi-location-map'); ?></label></th>
                        <td>
                            <input type="text" id="wplm-global-default-height" name="<?php echo esc_attr(self::OPTION_DEFAULT_HEIGHT); ?>" value="<?php echo esc_attr($default_height); ?>" class="regular-text" />
                            <p class="description"><?php esc_html_e('Default height for new maps (e.g., 400px).', 'wp-multi-location-map'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Default Language', 'wp-multi-location-map'); ?></th>
                        <td>
                            <fieldset>
                                <?php foreach (self::SUPPORTED_LANGUAGES as $lang_code) : ?>
                                    <label style="display:block; margin-bottom:4px;">
                                        <input type="radio" name="<?php echo esc_attr(self::OPTION_DEFAULT_LANGUAGE); ?>" value="<?php echo esc_attr($lang_code); ?>" <?php checked($default_language, $lang_code); ?> />
                                        <?php echo esc_html($this->get_language_label($lang_code)); ?>
                                    </label>
                                <?php endforeach; ?>
                            </fieldset>
                            <p class="description"><?php esc_html_e('Controls which tile language new maps start with.', 'wp-multi-location-map'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Tile Provider', 'wp-multi-location-map'); ?></th>
                        <td>
                            <select name="<?php echo esc_attr(self::OPTION_TILE_PROVIDER); ?>" id="wplm-tile-provider">
                                <option value="osm" <?php selected($tile_provider, 'osm'); ?>><?php esc_html_e('OpenStreetMap Standard', 'wp-multi-location-map'); ?></option>
                                <option value="stamen-toner" <?php selected($tile_provider, 'stamen-toner'); ?>><?php esc_html_e('Stamen Toner', 'wp-multi-location-map'); ?></option>
                                <option value="stamen-watercolor" <?php selected($tile_provider, 'stamen-watercolor'); ?>><?php esc_html_e('Stamen Watercolor', 'wp-multi-location-map'); ?></option>
                                <option value="carto-light" <?php selected($tile_provider, 'carto-light'); ?>><?php esc_html_e('Carto Light', 'wp-multi-location-map'); ?></option>
                                <option value="carto-dark" <?php selected($tile_provider, 'carto-dark'); ?>><?php esc_html_e('Carto Dark', 'wp-multi-location-map'); ?></option>
                                <option value="custom" <?php selected($tile_provider, 'custom'); ?>><?php esc_html_e('Custom', 'wp-multi-location-map'); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e('Choose a tile provider. Google/Mapbox tiles require API keys and aren’t included.', 'wp-multi-location-map'); ?></p>
                        </td>
                    </tr>
                    <tr class="wplm-custom-tile-row" <?php if ('custom' !== $tile_provider) echo 'style="display:none;"'; ?>>
                        <th scope="row"><label for="wplm-custom-tile-url"><?php esc_html_e('Custom Tile URL', 'wp-multi-location-map'); ?></label></th>
                        <td>
                            <input type="text" id="wplm-custom-tile-url" name="<?php echo esc_attr(self::OPTION_TILE_CUSTOM_URL); ?>" value="<?php echo esc_attr($custom_tile_url); ?>" class="regular-text" />
                            <p class="description"><?php esc_html_e('Use {s}, {z}, {x}, {y} placeholders. Example: https://example.com/tiles/{z}/{x}/{y}.png', 'wp-multi-location-map'); ?></p>
                        </td>
                    </tr>
                    <tr class="wplm-custom-tile-row" <?php if ('custom' !== $tile_provider) echo 'style="display:none;"'; ?>>
                        <th scope="row"><label for="wplm-custom-tile-attr"><?php esc_html_e('Custom Attribution', 'wp-multi-location-map'); ?></label></th>
                        <td>
                            <input type="text" id="wplm-custom-tile-attr" name="<?php echo esc_attr(self::OPTION_TILE_CUSTOM_ATTRIBUTION); ?>" value="<?php echo esc_attr($custom_tile_attr); ?>" class="regular-text" />
                            <p class="description"><?php esc_html_e('HTML allowed. Always credit your tile source.', 'wp-multi-location-map'); ?></p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    var providerSelect = document.getElementById('wplm-tile-provider');
                    var customRows = document.querySelectorAll('.wplm-custom-tile-row');

                    if (!providerSelect) {
                        return;
                    }

                    function toggleCustomRows() {
                        var isCustom = providerSelect.value === 'custom';

                        customRows.forEach(function(row) {
                            row.style.display = isCustom ? '' : 'none';
                        });
                    }

                    providerSelect.addEventListener('change', toggleCustomRows);
                    toggleCustomRows();
                });
            </script>
        </div>
        <?php
    }

    /**
     * Register meta boxes for the map post type.
     *
     * @since    1.1.0
     */
    public function add_meta_boxes($post_type, $post = null) {
        add_meta_box(
            'wplm-map-settings',
            __('Map Settings', 'wp-multi-location-map'),
            array($this, 'render_map_settings_meta_box'),
            self::POST_TYPE,
            'normal',
            'high'
        );

        add_meta_box(
            'wplm-map-shortcode',
            __('Map Shortcode', 'wp-multi-location-map'),
            array($this, 'render_shortcode_meta_box'),
            self::POST_TYPE,
            'side',
            'default'
        );
    }

    /**
     * Render the map settings meta box.
     *
     * @since    1.1.0
     * @param    WP_Post $post Current post object.
     */
    public function render_map_settings_meta_box($post) {
        wp_nonce_field('wplm_save_map', 'wplm_map_nonce');

        $center = get_post_meta($post->ID, self::META_CENTER, true);

        if (!is_string($center) || '' === trim($center)) {
            $center = $this->get_global_default_center_string();
        }

        $zoom = get_post_meta($post->ID, self::META_ZOOM, true);
        $zoom = is_numeric($zoom) ? (float) $zoom : $this->get_global_default_zoom_value();

        $show_popups = get_post_meta($post->ID, self::META_SHOW_POPUPS, true);
        $show_popups_checked = !empty($show_popups);

        $css_class = get_post_meta($post->ID, self::META_CSS_CLASS, true);
        $css_class = $this->sanitize_css_class_list($css_class);

        $popup_rtl = get_post_meta($post->ID, self::META_POPUP_RTL, true);
        $popup_rtl_checked = !empty($popup_rtl);

        $language_meta = get_post_meta($post->ID, self::META_LANGUAGE, true);
        $language = $this->sanitize_language($language_meta ? $language_meta : get_option(self::OPTION_DEFAULT_LANGUAGE, self::DEFAULT_LANGUAGE));

        $tile_provider_meta = get_post_meta($post->ID, self::META_TILE_PROVIDER, true);
        $tile_provider_selected = '';

        if ('' !== $tile_provider_meta && null !== $tile_provider_meta) {
            $tile_provider_selected = $this->sanitize_tile_provider($tile_provider_meta);
        }

        $global_tile_provider = $this->sanitize_tile_provider(get_option(self::OPTION_TILE_PROVIDER, 'osm'));
        $effective_tile_provider = $tile_provider_selected ? $tile_provider_selected : $global_tile_provider;

        $tile_custom_url_meta = get_post_meta($post->ID, self::META_TILE_CUSTOM_URL, true);
        $tile_custom_attr_meta = get_post_meta($post->ID, self::META_TILE_CUSTOM_ATTRIBUTION, true);

        $global_custom_url = $this->sanitize_tile_url(get_option(self::OPTION_TILE_CUSTOM_URL, ''));
        $global_custom_attr = $this->sanitize_tile_attribution(get_option(self::OPTION_TILE_CUSTOM_ATTRIBUTION, ''));

        $tile_custom_url = $tile_provider_selected === 'custom' ? $this->sanitize_tile_url($tile_custom_url_meta) : '';
        $tile_custom_attr = $tile_provider_selected === 'custom' ? $this->sanitize_tile_attribution($tile_custom_attr_meta) : '';

        $width = get_post_meta($post->ID, self::META_WIDTH, true);
        $width = $width ? $this->sanitize_dimension($width) : $this->sanitize_dimension($this->get_global_default_width());

        $height = get_post_meta($post->ID, self::META_HEIGHT, true);
        $height = $height ? $this->sanitize_dimension($height) : $this->sanitize_dimension($this->get_global_default_height());

        $locations = get_post_meta($post->ID, self::META_LOCATIONS, true);

        if (!is_array($locations)) {
            $locations = array();
        }

        $center_parts = $this->parse_center_string($center);
        $map_preview_classes = trim('wplm-map-preview ' . $css_class);
?>
        <div id="wplm-map-preview" class="<?php echo esc_attr($map_preview_classes); ?>" data-center-lat="<?php echo esc_attr($center_parts['lat']); ?>" data-center-lng="<?php echo esc_attr($center_parts['lng']); ?>" data-zoom="<?php echo esc_attr($zoom); ?>" data-css-class="<?php echo esc_attr($css_class); ?>" data-popup-rtl="<?php echo esc_attr($popup_rtl_checked ? '1' : '0'); ?>" data-language="<?php echo esc_attr($language); ?>" data-default-width="<?php echo esc_attr($width); ?>" data-default-height="<?php echo esc_attr($height); ?>" data-provider="<?php echo esc_attr($effective_tile_provider); ?>" data-provider-selected="<?php echo esc_attr($tile_provider_selected); ?>" data-custom-tile-url="<?php echo esc_attr($tile_custom_url); ?>" data-custom-tile-attr="<?php echo esc_attr($tile_custom_attr); ?>" data-global-custom-url="<?php echo esc_attr($global_custom_url); ?>" data-global-custom-attr="<?php echo esc_attr($global_custom_attr); ?>" style="width: <?php echo esc_attr($width); ?>; height: <?php echo esc_attr($height); ?>; margin-bottom: 15px;"></div>
        <p class="description"><?php esc_html_e('Click on the map to add a marker. Drag a marker to change its position.', 'wp-multi-location-map'); ?></p>
        <p>
            <label for="wplm-center"><strong><?php esc_html_e('Default Center (lat,lng)', 'wp-multi-location-map'); ?></strong></label><br />
            <input type="text" id="wplm-center" name="wplm_center" class="regular-text" value="<?php echo esc_attr($center); ?>" />
        </p>
        <p>
            <label for="wplm-zoom"><strong><?php esc_html_e('Default Zoom Level (1-18)', 'wp-multi-location-map'); ?></strong></label><br />
            <input type="number" step="0.1" min="1" max="18" id="wplm-zoom" name="wplm_zoom" class="small-text" value="<?php echo esc_attr($zoom); ?>" />
            <span class="description"><?php esc_html_e('Decimal values are allowed.', 'wp-multi-location-map'); ?></span>
        </p>
        <p>
            <label>
                <input type="checkbox" id="wplm-show-popups" name="wplm_show_popups" value="1" <?php checked($show_popups_checked); ?> />
                <?php esc_html_e('Show marker popups by default on the front end', 'wp-multi-location-map'); ?>
            </label>
        </p>
        <p>
            <label for="wplm-css-class"><strong><?php esc_html_e('Additional CSS classes', 'wp-multi-location-map'); ?></strong></label><br />
            <input type="text" id="wplm-css-class" name="wplm_css_class" class="regular-text" value="<?php echo esc_attr($css_class); ?>" />
            <span class="description"><?php esc_html_e('Space-separated classes added to the map container.', 'wp-multi-location-map'); ?></span>
        </p>
        <p>
            <label for="wplm-map-tile-provider"><strong><?php esc_html_e('Tile Provider', 'wp-multi-location-map'); ?></strong></label><br />
            <select id="wplm-map-tile-provider" name="wplm_tile_provider">
                <option value="" <?php selected('', $tile_provider_selected); ?>><?php esc_html_e('Use global default', 'wp-multi-location-map'); ?></option>
                <option value="osm" <?php selected('osm', $tile_provider_selected); ?>><?php esc_html_e('OpenStreetMap Standard', 'wp-multi-location-map'); ?></option>
                <option value="stamen-toner" <?php selected('stamen-toner', $tile_provider_selected); ?>><?php esc_html_e('Stamen Toner', 'wp-multi-location-map'); ?></option>
                <option value="stamen-watercolor" <?php selected('stamen-watercolor', $tile_provider_selected); ?>><?php esc_html_e('Stamen Watercolor', 'wp-multi-location-map'); ?></option>
                <option value="carto-light" <?php selected('carto-light', $tile_provider_selected); ?>><?php esc_html_e('Carto Light', 'wp-multi-location-map'); ?></option>
                <option value="carto-dark" <?php selected('carto-dark', $tile_provider_selected); ?>><?php esc_html_e('Carto Dark', 'wp-multi-location-map'); ?></option>
                <option value="custom" <?php selected('custom', $tile_provider_selected); ?>><?php esc_html_e('Custom', 'wp-multi-location-map'); ?></option>
            </select>
            <span class="description"><?php esc_html_e('Override the global tile provider for this map.', 'wp-multi-location-map'); ?></span>
        </p>
        <div class="wplm-map-custom-tiles" <?php if ('custom' !== $tile_provider_selected) echo 'style="display:none;"'; ?>>
            <p>
                <label for="wplm-map-custom-tile-url"><strong><?php esc_html_e('Custom Tile URL', 'wp-multi-location-map'); ?></strong></label><br />
                <input type="text" id="wplm-map-custom-tile-url" name="wplm_tile_custom_url" class="regular-text" value="<?php echo esc_attr($tile_custom_url); ?>" placeholder="<?php echo esc_attr($global_custom_url); ?>" />
                <span class="description"><?php esc_html_e('Use {s}, {z}, {x}, {y} placeholders. Required when using custom tiles.', 'wp-multi-location-map'); ?></span>
            </p>
            <p>
                <label for="wplm-map-custom-tile-attr"><strong><?php esc_html_e('Custom Attribution', 'wp-multi-location-map'); ?></strong></label><br />
                <input type="text" id="wplm-map-custom-tile-attr" name="wplm_tile_custom_attr" class="regular-text" value="<?php echo esc_attr($tile_custom_attr); ?>" placeholder="<?php echo esc_attr($global_custom_attr); ?>" />
                <span class="description"><?php esc_html_e('HTML allowed. Always credit your tile source.', 'wp-multi-location-map'); ?></span>
            </p>
        </div>
        <p>
            <label for="wplm-language"><strong><?php esc_html_e('Map Language', 'wp-multi-location-map'); ?></strong></label><br />
            <select id="wplm-language" name="wplm_language">
                <?php foreach (self::SUPPORTED_LANGUAGES as $lang_code) : ?>
                    <option value="<?php echo esc_attr($lang_code); ?>" <?php selected($language, $lang_code); ?>><?php echo esc_html($this->get_language_label($lang_code)); ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="wplm-width"><strong><?php esc_html_e('Map Width', 'wp-multi-location-map'); ?></strong></label><br />
            <input type="text" id="wplm-width" name="wplm_width" class="regular-text" value="<?php echo esc_attr($width); ?>" />
            <span class="description"><?php esc_html_e('Accepts CSS units such as %, px, etc.', 'wp-multi-location-map'); ?></span>
        </p>
        <p>
            <label for="wplm-height"><strong><?php esc_html_e('Map Height', 'wp-multi-location-map'); ?></strong></label><br />
            <input type="text" id="wplm-height" name="wplm_height" class="regular-text" value="<?php echo esc_attr($height); ?>" />
            <span class="description"><?php esc_html_e('Specify the map height, e.g., 400px.', 'wp-multi-location-map'); ?></span>
        </p>
        <p>
            <label>
                <input type="checkbox" id="wplm-popup-rtl" name="wplm_popup_rtl" value="1" <?php checked($popup_rtl_checked); ?> />
                <?php esc_html_e('Render popup text right-to-left', 'wp-multi-location-map'); ?>
            </label>
        </p>

        <hr />

        <h3><?php esc_html_e('Locations', 'wp-multi-location-map'); ?></h3>
        <p class="description"><?php esc_html_e('Add one or more markers to display on this map.', 'wp-multi-location-map'); ?></p>

        <div id="wplm-locations-container" data-next-index="<?php echo esc_attr(count($locations)); ?>">
            <?php
            if (!empty($locations)) {
                foreach ($locations as $index => $location) {
                    $this->render_location_fields($index, $location);
                }
            }
            ?>
        </div>

        <script type="text/template" id="wplm-location-template">
            <?php
            $this->render_location_fields('__INDEX__', array(
                'name' => '',
                'lat' => '',
                'lng' => '',
                'description' => '',
            ));
            ?>
        </script>

        <p>
            <button type="button" class="button" id="wplm-add-location"><?php esc_html_e('Add Location', 'wp-multi-location-map'); ?></button>
        </p>
    <?php
    }

    /**
     * Render the shortcode instructions meta box.
     */
    public function render_shortcode_meta_box($post) {
        $map_id = $post->ID;
        $shortcode = sprintf('[wp_multi_location_map id="%d"]', absint($map_id));
        ?>
        <p><?php esc_html_e('Copy this shortcode and paste it into a page, post, or widget to display this map.', 'wp-multi-location-map'); ?></p>
        <p>
            <code><?php echo esc_html($shortcode); ?></code>
        </p>
        <p class="description">
            <?php esc_html_e('Optional attributes: height="400px" or slug="map-slug".', 'wp-multi-location-map'); ?>
        </p>
        <?php
    }

    /**
     * Save map meta when the post is saved.
     *
     * @since    1.1.0
     * @param    int $post_id Post ID.
     */
    public function save_map($post_id) {
        if (!isset($_POST['wplm_map_nonce']) || !wp_verify_nonce($_POST['wplm_map_nonce'], 'wplm_save_map')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        if (self::POST_TYPE !== get_post_type($post_id)) {
            return;
        }

        $center_raw = isset($_POST['wplm_center']) ? wp_unslash($_POST['wplm_center']) : '';
        $center = $this->sanitize_latlng($center_raw);
        update_post_meta($post_id, self::META_CENTER, $center);

        $zoom_raw = isset($_POST['wplm_zoom']) ? wp_unslash($_POST['wplm_zoom']) : null;
        $zoom = $this->sanitize_zoom($zoom_raw);
        update_post_meta($post_id, self::META_ZOOM, $zoom);

        $locations_raw = isset($_POST[$this->plugin_name . '_locations']) ? wp_unslash($_POST[$this->plugin_name . '_locations']) : array();
        $locations = $this->sanitize_locations($locations_raw);

        if (!empty($locations)) {
            update_post_meta($post_id, self::META_LOCATIONS, $locations);
        } else {
            delete_post_meta($post_id, self::META_LOCATIONS);
        }

        $show_popups_value = isset($_POST['wplm_show_popups']) ? '1' : '';

        if ($show_popups_value) {
            update_post_meta($post_id, self::META_SHOW_POPUPS, '1');
        } else {
            delete_post_meta($post_id, self::META_SHOW_POPUPS);
        }

        $css_class_raw = isset($_POST['wplm_css_class']) ? wp_unslash($_POST['wplm_css_class']) : '';
        $css_class = $this->sanitize_css_class_list($css_class_raw);

        if ($css_class) {
            update_post_meta($post_id, self::META_CSS_CLASS, $css_class);
        } else {
            delete_post_meta($post_id, self::META_CSS_CLASS);
        }

        if (isset($_POST['wplm_popup_rtl'])) {
            update_post_meta($post_id, self::META_POPUP_RTL, '1');
        } else {
            delete_post_meta($post_id, self::META_POPUP_RTL);
        }

        $language_raw = isset($_POST['wplm_language']) ? wp_unslash($_POST['wplm_language']) : '';
        $language = $this->sanitize_language($language_raw);
        update_post_meta($post_id, self::META_LANGUAGE, $language);

        $tile_provider_raw = isset($_POST['wplm_tile_provider']) ? wp_unslash($_POST['wplm_tile_provider']) : '';

        if ('' === $tile_provider_raw) {
            delete_post_meta($post_id, self::META_TILE_PROVIDER);
            delete_post_meta($post_id, self::META_TILE_CUSTOM_URL);
            delete_post_meta($post_id, self::META_TILE_CUSTOM_ATTRIBUTION);
        } else {
            $tile_provider = $this->sanitize_tile_provider($tile_provider_raw);

            if ('custom' === $tile_provider) {
                $custom_url_raw = isset($_POST['wplm_tile_custom_url']) ? wp_unslash($_POST['wplm_tile_custom_url']) : '';
                $custom_attr_raw = isset($_POST['wplm_tile_custom_attr']) ? wp_unslash($_POST['wplm_tile_custom_attr']) : '';

                $custom_url = $this->sanitize_tile_url($custom_url_raw);
                $custom_attr = $this->sanitize_tile_attribution($custom_attr_raw);

                if ($custom_url) {
                    update_post_meta($post_id, self::META_TILE_PROVIDER, $tile_provider);
                    update_post_meta($post_id, self::META_TILE_CUSTOM_URL, $custom_url);

                    if ($custom_attr) {
                        update_post_meta($post_id, self::META_TILE_CUSTOM_ATTRIBUTION, $custom_attr);
                    } else {
                        delete_post_meta($post_id, self::META_TILE_CUSTOM_ATTRIBUTION);
                    }
                } else {
                    delete_post_meta($post_id, self::META_TILE_PROVIDER);
                    delete_post_meta($post_id, self::META_TILE_CUSTOM_URL);
                    delete_post_meta($post_id, self::META_TILE_CUSTOM_ATTRIBUTION);
                }
            } else {
                update_post_meta($post_id, self::META_TILE_PROVIDER, $tile_provider);
                delete_post_meta($post_id, self::META_TILE_CUSTOM_URL);
                delete_post_meta($post_id, self::META_TILE_CUSTOM_ATTRIBUTION);
            }
        }

        $width_raw = isset($_POST['wplm_width']) ? wp_unslash($_POST['wplm_width']) : '';
        $width = $this->sanitize_dimension($width_raw);

        if ($width) {
            update_post_meta($post_id, self::META_WIDTH, $width);
        } else {
            delete_post_meta($post_id, self::META_WIDTH);
        }

        $height_raw = isset($_POST['wplm_height']) ? wp_unslash($_POST['wplm_height']) : '';
        $height = $this->sanitize_dimension($height_raw);

        if ($height) {
            update_post_meta($post_id, self::META_HEIGHT, $height);
        } else {
            delete_post_meta($post_id, self::META_HEIGHT);
        }
    }

    /**
     * Migrate legacy single-map settings into a dedicated map post.
     *
     * @since    1.1.0
     */
    public function maybe_migrate_legacy_settings() {
        if ('yes' === get_option(self::OPTION_MIGRATED)) {
            return;
        }

        if (!post_type_exists(self::POST_TYPE)) {
            return;
        }

        $existing = get_posts(array(
            'post_type'      => self::POST_TYPE,
            'post_status'    => array('publish', 'draft', 'pending', 'future'),
            'posts_per_page' => 1,
            'fields'         => 'ids',
        ));

        if (!empty($existing)) {
            update_option(self::OPTION_MIGRATED, 'yes');
            return;
        }

        $legacy_locations = get_option($this->plugin_name . '_locations', array());
        $legacy_center = get_option($this->plugin_name . '_default_center', '');
        $legacy_zoom = get_option($this->plugin_name . '_default_zoom', '');

        if (empty($legacy_locations) && '' === trim((string) $legacy_center) && '' === trim((string) $legacy_zoom)) {
            update_option(self::OPTION_MIGRATED, 'yes');
            return;
        }

        $map_id = wp_insert_post(array(
            'post_type'   => self::POST_TYPE,
            'post_title'  => __('Migrated Map', 'wp-multi-location-map'),
            'post_status' => 'publish',
        ));

        if (is_wp_error($map_id)) {
            return;
        }

        update_post_meta($map_id, self::META_CENTER, $this->sanitize_latlng($legacy_center));
        update_post_meta($map_id, self::META_ZOOM, $this->sanitize_zoom($legacy_zoom));

        $sanitized_locations = $this->sanitize_locations($legacy_locations);

        if (!empty($sanitized_locations)) {
            update_post_meta($map_id, self::META_LOCATIONS, $sanitized_locations);
        }

        if ('' !== trim((string) $legacy_center)) {
            update_option(self::OPTION_DEFAULT_CENTER, $this->sanitize_latlng($legacy_center));
        }

        if ('' !== trim((string) $legacy_zoom)) {
            update_option(self::OPTION_DEFAULT_ZOOM, $this->sanitize_zoom($legacy_zoom));
        }

        delete_option($this->plugin_name . '_locations');
        delete_option($this->plugin_name . '_default_center');
        delete_option($this->plugin_name . '_default_zoom');

        if (!get_option(self::OPTION_DEFAULT_LANGUAGE, false)) {
            update_option(self::OPTION_DEFAULT_LANGUAGE, self::DEFAULT_LANGUAGE);
        }

        if (!get_option(self::OPTION_TILE_PROVIDER, false)) {
            update_option(self::OPTION_TILE_PROVIDER, 'osm');
        }

        update_option(self::OPTION_MIGRATED, 'yes');
    }

    /**
     * Register and enqueue stylesheets for the admin area.
     *
     * @since    1.0.0
     * @param    string $hook Current admin page hook.
     */
    public function enqueue_styles($hook) {
        if (!$this->is_map_screen($hook)) {
            return;
        }

        if (!wp_style_is('leaflet', 'registered')) {
            wp_register_style(
                'leaflet',
                'https://unpkg.com/leaflet@1.7.1/dist/leaflet.css',
                array(),
                '1.7.1'
            );
        }

        wp_enqueue_style('leaflet');

        wp_enqueue_style(
            $this->plugin_name,
            WPLM_PLUGIN_URL . 'assets/css/wp-multi-location-map-admin.css',
            array(),
            $this->version,
            'all'
        );
    }

    /**
     * Register and enqueue JavaScript for the admin area.
     *
     * @since    1.0.0
     * @param    string $hook Current admin page hook.
     */
    public function enqueue_scripts($hook) {
        if (!$this->is_map_screen($hook)) {
            return;
        }

        if (!wp_script_is('leaflet', 'registered')) {
            wp_register_script(
                'leaflet',
                'https://unpkg.com/leaflet@1.7.1/dist/leaflet.js',
                array(),
                '1.7.1',
                true
            );
        }

        wp_enqueue_script('leaflet');

        wp_enqueue_script(
            $this->plugin_name . '-admin',
            WPLM_PLUGIN_URL . 'assets/js/wp-multi-location-map-admin.js',
            array('jquery', 'leaflet'),
            $this->version,
            true
        );

        wp_localize_script(
            $this->plugin_name . '-admin',
            'wplmTileConfig',
            $this->get_tile_definitions_for_js()
        );
    }

    /**
     * Disable the block editor for maps to use classic meta boxes.
     *
     * @since    1.1.0
     * @param    bool   $use_block_editor Whether the block editor should be used.
     * @param    string $post_type        Current post type.
     * @return   bool
     */
    public function disable_block_editor($use_block_editor, $post_type) {
        if (self::POST_TYPE === $post_type) {
            return false;
        }

        return $use_block_editor;
    }

    /**
     * Add custom columns to the map list table.
     *
     * @since    1.1.0
     * @param    array $columns Existing columns.
     * @return   array
     */
    public function add_admin_columns($columns) {
        $new_columns = array();

        foreach ($columns as $key => $label) {
            if ('date' === $key) {
                $new_columns['wplm_shortcode'] = __('Shortcode', 'wp-multi-location-map');
                $new_columns['wplm_dimensions'] = __('Size', 'wp-multi-location-map');
                $new_columns['wplm_language'] = __('Language', 'wp-multi-location-map');
            }

            $new_columns[$key] = $label;
        }

        if (!isset($new_columns['wplm_shortcode'])) {
            $new_columns['wplm_shortcode'] = __('Shortcode', 'wp-multi-location-map');
        }

        if (!isset($new_columns['wplm_dimensions'])) {
            $new_columns['wplm_dimensions'] = __('Size', 'wp-multi-location-map');
        }

        if (!isset($new_columns['wplm_language'])) {
            $new_columns['wplm_language'] = __('Language', 'wp-multi-location-map');
        }

        return $new_columns;
    }

    /**
     * Render custom column content.
     *
     * @since    1.1.0
     * @param    string $column  Column name.
     * @param    int    $post_id Current post ID.
     */
    public function render_admin_column($column, $post_id) {
        switch ($column) {
            case 'wplm_shortcode':
                printf(
                    '<code>[wp_multi_location_map id="%d"]</code>',
                    absint($post_id)
                );
                break;
            case 'wplm_dimensions':
                $width = get_post_meta($post_id, self::META_WIDTH, true);
                $height = get_post_meta($post_id, self::META_HEIGHT, true);

                if (!$width) {
                    $width = $this->get_global_default_width();
                }

                if (!$height) {
                    $height = $this->get_global_default_height();
                }

                printf('<span>%s × %s</span>', esc_html($width), esc_html($height));
                break;
            case 'wplm_language':
                $language = get_post_meta($post_id, self::META_LANGUAGE, true);
                if (!$language) {
                    $language = get_option(self::OPTION_DEFAULT_LANGUAGE, self::DEFAULT_LANGUAGE);
                }
                echo esc_html($this->get_language_label($this->sanitize_language($language)));
                break;
        }
    }

    /**
     * Determine if the current admin screen belongs to the map post type.
     *
     * @since    1.1.0
     * @param    string $hook Current admin page hook.
     * @return   bool
     */
    private function is_map_screen($hook) {
        if (!function_exists('get_current_screen')) {
            return false;
        }

        $screen = get_current_screen();

        if (!$screen) {
            return false;
        }

        return self::POST_TYPE === $screen->post_type;
    }

    /**
     * Sanitize the lat,lng value.
     *
     * @since    1.0.0
     * @param    mixed $input The input to sanitize.
     * @return   string
     */
    public function sanitize_latlng($input) {
        if (is_string($input)) {
            preg_match_all('/-?\d+(?:\.\d+)?/', $input, $matches);

            if (isset($matches[0][0], $matches[0][1])) {
                $lat = (float) $matches[0][0];
                $lng = (float) $matches[0][1];

                return $lat . ',' . $lng;
            }
        }

        return self::DEFAULT_CENTER_LAT . ',' . self::DEFAULT_CENTER_LNG;
    }

    /**
     * Sanitize the zoom value.
     *
     * @since    1.0.0
     * @param    mixed $input The input to sanitize.
     * @return   float
     */
    public function sanitize_zoom($input) {
        if (is_string($input) && preg_match('/-?\d+(?:\.\d+)?/', $input, $match)) {
            $input = $match[0];
        }

        $zoom = is_numeric($input) ? (float) $input : self::DEFAULT_ZOOM;

        if ($zoom < 1) {
            $zoom = 1;
        } elseif ($zoom > 18) {
            $zoom = 18;
        }

        return $zoom;
    }

    /**
     * Sanitize the locations array.
     *
     * @since    1.0.0
     * @param    array $input The input to sanitize.
     * @return   array
     */
    public function sanitize_locations($input) {
        $sanitized_input = array();

        if (is_array($input)) {
            foreach ($input as $location) {
                if (!is_array($location)) {
                    continue;
                }

                if (!isset($location['lat'], $location['lng'])) {
                    continue;
                }

                $location_lat = $this->extract_coordinate($location['lat']);
                $location_lng = $this->extract_coordinate($location['lng']);

                if (null === $location_lat || null === $location_lng) {
                    continue;
                }

                if ($location_lat === 0.0 && $location_lng === 0.0 && empty($location['name']) && empty($location['description'])) {
                    continue;
                }

                $sanitized_input[] = array(
                    'name' => isset($location['name']) ? sanitize_text_field($location['name']) : '',
                    'lat' => $location_lat,
                    'lng' => $location_lng,
                    'description' => isset($location['description']) ? wp_kses_post($location['description']) : '',
                );
            }
        }

        return array_values($sanitized_input);
    }

    /**
     * Render a single location field set.
     *
     * @since    1.0.0
     * @param    int|string $index    The index of the location.
     * @param    array      $location The location data.
     */
    private function render_location_fields($index, $location) {
        $name = isset($location['name']) ? $location['name'] : '';
        $lat = isset($location['lat']) ? $location['lat'] : '';
        $lng = isset($location['lng']) ? $location['lng'] : '';
        $description = isset($location['description']) ? $location['description'] : '';
    ?>
        <div class="wplm-location" data-location-id="<?php echo esc_attr($index); ?>" style="margin-bottom: 15px; padding: 10px; border: 1px solid #ccc; background-color: #f9f9f9;">
            <p>
                <label for="wplm-location-name-<?php echo esc_attr($index); ?>"><?php esc_html_e('Name:', 'wp-multi-location-map'); ?></label>
                <input type="text" id="wplm-location-name-<?php echo esc_attr($index); ?>" name="<?php echo esc_attr($this->plugin_name); ?>_locations[<?php echo esc_attr($index); ?>][name]" value="<?php echo esc_attr($name); ?>" class="regular-text wplm-location-name-input" />
            </p>
            <p>
                <label for="wplm-location-lat-<?php echo esc_attr($index); ?>"><?php esc_html_e('Latitude:', 'wp-multi-location-map'); ?></label>
                <input type="text" id="wplm-location-lat-<?php echo esc_attr($index); ?>" name="<?php echo esc_attr($this->plugin_name); ?>_locations[<?php echo esc_attr($index); ?>][lat]" value="<?php echo esc_attr($lat); ?>" class="regular-text wplm-location-lat-input" />
            </p>
            <p>
                <label for="wplm-location-lng-<?php echo esc_attr($index); ?>"><?php esc_html_e('Longitude:', 'wp-multi-location-map'); ?></label>
                <input type="text" id="wplm-location-lng-<?php echo esc_attr($index); ?>" name="<?php echo esc_attr($this->plugin_name); ?>_locations[<?php echo esc_attr($index); ?>][lng]" value="<?php echo esc_attr($lng); ?>" class="regular-text wplm-location-lng-input" />
            </p>
            <p>
                <label for="wplm-location-description-<?php echo esc_attr($index); ?>"><?php esc_html_e('Description:', 'wp-multi-location-map'); ?></label>
                <textarea id="wplm-location-description-<?php echo esc_attr($index); ?>" name="<?php echo esc_attr($this->plugin_name); ?>_locations[<?php echo esc_attr($index); ?>][description]" class="large-text wplm-location-description-input" rows="3"><?php echo esc_textarea($description); ?></textarea>
                <span class="description"><?php esc_html_e('You can include basic HTML such as links or line breaks.', 'wp-multi-location-map'); ?></span>
            </p>
            <p>
                <button type="button" class="wplm-remove-location" aria-label="<?php esc_attr_e('Remove location', 'wp-multi-location-map'); ?>">
                    <span class="dashicons dashicons-trash"></span>
                </button>
            </p>
        </div>
<?php
    }

    /**
     * Parse a serialized center string into a lat/lng pair.
     *
     * @since 1.1.0
     * @param string $center Serialized center value.
     * @return array{lat: float, lng: float}
     */
    private function parse_center_string($center) {
        if (is_string($center)) {
            $parts = array_map('trim', explode(',', $center));

            if (isset($parts[0], $parts[1]) && is_numeric($parts[0]) && is_numeric($parts[1])) {
                return array(
                    'lat' => (float) $parts[0],
                    'lng' => (float) $parts[1],
                );
            }
        }

        $defaults = $this->get_global_default_center_parts();

        return array(
            'lat' => $defaults['lat'],
            'lng' => $defaults['lng'],
        );
    }

    /**
     * Extract a numeric coordinate value from common input formats.
     *
     * @since    1.0.0
     * @param    mixed $value Raw coordinate value.
     * @return   float|null
     */
    private function extract_coordinate($value) {
        if (is_numeric($value)) {
            return (float) $value;
        }

        if (!is_string($value)) {
            return null;
        }

        if (preg_match('/-?\d+(?:\.\d+)?/', $value, $match)) {
            return (float) $match[0];
        }

        return null;
    }

    /**
     * Retrieve the global default center as a string.
     */
    private function get_global_default_center_string() {
        $option = get_option(self::OPTION_DEFAULT_CENTER, self::DEFAULT_CENTER_LAT . ',' . self::DEFAULT_CENTER_LNG);

        return $this->sanitize_latlng($option);
    }

    /**
     * Retrieve the global default center as lat/lng parts.
     */
    private function get_global_default_center_parts() {
        $center_string = $this->get_global_default_center_string();
        $parts = array_map('trim', explode(',', $center_string));

        if (isset($parts[0], $parts[1]) && is_numeric($parts[0]) && is_numeric($parts[1])) {
            return array(
                'lat' => (float) $parts[0],
                'lng' => (float) $parts[1],
            );
        }

        return array(
            'lat' => (float) self::DEFAULT_CENTER_LAT,
            'lng' => (float) self::DEFAULT_CENTER_LNG,
        );
    }

    /**
     * Retrieve the global default zoom value.
     */
    private function get_global_default_zoom_value() {
        $option = get_option(self::OPTION_DEFAULT_ZOOM, self::DEFAULT_ZOOM);

        return $this->sanitize_zoom($option);
    }

    /**
     * Sanitize a space separated list of CSS classes.
     */
    private function sanitize_css_class_list($class_list) {
        if (!is_string($class_list)) {
            return '';
        }

        $classes = preg_split('/\s+/', $class_list);
        $sanitized = array();

        foreach ($classes as $class) {
            $class = trim($class);

            if ($class === '') {
                continue;
            }

            $sanitized_class = sanitize_html_class($class, '');

            if ($sanitized_class !== '') {
                $sanitized[] = $sanitized_class;
            }
        }

        if (empty($sanitized)) {
            return '';
        }

        return implode(' ', array_unique($sanitized));
    }

    /**
     * Sanitize a dimension string (width/height).
     */
    public function sanitize_dimension($dimension) {
        if (!is_string($dimension)) {
            return '';
        }

        $dimension = trim($dimension);

        if ($dimension === '') {
            return '';
        }

        return $dimension;
    }

    /**
     * Get global default width as sanitized string.
     */
    private function get_global_default_width() {
        $value = get_option(self::OPTION_DEFAULT_WIDTH, self::DEFAULT_WIDTH);
        $sanitized = $this->sanitize_dimension($value);

        return $sanitized ? $sanitized : self::DEFAULT_WIDTH;
    }

    /**
     * Get global default height as sanitized string.
     */
    private function get_global_default_height() {
        $value = get_option(self::OPTION_DEFAULT_HEIGHT, self::DEFAULT_HEIGHT);
        $sanitized = $this->sanitize_dimension($value);

        return $sanitized ? $sanitized : self::DEFAULT_HEIGHT;
    }

    /**
     * Sanitize language code.
     */
    public function sanitize_language($language) {
        if (!is_string($language)) {
            return self::DEFAULT_LANGUAGE;
        }

        $language = strtolower(trim($language));

        if (in_array($language, self::SUPPORTED_LANGUAGES, true)) {
            return $language;
        }

        return self::DEFAULT_LANGUAGE;
    }

    /**
     * Human readable label for language code.
     */
    private function get_language_label($code) {
        switch ($code) {
            case 'ar':
                return __('Arabic', 'wp-multi-location-map');
            case 'en':
            default:
                return __('English', 'wp-multi-location-map');
        }
    }

    /**
     * Sanitize tile provider identifier.
     */
    public function sanitize_tile_provider($provider) {
        $allowed = array('osm', 'stamen-toner', 'stamen-watercolor', 'carto-light', 'carto-dark', 'custom');

        if (!is_string($provider)) {
            return 'osm';
        }

        $provider = strtolower(trim($provider));

        if (in_array($provider, $allowed, true)) {
            return $provider;
        }

        return 'osm';
    }

    /**
     * Sanitize a tile URL template.
     */
    public function sanitize_tile_url($url) {
        if (!is_string($url)) {
            return '';
        }

        $url = trim($url);

        if ($url === '') {
            return '';
        }

        return $url;
    }

    /**
     * Sanitize tile attribution text.
     */
    public function sanitize_tile_attribution($attr) {
        if (!is_string($attr)) {
            return '';
        }

        $attr = trim($attr);

        if ($attr === '') {
            return '';
        }

        return wp_kses_post($attr);
    }

    /**
     * Get predefined tile set definition.
     */
    public function get_predefined_tile_set($provider, $language) {
        $provider = $this->sanitize_tile_provider($provider);
        $language = $this->sanitize_language($language);

        $sets = self::get_predefined_tile_sets();

        if (isset($sets[$provider][$language])) {
            return $sets[$provider][$language];
        }

        if (isset($sets[$provider]['en'])) {
            return $sets[$provider]['en'];
        }

        return $sets['osm']['en'];
    }

    /**
     * Returns an array of predefined tile sets keyed by provider and language.
     */
    public static function get_predefined_tile_sets() {
        return array(
            'osm' => array(
                'en' => array(
                    'url' => 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
                    'attribution' => '&copy; <a href="https://www.openstreetmap.org/">OpenStreetMap</a> contributors',
                ),
                'ar' => array(
                    'url' => 'https://{s}.tile.openstreetmap.fr/ar/{z}/{x}/{y}.png',
                    'attribution' => '&copy; <a href="https://www.openstreetmap.org/">OpenStreetMap</a> contributors',
                ),
            ),
            'stamen-toner' => array(
                'en' => array(
                    'url' => 'https://stamen-tiles.a.ssl.fastly.net/toner/{z}/{x}/{y}.png',
                    'attribution' => 'Map tiles by <a href="http://stamen.com">Stamen Design</a>, under <a href="http://creativecommons.org/licenses/by/3.0">CC BY 3.0</a>. Data by <a href="http://openstreetmap.org">OpenStreetMap</a> contributors, under ODbL.'
                ),
                'ar' => array(
                    'url' => 'https://stamen-tiles.a.ssl.fastly.net/toner/{z}/{x}/{y}.png',
                    'attribution' => 'Map tiles by <a href="http://stamen.com">Stamen Design</a>, under <a href="http://creativecommons.org/licenses/by/3.0">CC BY 3.0</a>. Data by <a href="http://openstreetmap.org">OpenStreetMap</a> contributors, under ODbL.'
                ),
            ),
            'stamen-watercolor' => array(
                'en' => array(
                    'url' => 'https://stamen-tiles.a.ssl.fastly.net/watercolor/{z}/{x}/{y}.jpg',
                    'attribution' => 'Map tiles by <a href="http://stamen.com">Stamen Design</a>, under <a href="https://creativecommons.org/licenses/by/3.0/">CC BY 3.0</a>. Data by <a href="http://openstreetmap.org">OpenStreetMap</a> contributors, under ODbL.'
                ),
                'ar' => array(
                    'url' => 'https://stamen-tiles.a.ssl.fastly.net/watercolor/{z}/{x}/{y}.jpg',
                    'attribution' => 'Map tiles by <a href="http://stamen.com">Stamen Design</a>, under <a href="https://creativecommons.org/licenses/by/3.0/">CC BY 3.0</a>. Data by <a href="http://openstreetmap.org">OpenStreetMap</a> contributors, under ODbL.'
                ),
            ),
            'carto-light' => array(
                'en' => array(
                    'url' => 'https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png',
                    'attribution' => '&copy; <a href="https://www.openstreetmap.org/">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions">CARTO</a>'
                ),
                'ar' => array(
                    'url' => 'https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png',
                    'attribution' => '&copy; <a href="https://www.openstreetmap.org/">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions">CARTO</a>'
                ),
            ),
            'carto-dark' => array(
                'en' => array(
                    'url' => 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png',
                    'attribution' => '&copy; <a href="https://www.openstreetmap.org/">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions">CARTO</a>'
                ),
                'ar' => array(
                    'url' => 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png',
                    'attribution' => '&copy; <a href="https://www.openstreetmap.org/">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions">CARTO</a>'
                ),
            ),
        );
    }

    /**
     * Get tile definition for the given language based on selected provider.
     */
    public function get_tile_definition_for_language($language, $provider_override = null, $custom_url_override = null, $custom_attr_override = null) {
        $provider = $provider_override;

        if ('' === $provider || null === $provider) {
            $provider = get_option(self::OPTION_TILE_PROVIDER, 'osm');
        }

        $provider = $this->sanitize_tile_provider($provider);
        $language = $this->sanitize_language($language);

        $definition = $this->get_predefined_tile_set($provider, $language);

        if ('custom' === $provider) {
            $custom_url = null !== $custom_url_override ? $this->sanitize_tile_url($custom_url_override) : $this->sanitize_tile_url(get_option(self::OPTION_TILE_CUSTOM_URL, ''));
            $custom_attr = null !== $custom_attr_override ? $this->sanitize_tile_attribution($custom_attr_override) : $this->sanitize_tile_attribution(get_option(self::OPTION_TILE_CUSTOM_ATTRIBUTION, ''));

            if ($custom_url) {
                $definition['url'] = $custom_url;
                if ($custom_attr) {
                    $definition['attribution'] = $custom_attr;
                }
            } else {
                $definition = $this->get_predefined_tile_set('osm', $language);
            }
        }

        return $definition;
    }

    /**
     * Prepare tile definitions for localisation.
     */
    public function get_tile_definitions_for_js() {
        return array(
            'providers' => self::get_predefined_tile_sets(),
            'fallback' => $this->get_predefined_tile_set('osm', 'en'),
            'defaultProvider' => $this->sanitize_tile_provider(get_option(self::OPTION_TILE_PROVIDER, 'osm')),
            'customGlobal' => array(
                'url' => $this->sanitize_tile_url(get_option(self::OPTION_TILE_CUSTOM_URL, '')),
                'attribution' => $this->sanitize_tile_attribution(get_option(self::OPTION_TILE_CUSTOM_ATTRIBUTION, '')),
            ),
        );
    }
}
