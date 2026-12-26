<?php
/** Main fallback template. @package SedRazavi_Legal */
if (!defined('ABSPATH')) { exit; }
get_header();
if (is_front_page() || is_home()) {
    if (!sedrazavi_standalone_try_render_elementor('template-home-saas-master')) {
        get_template_part('template-parts/front-page');
    }
} else {
    ?><main id="primary" class="sr-content"><?php if (have_posts()) : while (have_posts()) : the_post(); ?>
    <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>><header><h1><?php the_title(); ?></h1></header><div class="entry-content"><?php the_content(); ?></div></article>
    <?php endwhile; the_posts_pagination(); else : ?><p><?php esc_html_e('محتوایی برای نمایش وجود ندارد.', 'sedrazavi-legal-theme'); ?></p><?php endif; ?></main><?php
}
get_footer();
