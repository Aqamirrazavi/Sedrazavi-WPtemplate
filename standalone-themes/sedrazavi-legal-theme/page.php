<?php
/** Standard content page template. @package SedRazavi_Legal */
if (!defined('ABSPATH')) { exit; }
get_header();
$rendered_by_elementor = function_exists('sedrazavi_standalone_try_render_elementor') && sedrazavi_standalone_try_render_elementor('');
if (!$rendered_by_elementor) :
?><main id="primary" class="sr-content">
<?php if (have_posts()) : while (have_posts()) : the_post(); ?>
<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>><header><h1><?php the_title(); ?></h1></header><div class="entry-content"><?php the_content(); ?></div></article>
<?php endwhile; the_posts_pagination(); endif; ?>
</main><?php
endif;
get_footer();
