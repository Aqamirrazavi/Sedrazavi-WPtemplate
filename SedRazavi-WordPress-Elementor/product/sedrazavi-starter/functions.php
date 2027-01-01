<?php
if (!defined('ABSPATH')) { exit; }
function sedrazavi_starter_setup() {
    load_theme_textdomain('sedrazavi-starter', get_template_directory().'/languages');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo', array('height'=>80,'width'=>260,'flex-height'=>true,'flex-width'=>true));
    add_theme_support('html5', array('search-form','comment-form','comment-list','gallery','caption','style','script'));
    register_nav_menus(array('primary'=>'منوی اصلی','footer'=>'منوی پایین سایت'));
}
add_action('after_setup_theme','sedrazavi_starter_setup');
function sedrazavi_starter_assets() {
    wp_enqueue_style('sedrazavi-design-tokens', get_template_directory_uri().'/assets/css/design-tokens.css', array(), '0.2.0');
    wp_enqueue_style('sedrazavi-starter', get_stylesheet_uri(), array('sedrazavi-design-tokens'), '0.2.0');
    wp_enqueue_script('sedrazavi-starter', get_template_directory_uri().'/assets/js/theme.js', array(), '0.2.0', true);
}
add_action('wp_enqueue_scripts','sedrazavi_starter_assets');

class SedRazavi_Mega_Menu_Walker extends Walker_Nav_Menu {
    public function start_lvl(&$output, $depth = 0, $args = null) {
        $classes = $depth === 0 ? 'sub-menu sr-mega-panel' : 'sub-menu';
        $output .= '<ul class="'.esc_attr($classes).'">';
    }
    public function start_el(&$output, $item, $depth = 0, $args = null, $id = 0) {
        $classes = empty($item->classes) ? array() : (array) $item->classes;
        $has_children = in_array('menu-item-has-children', $classes, true);
        $class_names = trim(implode(' ', array_map('sanitize_html_class', $classes)));
        $output .= '<li class="'.esc_attr($class_names).'">';
        $attributes = ' href="'.esc_url($item->url).'"';
        if ($has_children && $depth === 0) { $attributes .= ' aria-haspopup="true"'; }
        $output .= '<a'.$attributes.'>'.esc_html($item->title).'</a>';
    }
    public function end_el(&$output, $item, $depth = 0, $args = null) { $output .= '</li>'; }
}
