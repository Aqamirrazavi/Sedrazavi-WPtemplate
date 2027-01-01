<?php get_header(); ?>
<main class="sr-section"><div class="sr-shell">
<?php if (have_posts()) : while (have_posts()) : the_post(); ?>
<article <?php post_class(); ?>><h1><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h1><?php the_excerpt(); ?></article>
<?php endwhile; the_posts_pagination(); else : ?>
<p>محتوایی برای نمایش وجود ندارد.</p>
<?php endif; ?>
</div></main>
<?php get_footer(); ?>
