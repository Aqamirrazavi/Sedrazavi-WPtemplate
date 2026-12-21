<?php
/**
 * SedRazavi Lawyer Elite theme setup.
 * @package SedRazavi_Lawyer_Theme
 */
if (!defined('ABSPATH')) { exit; }

define('SEDRAZAVI_LAWYER_THEME_VERSION', '6.2.0');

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
    $script_path = get_template_directory() . '/assets/js/theme.js';
    if (file_exists($script_path)) {
        wp_enqueue_script('sedrazavi-lawyer-theme', get_template_directory_uri() . '/assets/js/theme.js', [], SEDRAZAVI_LAWYER_THEME_VERSION, true);
    }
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

/**
 * Report the optional legal plugin stack without making the presentation theme fatal
 * or silently installing/activating software on the administrator's behalf.
 */
function sedrazavi_lawyer_plugin_readiness() {
    $plugins = [
        'sedrazavi-companion/sedrazavi-companion.php' => __('SedRazavi Companion (هسته داده و خدمات حقوقی)', 'sedrazavi-lawyer-theme'),
        'sedrazavi-addons/sedrazavi-addons.php' => __('SedRazavi Addons (اتصال‌ها و قابلیت‌های تکمیلی)', 'sedrazavi-lawyer-theme'),
    ];
    if (is_admin() && !function_exists('is_plugin_active')) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }
    $status = [];
    foreach ($plugins as $plugin => $label) {
        $status[$plugin] = [
            'label' => $label,
            'installed' => file_exists(WP_PLUGIN_DIR . '/' . $plugin),
            'active' => function_exists('is_plugin_active') && is_plugin_active($plugin),
        ];
    }
    return $status;
}

add_action('admin_notices', function () {
    if (!current_user_can('activate_plugins')) { return; }
    $status = sedrazavi_lawyer_plugin_readiness();
    $missing = [];
    foreach ($status as $plugin => $item) {
        if (!$item['active']) { $missing[] = $item; }
    }
    if (!$missing) { return; }
    echo '<div class="notice notice-info"><p><strong>' . esc_html__('تکمیل امکانات پوسته حقوقی SedRazavi', 'sedrazavi-lawyer-theme') . '</strong></p>';
    echo '<p>' . esc_html__('پوسته به‌تنهایی قابل نمایش است؛ برای فعال شدن قابلیت‌های پرونده، پرتال موکل، نوبت‌دهی و سرویس‌های حقوقی، افزونه‌های زیر را از بسته رسمی پروژه نصب و فعال کنید:', 'sedrazavi-lawyer-theme') . '</p><ul>';
    foreach ($missing as $plugin => $item) {
        echo '<li>' . esc_html($item['label']) . ' — ';
        if ($item['installed']) {
            $url = wp_nonce_url(admin_url('plugins.php?action=activate&plugin=' . rawurlencode($plugin)), 'activate-plugin_' . $plugin);
            echo '<a href="' . esc_url($url) . '">' . esc_html__('فعال‌سازی افزونه', 'sedrazavi-lawyer-theme') . '</a>';
        } else {
            echo esc_html__('هنوز نصب نشده است؛ فایل ZIP آن را از پوشه افزونه‌های مخزن دریافت و از بخش افزونه‌ها بارگذاری کنید.', 'sedrazavi-lawyer-theme');
        }
        echo '</li>';
    }
    echo '</ul></div>';
});

add_filter('body_class', function ($classes) {
    $classes[] = 'sr-legal-site';
    return $classes;
});
