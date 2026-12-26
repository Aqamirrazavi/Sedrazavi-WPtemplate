<?php
/**
 * SedRazavi Legal Firm standalone theme.
 *
 * @package SedRazavi_Legal
 * @version 7.0.0
 */
if (!defined('ABSPATH')) { exit; }

if (!defined('SR_LEGAL_THEME_VERSION')) { define('SR_LEGAL_THEME_VERSION', '7.0.0'); }
if (!defined('SR_LEGAL_THEME_DIR')) { define('SR_LEGAL_THEME_DIR', get_template_directory()); }
if (!defined('SR_LEGAL_THEME_URI')) { define('SR_LEGAL_THEME_URI', get_template_directory_uri()); }

function sr_legal_theme_setup() {
    load_theme_textdomain('sedrazavi-legal-theme', SR_LEGAL_THEME_DIR . '/languages');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo', ['height'=>72,'width'=>260,'flex-height'=>true,'flex-width'=>true]);
    add_theme_support('automatic-feed-links');
    add_theme_support('align-wide');
    add_theme_support('wp-block-styles');
    add_theme_support('responsive-embeds');
    add_theme_support('editor-styles');
    add_editor_style('assets/css/legal-design-system.css');
    add_theme_support('html5', ['search-form','comment-form','comment-list','gallery','caption','style','script']);
    add_theme_support('elementor');
    add_post_type_support('page', 'elementor');
    add_post_type_support('post', 'elementor');
    add_post_type_support('sr_legal_service', 'elementor');
    add_image_size('sr-legal-card', 720, 480, true);
    register_nav_menus([
        'primary' => esc_html__('منوی اصلی', 'sedrazavi-legal-theme'),
        'footer' => esc_html__('منوی پایین صفحه', 'sedrazavi-legal-theme'),
    ]);
}
add_action('after_setup_theme', 'sr_legal_theme_setup');

function sr_legal_enqueue_assets() {
    $relative = '/assets/css/legal-design-system.css';
    $path = SR_LEGAL_THEME_DIR . $relative;
    if (is_readable($path)) {
        wp_enqueue_style('sr-legal-design-system', SR_LEGAL_THEME_URI . $relative, [], (string) filemtime($path));
    }
}
add_action('wp_enqueue_scripts', 'sr_legal_enqueue_assets', 20);

function sr_legal_body_classes($classes) {
    $classes[] = 'sr-legal-site';
    return $classes;
}
add_filter('body_class', 'sr_legal_body_classes');

function sr_legal_customizer($wp_customize) {
    $wp_customize->add_section('sr_legal_identity', [
        'title' => esc_html__('هویت دفتر حقوقی', 'sedrazavi-legal-theme'),
        'priority' => 30,
    ]);
    $fields = [
        'sr_legal_brand_name' => ['نام دفتر / نام وکیل', ''],
        'sr_legal_attorney_name' => ['نام وکیل مسئول', ''],
        'sr_legal_license_number' => ['شماره پروانه وکالت', ''],
        'sr_legal_bar_association' => ['کانون وکلای متبوع', ''],
        'sr_legal_office_address' => ['نشانی دفتر', ''],
        'sr_legal_eyebrow' => ['عنوان کوتاه بالای تیتر', 'وکیل شما در مسیر تصمیم‌های مهم'],
        'sr_legal_hero_title' => ['تیتر اصلی صفحه نخست', 'دفاعی دقیق، راهبردی روشن، <em>اعتمادی ماندگار</em>'],
        'sr_legal_hero_text' => ['توضیح کوتاه صفحه نخست', 'ارائه خدمات حقوقی و وکالتی با رویکردی مسئولانه، شفاف و مبتنی بر تحلیل دقیق پرونده.'],
        'sr_legal_phone' => ['شماره تماس', ''],
        'sr_legal_consult_url' => ['نشانی صفحه درخواست مشاوره', home_url('/contact/')],
    ];
    $wp_customize->add_setting('sr_legal_operating_mode', ['default'=>'solo','sanitize_callback'=>function($value){return in_array($value,['solo','firm'],true)?$value:'solo';}]);
    $wp_customize->add_control('sr_legal_operating_mode', ['label'=>esc_html__('الگوی فعالیت','sedrazavi-legal-theme'),'section'=>'sr_legal_identity','type'=>'select','choices'=>['solo'=>esc_html__('وکیل مستقل','sedrazavi-legal-theme'),'firm'=>esc_html__('مؤسسه / دفتر چندوکیله','sedrazavi-legal-theme')]]);
    foreach ($fields as $id => $field) {
        $sanitize = ('sr_legal_hero_title' === $id) ? 'wp_kses_post' : (('sr_legal_consult_url' === $id) ? 'esc_url_raw' : 'sanitize_text_field');
        $wp_customize->add_setting($id, ['default'=>$field[1], 'sanitize_callback'=>$sanitize]);
        $wp_customize->add_control($id, ['label'=>$field[0], 'section'=>'sr_legal_identity', 'type'=>'text']);
    }
}
add_action('customize_register', 'sr_legal_customizer');

/**
 * Elementor remains optional. Render only pages actually authored with Elementor.
 */
function sedrazavi_standalone_vertical_slug() { return 'sedrazavi-legal-theme'; }
function sedrazavi_standalone_try_render_elementor($fallback_template_slug = '') {
    if (!did_action('elementor/loaded') || !class_exists('\\Elementor\\Plugin')) { return false; }
    $page_id = (int) get_queried_object_id();
    $mode = $page_id ? get_post_meta($page_id, '_elementor_edit_mode', true) : '';
    $data = $page_id ? get_post_meta($page_id, '_elementor_data', true) : '';
    if ($mode === 'builder' && !empty($data)) {
        while (have_posts()) { the_post(); the_content(); }
        return true;
    }
    if (!$fallback_template_slug || ($page_id && function_exists('has_blocks') && has_blocks((string)get_post_field('post_content', $page_id)))) { return false; }
    $templates = get_posts([
        'post_type'=>'elementor_library','post_status'=>'publish','posts_per_page'=>1,
        'meta_key'=>'_uas_template_slug','meta_value'=>sanitize_key($fallback_template_slug),
    ]);
    if (!$templates || !isset(\Elementor\Plugin::$instance->frontend)) { return false; }
    echo \Elementor\Plugin::$instance->frontend->get_builder_content_for_display((int)$templates[0]->ID);
    return true;
}

add_action('after_switch_theme', function() {
    update_option('sedrazavi_active_archetype', 'legal-firm');
});
