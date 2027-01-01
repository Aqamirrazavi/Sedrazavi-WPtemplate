<?php get_header(); ?>
<main>
  <section class="sr-hero"><div class="sr-shell sr-hero-content">
    <span class="sr-kicker">Luxury Cyber Editorial</span>
    <h1><?php echo esc_html(get_bloginfo('name')); ?></h1>
    <p><?php echo esc_html(get_bloginfo('description') ?: 'تجربه‌ای متفاوت، دقیق و آینده‌نگر در دنیای دیجیتال.'); ?></p>
    <div class="sr-actions"><a class="sr-button" href="<?php echo esc_url(home_url('/contact')); ?>">شروع گفتگو <span aria-hidden="true">↗</span></a><a class="sr-button sr-button-ghost" href="<?php echo esc_url(home_url('/services')); ?>">دیدن خدمات</a></div>
  </div></section>
  <section class="sr-section"><div class="sr-shell"><div class="sr-section-head"><span class="sr-kicker">What we do</span><h2>خدمات و توانمندی‌ها</h2><p>محتوای این بخش را از طریق Elementor یا بلوک‌های وردپرس قابل ویرایش نگه دار.</p></div><?php if (shortcode_exists('sedrazavi_services')) { echo do_shortcode('[sedrazavi_services limit="3"]'); } ?></div></section>
  <section class="sr-section"><div class="sr-shell"><div class="sr-section-head"><span class="sr-kicker">Selected work</span><h2>نمونه‌کارهای منتخب</h2></div><?php if (shortcode_exists('sedrazavi_portfolio')) { echo do_shortcode('[sedrazavi_portfolio limit="3"]'); } ?></div></section>
  <section class="sr-section"><div class="sr-shell"><?php while (have_posts()) { the_post(); the_content(); } ?></div></section>
</main>
<?php get_footer(); ?>
