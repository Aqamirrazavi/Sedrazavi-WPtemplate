<?php
/**
 * Native design-system assets for the SedRazavi theme.
 *
 * @package SedRazavi
 */
if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('sedrazavi_enqueue_native_design_system')) {
    function sedrazavi_enqueue_native_design_system() {
        $relative = '/assets/css/native-design-system.css';
        $path = SEDRAZAVI_THEME_DIR . $relative;
        if (!is_readable($path)) {
            return;
        }
        wp_enqueue_style(
            'sedrazavi-native-design-system',
            SEDRAZAVI_THEME_URI . $relative,
            ['sedrazavi-main-style'],
            (string) filemtime($path)
        );
    }
    add_action('wp_enqueue_scripts', 'sedrazavi_enqueue_native_design_system', 20);
}

if (!function_exists('sedrazavi_enqueue_native_editor_styles')) {
    function sedrazavi_enqueue_native_editor_styles() {
        $relative = '/assets/css/native-design-system.css';
        $path = SEDRAZAVI_THEME_DIR . $relative;
        if (is_readable($path)) {
            add_editor_style($relative . '?ver=' . (string) filemtime($path));
        }
    }
    add_action('after_setup_theme', 'sedrazavi_enqueue_native_editor_styles', 20);
}
