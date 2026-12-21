<?php
get_header();
?>
<main id="primary" class="site-main">
<?php if (function_exists('elementor_theme_do_location') && elementor_theme_do_location('archive')) : ?>
<?php else : ?>
    <header class="sr-page-header"><div class="sr-container"><h1><?php the_archive_title(); ?></h1><?php the_archive_description(); ?></div></header>
    <section class="sr-content"><div class="sr-container">
        <div class="sr-post-list">
        <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
            <article <?php post_class('sr-post-card'); ?>>
                <?php if (has_post_thumbnail()) : ?><a href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1"><?php the_post_thumbnail('medium_large'); ?></a><?php endif; ?>
                <div class="sr-post-card__body"><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><?php the_excerpt(); ?></div>
            </article>
        <?php endwhile; else : ?>
            <p class="sr-notice"><?php esc_html_e('مطلبی یافت نشد.', 'sedrazavi-lawyer-theme'); ?></p>
        <?php endif; ?>
        </div>
        <nav class="sr-pagination" aria-label="<?php esc_attr_e('صفحه‌بندی مطالب', 'sedrazavi-lawyer-theme'); ?>"><?php the_posts_pagination(); ?></nav>
    </div></section>
<?php endif; ?>
</main>
<?php get_footer(); ?>
