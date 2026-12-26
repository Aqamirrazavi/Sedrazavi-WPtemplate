<?php
/** Dedicated legal firm homepage. @package SedRazavi_Legal */
if (!defined('ABSPATH')) { exit; }
get_header();
if (!sedrazavi_standalone_try_render_elementor('template-home-saas-master')) {
    get_template_part('template-parts/front-page');
}
get_footer();
