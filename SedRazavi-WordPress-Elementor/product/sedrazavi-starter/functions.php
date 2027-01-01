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
    wp_enqueue_style('sedrazavi-starter', get_stylesheet_uri(), array(), '0.1.0');
}
add_action('wp_enqueue_scripts','sedrazavi_starter_assets');
