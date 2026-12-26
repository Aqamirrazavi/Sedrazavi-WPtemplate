<?php
/** Single article template. @package SedRazavi_Legal */
if (!defined('ABSPATH')) { exit; }
get_header();
?><main id="primary" class="sr-content">
<?php while (have_posts()) : the_post(); ?>
<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>><header><h1><?php the_title(); ?></h1><p class="sr-entry-meta"><?php echo esc_html(get_the_date()); ?></p></header><div class="entry-content"><?php the_content(); ?></div><?php the_post_navigation(); ?></article>
<?php endwhile; ?>
</main><?php get_footer(); ?>
