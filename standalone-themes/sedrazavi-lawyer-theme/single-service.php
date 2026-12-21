<?php
/**
 * Single public legal service template. Never used for private case records.
 */
get_header();
?>
<main id="primary" class="site-main">
<?php if (function_exists('elementor_theme_do_location') && elementor_theme_do_location('single')) : ?>
<?php else : ?>
    <?php while (have_posts()) : the_post(); ?>
        <header class="sr-page-header"><div class="sr-container">
            <div class="sr-breadcrumbs"><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('خانه', 'sedrazavi-lawyer-theme'); ?></a> / <a href="<?php echo esc_url(get_post_type_archive_link('service')); ?>"><?php esc_html_e('خدمات حقوقی', 'sedrazavi-lawyer-theme'); ?></a></div>
            <h1><?php the_title(); ?></h1>
        </div></header>
        <section class="sr-content"><div class="sr-container">
            <article <?php post_class('sr-content-inner'); ?>>
                <?php if (has_post_thumbnail()) : ?><div class="sr-service-image"><?php the_post_thumbnail('large'); ?></div><?php endif; ?>
                <div class="entry-content"><?php the_content(); ?></div>
                <p><a class="sr-button" href="<?php echo esc_url(home_url('/contact/')); ?>"><?php esc_html_e('درخواست مشاوره درباره این خدمت', 'sedrazavi-lawyer-theme'); ?></a></p>
            </article>
        </div></section>
    <?php endwhile; ?>
<?php endif; ?>
</main>
<?php get_footer(); ?>
