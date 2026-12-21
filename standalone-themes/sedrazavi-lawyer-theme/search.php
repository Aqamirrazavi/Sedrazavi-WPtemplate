<?php
get_header();
?>
<main id="primary" class="site-main">
    <header class="sr-page-header"><div class="sr-container">
        <h1><?php printf(esc_html__('نتایج جست‌وجو برای: %s', 'sedrazavi-lawyer-theme'), esc_html(get_search_query())); ?></h1>
    </div></header>
    <section class="sr-content"><div class="sr-container">
        <?php if (have_posts()) : ?>
            <div class="sr-post-list">
                <?php while (have_posts()) : the_post(); ?>
                    <article <?php post_class('sr-post-card'); ?>>
                        <?php if (has_post_thumbnail()) : ?><a href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1"><?php the_post_thumbnail('medium_large'); ?></a><?php endif; ?>
                        <div class="sr-post-card__body"><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><?php the_excerpt(); ?></div>
                    </article>
                <?php endwhile; ?>
            </div>
            <nav class="sr-pagination" aria-label="<?php esc_attr_e('صفحه‌بندی نتایج', 'sedrazavi-lawyer-theme'); ?>"><?php the_posts_pagination(); ?></nav>
        <?php else : ?>
            <p class="sr-notice"><?php esc_html_e('نتیجه‌ای پیدا نشد. عبارت دیگری را جست‌وجو کنید.', 'sedrazavi-lawyer-theme'); ?></p>
            <?php get_search_form(); ?>
        <?php endif; ?>
    </div></section>
</main>
<?php get_footer(); ?>
