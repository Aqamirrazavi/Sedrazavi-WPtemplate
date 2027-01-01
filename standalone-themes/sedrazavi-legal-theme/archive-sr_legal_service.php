<?php
/** Legal services archive. @package SedRazavi_Legal */
if (!defined('ABSPATH')) { exit; }
get_header();
$consult = get_theme_mod('sr_legal_consult_url', home_url('/contact/'));
?>
<main id="primary" class="sr-legal-archive"><section class="sr-archive-hero"><div class="sr-container"><span class="sr-eyebrow"><?php esc_html_e('خدمات دفتر','sedrazavi-legal-theme'); ?></span><h1><?php post_type_archive_title(); ?></h1><p><?php esc_html_e('حوزه‌های خدماتی بر اساس ماهیت مسئله و نیاز حقوقی شما دسته‌بندی شده‌اند.','sedrazavi-legal-theme'); ?></p></div></section>
<div class="sr-container sr-archive-content">
<?php if (have_posts()) : ?><div class="sr-services-grid"><?php while (have_posts()) : the_post(); ?><article class="sr-service-card"><?php if (has_post_thumbnail()) : ?><a class="sr-archive-thumb" href="<?php the_permalink(); ?>"><?php the_post_thumbnail('sr-legal-card',['loading'=>'lazy']); ?></a><?php endif; ?><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><p><?php echo esc_html(wp_trim_words(get_the_excerpt(),24)); ?></p><a class="sr-text-link" href="<?php the_permalink(); ?>"><?php esc_html_e('مشاهده جزئیات','sedrazavi-legal-theme'); ?> <span aria-hidden="true">←</span></a></article><?php endwhile; ?></div><?php the_posts_pagination(); ?>
<?php else : ?><div class="sr-portal-card sr-portal-empty"><h2><?php esc_html_e('هنوز خدمتی ثبت نشده است','sedrazavi-legal-theme'); ?></h2><p><?php esc_html_e('برای دریافت راهنمایی درباره موضوع خود، درخواست مشاوره ثبت کنید.','sedrazavi-legal-theme'); ?></p><a class="sr-button" href="<?php echo esc_url($consult); ?>"><?php esc_html_e('درخواست مشاوره','sedrazavi-legal-theme'); ?></a></div><?php endif; ?>
</div></main>
<?php get_footer(); ?>
