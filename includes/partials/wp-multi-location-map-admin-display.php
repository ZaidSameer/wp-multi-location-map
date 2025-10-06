<?php
/**
 * Provide a admin area view for the plugin
 *
 * This file is used to markup the admin-facing aspects of the plugin.
 *
 * @since      1.0.0
 * @package    WP_Multi_Location_Map
 */

?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    <form action="options.php" method="post">
        <?php
        // Output security fields for the registered setting "wp-multi-location-map"
        settings_fields('wp-multi-location-map');
        // Output setting sections and their fields
        do_settings_sections('wp-multi-location-map');
        // Output save settings button
        submit_button(__('Save Settings', 'wp-multi-location-map'));
        ?>
    </form>
</div>
