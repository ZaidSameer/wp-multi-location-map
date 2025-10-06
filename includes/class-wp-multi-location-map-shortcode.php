<?php
/**
 * The shortcode functionality of the plugin.
 *
 * @since      1.0.0
 * @package    WP_Multi_Location_Map
 */

class WP_Multi_Location_Map_Shortcode {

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
     * The shortcode callback function.
     *
     * @since    1.0.0
     * @param    array $atts The attributes passed to the shortcode.
     * @return   string      The HTML content to display.
     */
    public function shortcode_callback($atts) {
        $atts = shortcode_atts(
            array(
                'id'   => '',
                'slug' => '',
                'height' => '',
            ),
            $atts,
            'wp_multi_location_map'
        );

        $map_post = $this->resolve_map_post($atts);

        if (!$map_post) {
            return ''; // Fail silently to avoid rendering empty containers.
        }

        $map_id = $map_post->ID;
        $center = $this->parse_center(get_post_meta($map_id, WP_Multi_Location_Map_Admin::META_CENTER, true));
        $zoom = $this->parse_zoom(get_post_meta($map_id, WP_Multi_Location_Map_Admin::META_ZOOM, true));
        $locations = $this->prepare_locations(get_post_meta($map_id, WP_Multi_Location_Map_Admin::META_LOCATIONS, true));
        $show_popups = (bool) get_post_meta($map_id, WP_Multi_Location_Map_Admin::META_SHOW_POPUPS, true);
        $css_classes = $this->sanitize_css_classes(get_post_meta($map_id, WP_Multi_Location_Map_Admin::META_CSS_CLASS, true));
        $popup_rtl = (bool) get_post_meta($map_id, WP_Multi_Location_Map_Admin::META_POPUP_RTL, true);
        $width = $this->sanitize_dimension(get_post_meta($map_id, WP_Multi_Location_Map_Admin::META_WIDTH, true));
        $height = $this->sanitize_dimension(get_post_meta($map_id, WP_Multi_Location_Map_Admin::META_HEIGHT, true));
        $language_meta = get_post_meta($map_id, WP_Multi_Location_Map_Admin::META_LANGUAGE, true);
        $language = $this->sanitize_language($language_meta ? $language_meta : get_option(
            WP_Multi_Location_Map_Admin::OPTION_DEFAULT_LANGUAGE,
            WP_Multi_Location_Map_Admin::DEFAULT_LANGUAGE
        ));

        $admin_helper = new WP_Multi_Location_Map_Admin($this->plugin_name, $this->version);

        $tile_provider_meta = get_post_meta($map_id, WP_Multi_Location_Map_Admin::META_TILE_PROVIDER, true);
        $tile_provider = '';

        if ('' !== $tile_provider_meta && null !== $tile_provider_meta) {
            $tile_provider = $admin_helper->sanitize_tile_provider($tile_provider_meta);
        }

        $tile_custom_url = '';
        $tile_custom_attr = '';

        if ('custom' === $tile_provider) {
            $tile_custom_url = $admin_helper->sanitize_tile_url(get_post_meta($map_id, WP_Multi_Location_Map_Admin::META_TILE_CUSTOM_URL, true));
            $tile_custom_attr = $admin_helper->sanitize_tile_attribution(get_post_meta($map_id, WP_Multi_Location_Map_Admin::META_TILE_CUSTOM_ATTRIBUTION, true));
        }

        $tile_definition = $admin_helper->get_tile_definition_for_language(
            $language,
            $tile_provider ?: null,
            $tile_provider === 'custom' ? $tile_custom_url : null,
            $tile_provider === 'custom' ? $tile_custom_attr : null
        );
        $fallback_tile = $admin_helper->get_predefined_tile_set('osm', 'en');

        if (!$width) {
            $width = get_option(
                WP_Multi_Location_Map_Admin::OPTION_DEFAULT_WIDTH,
                WP_Multi_Location_Map_Admin::DEFAULT_WIDTH
            );
        }

        if (!$height) {
            $height = get_option(
                WP_Multi_Location_Map_Admin::OPTION_DEFAULT_HEIGHT,
                WP_Multi_Location_Map_Admin::DEFAULT_HEIGHT
            );
        }

        $map_payload = array(
            'id' => $map_id,
            'center' => $center,
            'zoom' => $zoom,
            'locations' => $locations,
            'showPopups' => $show_popups,
            'cssClass' => implode(' ', $css_classes),
            'popupRtl' => $popup_rtl,
            'width' => $width,
            'height' => $height,
            'language' => $language,
            'tile' => $tile_definition,
            'fallbackTile' => $fallback_tile,
        );

        $map_json = wp_json_encode($map_payload);

        if (!$map_json) {
            return '';
        }

        $style_rules = array();

        if (!empty($width)) {
            $style_rules[] = 'width: ' . esc_attr($width);
        }

        if (!empty($height)) {
            $style_rules[] = 'height: ' . esc_attr($height);
        }

        $style_attr = $style_rules ? 'style="' . implode('; ', $style_rules) . ';"' : '';

        $container_id = 'wp-multi-location-map-' . $map_id;
        $container_classes = array_merge(array('wp-multi-location-map'), $css_classes);
        $class_attr = implode(' ', array_unique(array_filter($container_classes)));

        $output = sprintf(
            '<div id="%1$s" class="%4$s" data-map="%2$s" %3$s></div>',
            esc_attr($container_id),
            esc_attr($map_json),
            $style_attr,
            esc_attr($class_attr)
        );

        return $output;
    }

