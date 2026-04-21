<?php
/**
 * Plugin Name: Wrapped Container Hyperlink
 * Description: Adds a hyperlink field to Elementor Containers and makes the whole container clickable. Crash-proof version.
 * Version:     3.4
 * Author:      PeterGPT
 * Author URI:  https://www.menslaveAI.com
 */

if (!defined('ABSPATH')) exit;

// -----------------------------------------------------------------------------
// Logger - writes to wp-content/wch-hyperlink.log
// -----------------------------------------------------------------------------
function wch_log($msg){
    error_log("[" . date('Y-m-d H:i:s') . "] " . $msg . "\n", 3, WP_CONTENT_DIR . '/wch-hyperlink.log');
}

// -----------------------------------------------------------------------------
// Register Controls (safe global method, never crashes)
// -----------------------------------------------------------------------------
add_action('elementor/element/container/section_layout/after_section_end', 'wch_add_controls', 20);
add_action('elementor/element/container/section_layout_container/after_section_end', 'wch_add_controls', 20);

/**
 * Add "Hyperlink" controls to Elementor Container
 *
 * @param \Elementor\Element_Base $element
 */
function wch_add_controls( $element ) {

    // Make sure this only runs for the Container element
    if ( $element->get_name() !== 'container' ) {
        return;
    }

    wch_log("Controls registered safely for container in panel.");

    $element->start_controls_section(
        'wch_hyperlink_section',
        [
            'label' => __('Hyperlink', 'wch-plugin'),
            'tab'   => \Elementor\Controls_Manager::TAB_LAYOUT,
        ]
    );

    // URL field
    $element->add_control(
        'wch_link_url',
        [
            'label'       => __('Container Link URL', 'wch-plugin'),
            'type'        => \Elementor\Controls_Manager::TEXT,
            'placeholder' => __('https://your-url.com', 'wch-plugin'),
        ]
    );

    // Open in New Tab switcher
    $element->add_control(
        'wch_link_newtab',
        [
            'label'        => __('Open in New Tab', 'wch-plugin'),
            'type'         => \Elementor\Controls_Manager::SWITCHER,
            'label_on'     => __('Yes', 'wch-plugin'),
            'label_off'    => __('No', 'wch-plugin'),
            'return_value' => 'yes',
            'default'      => '',
        ]
    );

    $element->end_controls_section();
}

// -----------------------------------------------------------------------------
// Make container clickable safely without breaking render
// -----------------------------------------------------------------------------
add_action('elementor/frontend/container/before_render', function( $container ) {

    // Get all settings for this container on the frontend
    $settings = $container->get_settings_for_display();

    // Raw URL from the control
    $url = isset($settings['wch_link_url']) ? trim($settings['wch_link_url']) : '';

    // If no URL defined, do nothing
    if ( $url === '' ) {
        return;
    }

    // Check for inner <a> tags in the container's raw data and auto-disable
    $raw = json_encode( $container->get_raw_data() );

    if ( strpos($raw, '<a') !== false ) {
        wch_log("Skipping container {$container->get_id()} due to inner <a> tag.");
        return;
    }

    // Sanitize URL for safe use inside JS
    // - esc_url_raw: clean URL value (allows relative URLs, tel:, mailto:, etc except dangerous schemes)
    // - esc_js: escape for JavaScript string context
    $safe_url_for_js = esc_js( esc_url_raw( $url ) );

    // Decide click behavior based on "Open in New Tab"
    $newtab = isset($settings['wch_link_newtab']) ? $settings['wch_link_newtab'] : '';

    if ( $newtab === 'yes' ) {
        // Open in a new tab
        $onclick_js = "window.open('{$safe_url_for_js}', '_blank');";
    } else {
        // Same window (default behavior)
        $onclick_js = "location.href='{$safe_url_for_js}';";
    }

    // Add onclick handler and pointer cursor style to the outer wrapper
    // No <a> wrapping → avoids invalid HTML and nested anchors
    $container->add_render_attribute( '_wrapper', 'onclick', $onclick_js );
    $container->add_render_attribute( '_wrapper', 'style', 'cursor:pointer;' );

    wch_log("Clickable container applied: {$container->get_id()} → {$url} (newtab={$newtab})");
});
