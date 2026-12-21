<?php
get_header();
?>
<main id="primary" class="site-main">
<?php if (function_exists('elementor_theme_do_location') && elementor_theme_do_location('single')) : ?>
<?php else : ?>
    <?php while (have_posts()) : the_post(); ?>
        <header class="sr-page-header"><div class="sr-container"><div class="sr-breadcrumbs"><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('خانه', 'sedrazavi-lawyer-theme'); ?></a> / <?php esc_html_e('مطالب', 'sedrazavi-lawyer-theme'); ?></div><h1><?php the_title(); ?></h1></div></header>
        <section class="sr-content"><div class="sr-container"><article <?php post_class('sr-content-inner'); ?>>
            <?php if (has_post_thumbnail()) { the_post_thumbnail('large'); } ?>
            <div class="entry-content"><?php the_content(); ?></div>
            <?php wp_link_pages(['before' => '<nav class="page-links">' . esc_html__('صفحات:', 'sedrazavi-lawyer-theme'), 'after' => '</nav>']); ?>
        </article></div></section>
    <?php endwhile; ?>
<?php endif; ?>
</main>
<?php get_footer(); ?>