    /**
     * Resolve the map post based on shortcode attributes.
     *
     * @since    1.1.0
     * @param    array $atts Shortcode attributes.
     * @return   WP_Post|null
     */
    private function resolve_map_post($atts) {
        if (!empty($atts['id'])) {
            $map_id = absint($atts['id']);

            if ($map_id) {
                $map = get_post($map_id);

                if ($map && WP_Multi_Location_Map_Admin::POST_TYPE === $map->post_type) {
                    return $map;
                }
            }
        }

        if (!empty($atts['slug'])) {
            $map = get_page_by_path(sanitize_title($atts['slug']), OBJECT, WP_Multi_Location_Map_Admin::POST_TYPE);

            if ($map instanceof WP_Post) {
                return $map;
            }
        }

        if (WP_Multi_Location_Map_Admin::POST_TYPE === get_post_type()) {
            $map = get_post(get_the_ID());

            if ($map) {
                return $map;
            }
        }

        $maps = get_posts(array(
            'post_type'      => WP_Multi_Location_Map_Admin::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ));

        if (!empty($maps)) {
            return $maps[0];
        }

        return null;
    }

    /**
     * Normalise a center string into a lat/lng pair.
     *
     * @since    1.1.0
     * @param    string $center Raw center string.
     * @return   array
     */
    private function parse_center($center) {
        if (is_string($center)) {
            $parts = array_map('trim', explode(',', $center));

            if (isset($parts[0], $parts[1]) && is_numeric($parts[0]) && is_numeric($parts[1])) {
                return array(
                    'lat' => (float) $parts[0],
                    'lng' => (float) $parts[1],
                );
            }
        }

        $fallback = get_option(
            WP_Multi_Location_Map_Admin::OPTION_DEFAULT_CENTER,
            WP_Multi_Location_Map_Admin::DEFAULT_CENTER_LAT . ',' . WP_Multi_Location_Map_Admin::DEFAULT_CENTER_LNG
        );

        if (is_string($fallback)) {
            $fallback_parts = array_map('trim', explode(',', $fallback));

            if (isset($fallback_parts[0], $fallback_parts[1]) && is_numeric($fallback_parts[0]) && is_numeric($fallback_parts[1])) {
                return array(
                    'lat' => (float) $fallback_parts[0],
                    'lng' => (float) $fallback_parts[1],
                );
            }
        }

        return array(
            'lat' => (float) WP_Multi_Location_Map_Admin::DEFAULT_CENTER_LAT,
            'lng' => (float) WP_Multi_Location_Map_Admin::DEFAULT_CENTER_LNG,
        );
    }

    /**
     * Ensure the zoom value is within valid bounds.
     *
     * @since    1.1.0
     * @param    mixed $zoom Raw zoom value.
     * @return   float
     */
    private function parse_zoom($zoom) {
        $zoom_value = is_numeric($zoom) ? (float) $zoom : null;

        if (!is_numeric($zoom_value)) {
            $zoom_value = get_option(
                WP_Multi_Location_Map_Admin::OPTION_DEFAULT_ZOOM,
                WP_Multi_Location_Map_Admin::DEFAULT_ZOOM
            );
        }

        if (!is_numeric($zoom_value)) {
            $zoom_value = WP_Multi_Location_Map_Admin::DEFAULT_ZOOM;
        }

        $zoom_value = (float) $zoom_value;

        if ($zoom_value < 1) {
            $zoom_value = 1;
        } elseif ($zoom_value > 18) {
            $zoom_value = 18;
        }

        return $zoom_value;
    }

    /**
     * Prepare locations for front-end consumption.
     *
     * @since    1.1.0
     * @param    mixed $locations Raw locations meta value.
     * @return   array
     */
    private function prepare_locations($locations) {
        if (!is_array($locations)) {
            return array();
        }

        $prepared = array();

        foreach ($locations as $location) {
            if (!is_array($location)) {
                continue;
            }

            if (!isset($location['lat'], $location['lng'])) {
                continue;
            }

            $lat = is_numeric($location['lat']) ? (float) $location['lat'] : null;
            $lng = is_numeric($location['lng']) ? (float) $location['lng'] : null;

            if (null === $lat || null === $lng) {
                continue;
            }

            $prepared[] = array(
                'lat' => $lat,
                'lng' => $lng,
                'name' => isset($location['name']) ? $location['name'] : '',
                'description' => isset($location['description']) ? $location['description'] : '',
            );
        }

        return $prepared;
    }

    /**
     * Sanitize a space separated list of CSS classes.
     *
     * @param string $class_string Raw class string.
     * @return array
     */
    private function sanitize_css_classes($class_string) {
        if (!is_string($class_string) || '' === trim($class_string)) {
            return array();
        }

        $classes = preg_split('/\s+/', $class_string);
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

        return array_unique($sanitized);
    }

    /**
     * Sanitize a dimension string.
     */
    private function sanitize_dimension($dimension) {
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
     * Sanitize language code.
     */
    private function sanitize_language($language) {
        if (!is_string($language)) {
            return WP_Multi_Location_Map_Admin::DEFAULT_LANGUAGE;
        }

        $language = strtolower(trim($language));

        if (in_array($language, WP_Multi_Location_Map_Admin::SUPPORTED_LANGUAGES, true)) {
            return $language;
        }

        return WP_Multi_Location_Map_Admin::DEFAULT_LANGUAGE;
    }

}
