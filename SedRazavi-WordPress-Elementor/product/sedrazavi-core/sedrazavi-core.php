<?php
/**
 * Plugin Name: SedRazavi Core
 * Description: Core content types, design settings and lightweight UI helpers for the SedRazavi design system.
 * Version: 0.1.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: SedRazavi
 * Text Domain: sedrazavi-core
 */
if (!defined('ABSPATH')) { exit; }

define('SEDR_CORE_VERSION', '0.1.0');
define('SEDR_CORE_PATH', plugin_dir_path(__FILE__));
define('SEDR_CORE_URL', plugin_dir_url(__FILE__));

final class SedRazavi_Core {
    private static $instance = null;
    public static function instance() {
        if (null === self::$instance) { self::$instance = new self(); }
        return self::$instance;
    }
    private function __construct() {
        add_action('init', array($this, 'register_content_types'));
        add_action('admin_menu', array($this, 'register_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
        add_shortcode('sedrazavi_services', array($this, 'services_shortcode'));
        add_shortcode('sedrazavi_portfolio', array($this, 'portfolio_shortcode'));
        register_activation_hook(__FILE__, array($this, 'activate'));
    }
    public function activate() {
        $this->register_content_types();
        flush_rewrite_rules();
    }
    public function register_content_types() {
        $types = array(
            'sedr_service' => array('خدمات', 'خدمت', 'services', 'dashicons-screenoptions'),
            'sedr_work' => array('نمونه‌کارها', 'نمونه‌کار', 'works', 'dashicons-portfolio'),
            'sedr_client' => array('مشتری‌ها', 'مشتری', 'clients', 'dashicons-groups'),
            'sedr_testimonial' => array('دیدگاه مشتریان', 'دیدگاه', 'testimonials', 'dashicons-format-quote'),
        );
        foreach ($types as $key => $data) {
            register_post_type($key, array(
                'labels' => array('name' => $data[0], 'singular_name' => $data[1], 'add_new_item' => 'افزودن '.$data[1], 'edit_item' => 'ویرایش '.$data[1]),
                'public' => true,
                'show_in_rest' => true,
                'menu_icon' => $data[3],
                'has_archive' => true,
                'rewrite' => array('slug' => $data[2]),
                'supports' => array('title', 'editor', 'thumbnail', 'excerpt', 'revisions'),
            ));
        }
    }
    public function register_admin_menu() {
        add_menu_page('SedRazavi Command Center', 'SedRazavi', 'manage_options', 'sedrazavi', array($this, 'dashboard_page'), 'dashicons-admin-customizer', 3);
        add_submenu_page('sedrazavi', 'تنظیمات طراحی', 'Design System', 'manage_options', 'sedrazavi-design', array($this, 'settings_page'));
    }
    public function register_settings() {
        register_setting('sedrazavi_design_group', 'sedrazavi_design', array($this, 'sanitize_settings'));
        add_settings_section('sedrazavi_palette', 'هویت بصری', function () {
            echo '<p>رنگ‌ها و حالت نمایش را از اینجا تنظیم کن. مقادیر پیش‌فرض مطابق Cyber Navy هستند.</p>';
        }, 'sedrazavi-design');
        $fields = array(
            'accent' => array('رنگ تأکیدی', '#35D7D0'),
            'accent2' => array('رنگ دوم', '#8CE9E2'),
            'surface' => array('پس‌زمینه اصلی', '#071522'),
            'surface2' => array('سطح کارت', '#102538'),
            'text' => array('رنگ متن', '#F4F8FA'),
        );
        foreach ($fields as $key => $field) {
            add_settings_field('sedrazavi_'.$key, $field[0], function () use ($key, $field) {
                $options = get_option('sedrazavi_design', array());
                $value = isset($options[$key]) ? $options[$key] : $field[1];
                printf('<input type="text" class="regular-text" name="sedrazavi_design[%1$s]" value="%2$s" pattern="#[0-9A-Fa-f]{6}" />', esc_attr($key), esc_attr($value));
            }, 'sedrazavi-design', 'sedrazavi_palette');
        }
    }
    public function sanitize_settings($input) {
        $clean = array();
        $keys = array('accent', 'accent2', 'surface', 'surface2', 'text');
        foreach ($keys as $key) {
            if (isset($input[$key])) {
                $value = sanitize_hex_color($input[$key]);
                if ($value) { $clean[$key] = $value; }
            }
        }
        return $clean;
    }
    public function dashboard_page() {
        if (!current_user_can('manage_options')) { return; }
        $types = array('sedr_service' => 'خدمات', 'sedr_work' => 'نمونه‌کارها', 'sedr_client' => 'مشتری‌ها', 'sedr_testimonial' => 'دیدگاه‌ها');
        echo '<div class="wrap sedr-admin"><h1>SedRazavi Command Center</h1><p>مرکز مدیریت محتوای سایت و سیستم طراحی.</p><div class="sedr-admin-grid">';
        foreach ($types as $type => $label) {
            $count = wp_count_posts($type);
            $published = isset($count->publish) ? (int) $count->publish : 0;
            $url = admin_url('edit.php?post_type='.$type);
            echo '<a class="sedr-admin-card" href="'.esc_url($url).'"><strong>'.esc_html($label).'</strong><span>'.esc_html($published).' مورد منتشرشده</span><em>مدیریت محتوا ←</em></a>';
        }
        echo '<a class="sedr-admin-card" href="'.esc_url(admin_url('admin.php?page=sedrazavi-design')).'"><strong>Design System</strong><span>رنگ‌ها و هویت بصری</span><em>تنظیمات ←</em></a>';
        echo '</div><p class="description">این نسخه‌ی اولیه است؛ مدیریت فرم‌ها، کاربران و گزارش‌ها در نسخه‌های بعدی اضافه می‌شود.</p></div>';
    }
    public function settings_page() {
        if (!current_user_can('manage_options')) { return; }
        echo '<div class="wrap"><h1>SedRazavi Design System</h1><form method="post" action="options.php">';
        settings_fields('sedrazavi_design_group');
        do_settings_sections('sedrazavi-design');
        submit_button('ذخیره تغییرات');
        echo '</form></div>';
    }
    public function enqueue_assets() {
        wp_enqueue_style('sedrazavi-core', SEDR_CORE_URL.'assets/css/sedrazavi-core.css', array(), SEDR_CORE_VERSION);
        $options = get_option('sedrazavi_design', array());
        $defaults = array('accent'=>'#35D7D0','accent2'=>'#8CE9E2','surface'=>'#071522','surface2'=>'#102538','text'=>'#F4F8FA');
        $colors = wp_parse_args($options, $defaults);
        $css = ':root{--sedr-accent:'.esc_attr($colors['accent']).';--sedr-accent-2:'.esc_attr($colors['accent2']).';--sedr-bg:'.esc_attr($colors['surface']).';--sedr-surface:'.esc_attr($colors['surface2']).';--sedr-text:'.esc_attr($colors['text']).';}';
        wp_add_inline_style('sedrazavi-core', $css);
        wp_enqueue_script('sedrazavi-core', SEDR_CORE_URL.'assets/js/sedrazavi-core.js', array(), SEDR_CORE_VERSION, true);
    }
    private function cards($type, $limit) {
        $query = new WP_Query(array('post_type'=>$type,'posts_per_page'=>absint($limit),'post_status'=>'publish'));
        if (!$query->have_posts()) { return '<p class="sedr-empty">هنوز محتوایی اضافه نشده است.</p>'; }
        ob_start();
        echo '<div class="sedr-card-grid">';
        while ($query->have_posts()) {
            $query->the_post();
            echo '<article class="sedr-card">';
            if (has_post_thumbnail()) { echo '<a class="sedr-card-media" href="'.esc_url(get_permalink()).'">'; the_post_thumbnail('large'); echo '</a>'; }
            echo '<div class="sedr-card-body"><h3><a href="'.esc_url(get_permalink()).'">'.esc_html(get_the_title()).'</a></h3>';
            echo '<p>'.esc_html(get_the_excerpt()).'</p><a class="sedr-card-link" href="'.esc_url(get_permalink()).'">بیشتر بدانید <span aria-hidden="true">↗</span></a></div></article>';
        }
        echo '</div>';
        wp_reset_postdata();
        return ob_get_clean();
    }
    public function services_shortcode($atts) {
        $atts = shortcode_atts(array('limit'=>6), $atts, 'sedrazavi_services');
        return $this->cards('sedr_service', $atts['limit']);
    }
    public function portfolio_shortcode($atts) {
        $atts = shortcode_atts(array('limit'=>6), $atts, 'sedrazavi_portfolio');
        return $this->cards('sedr_work', $atts['limit']);
    }
}
SedRazavi_Core::instance();
