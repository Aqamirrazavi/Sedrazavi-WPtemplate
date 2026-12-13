<?php
/**
 * SedRazavi Lawyer Elite theme setup.
 * @package SedRazavi_Lawyer_Theme
 */
if (!defined('ABSPATH')) { exit; }

define('SEDRAZAVI_LAWYER_THEME_VERSION', '6.1.0');

add_action('after_setup_theme', function () {
    load_theme_textdomain('sedrazavi-lawyer-theme', get_template_directory() . '/languages');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo', ['height' => 90, 'width' => 260, 'flex-height' => true, 'flex-width' => true]);
    add_theme_support('align-wide');
    add_theme_support('responsive-embeds');
    add_theme_support('editor-styles');
    add_theme_support('automatic-feed-links');
    add_theme_support('html5', ['search-form','comment-form','comment-list','gallery','caption','style','script']);
    register_nav_menus([
        'primary' => __('ناوبری اصلی', 'sedrazavi-lawyer-theme'),
        'footer' => __('ناوبری پابرگ', 'sedrazavi-lawyer-theme'),
    ]);
});

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('sedrazavi-lawyer-theme-style', get_stylesheet_uri(), [], SEDRAZAVI_LAWYER_THEME_VERSION);
    wp_enqueue_script('sedrazavi-lawyer-theme', get_template_directory_uri() . '/assets/js/theme.js', [], SEDRAZAVI_LAWYER_THEME_VERSION, true);
});

if (!function_exists('sedrazavi_standalone_vertical_slug')) {
    function sedrazavi_standalone_vertical_slug() { return 'sedrazavi-lawyer-theme'; }
}

if (!function_exists('sedrazavi_standalone_try_render_elementor')) {
    function sedrazavi_standalone_try_render_elementor($fallback_template_slug = '') {
        if (!did_action('elementor/loaded') || !class_exists('\\Elementor\\Plugin')) { return false; }
        $page_id = (int) get_queried_object_id();
        $mode = $page_id ? get_post_meta($page_id, '_elementor_edit_mode', true) : '';
        $data = $page_id ? get_post_meta($page_id, '_elementor_data', true) : '';
        if ($mode === 'builder' && !empty($data)) {
            while (have_posts()) { the_post(); the_content(); }
            return true;
        }
        if (!$fallback_template_slug || ($page_id && has_blocks(get_post_field('post_content', $page_id)))) { return false; }
        $templates = get_posts([
            'post_type' => 'elementor_library', 'post_status' => 'publish', 'posts_per_page' => 1,
            'meta_key' => '_uas_template_slug', 'meta_value' => sanitize_key($fallback_template_slug),
        ]);
        if (!$templates) { return false; }
        $frontend = \\Elementor\\Plugin::$instance->frontend ?? null;
        if (!$frontend || !method_exists($frontend, 'get_builder_content_for_display')) { return false; }
        echo $frontend->get_builder_content_for_display((int) $templates[0]->ID); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        return true;
    }
}

add_filter('body_class', function ($classes) {
    $classes[] = 'sr-legal-site';
    return $classes;
});
