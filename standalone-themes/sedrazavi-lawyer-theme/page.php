<?php get_header(); ?>
<main id="primary" class="site-main">
<?php while(have_posts()): the_post(); ?>
<header class="sr-page-header"><div class="sr-container"><div class="sr-breadcrumbs"><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('خانه','sedrazavi-lawyer-theme'); ?></a> / <?php the_title(); ?></div><h1><?php the_title(); ?></h1></div></header>
<section class="sr-content"><div class="sr-container"><article <?php post_class('sr-content-inner'); ?>>
<?php if (function_exists('sedrazavi_standalone_try_render_elementor') && get_post_meta(get_the_ID(), '_elementor_edit_mode', true)==='builder') { the_content(); } else { the_content(); } ?>
</article></div></section>
<?php endwhile; ?>
</main>
<?php get_footer(); ?>
