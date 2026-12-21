<?php
/**
 * Generic index fallback for the standalone legal practice theme.
 *
 * The front page is rendered by front-page.php. This file must remain a
 * predictable WordPress loop fallback and must never request a corporate kit.
 *
 * @package SedRazavi_Lawyer_Theme
 */
get_header();
?>
<main id="primary" class="site-main">
    <section class="sr-content">
        <div class="sr-container">
            <?php if (have_posts()) : ?>
                <?php while (have_posts()) : the_post(); ?>
                    <article id="post-<?php the_ID(); ?>" <?php post_class('sr-content-inner'); ?>>
                        <header class="sr-page-header">
                            <h1><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h1>
                        </header>
                        <div class="entry-content"><?php the_excerpt(); ?></div>
                        <p><a class="sr-button" href="<?php the_permalink(); ?>"><?php esc_html_e('ادامه مطلب', 'sedrazavi-lawyer-theme'); ?></a></p>
                    </article>
                <?php endwhile; ?>
                <nav class="sr-pagination" aria-label="<?php esc_attr_e('صفحه‌بندی مطالب', 'sedrazavi-lawyer-theme'); ?>">
                    <?php the_posts_pagination(); ?>
                </nav>
            <?php else : ?>
                <p class="sr-notice"><?php esc_html_e('محتوایی برای نمایش وجود ندارد.', 'sedrazavi-lawyer-theme'); ?></p>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php get_footer(); ?>
