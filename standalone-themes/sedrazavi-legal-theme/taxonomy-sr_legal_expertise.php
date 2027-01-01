<?php
/** Dynamic legal expertise landing page. @package SedRazavi_Legal */
if (!defined('ABSPATH')) { exit; }
get_header();
$term = get_queried_object();
$consult = get_theme_mod('sr_legal_consult_url', home_url('/contact/'));
?>
<main id="primary" class="sr-legal-expertise-page"><section class="sr-archive-hero"><div class="sr-container"><nav class="sr-breadcrumb" aria-label="<?php esc_attr_e('مسیر صفحه','sedrazavi-legal-theme'); ?>"><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('خانه','sedrazavi-legal-theme'); ?></a><span aria-hidden="true">/</span><a href="<?php echo esc_url(get_post_type_archive_link('sr_legal_service')); ?>"><?php esc_html_e('خدمات حقوقی','sedrazavi-legal-theme'); ?></a></nav><span class="sr-eyebrow"><?php esc_html_e('حوزه تخصصی','sedrazavi-legal-theme'); ?></span><h1><?php echo esc_html(single_term_title('',false)); ?></h1><?php if (!empty($term->description)) : ?><p><?php echo esc_html(wp_strip_all_tags(term_description($term))); ?></p><?php endif; ?><a class="sr-button sr-button--gold" href="<?php echo esc_url($consult); ?>"><?php esc_html_e('درخواست مشاوره در این حوزه','sedrazavi-legal-theme'); ?></a></div></section>
<section class="sr-container sr-archive-content"><header class="sr-section-head"><h2><?php esc_html_e('خدمات مرتبط','sedrazavi-legal-theme'); ?></h2></header>
<?php if (have_posts()) : ?><div class="sr-services-grid"><?php while (have_posts()) : the_post(); ?><article class="sr-service-card"><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><p><?php echo esc_html(wp_trim_words(get_the_excerpt(),24)); ?></p><a class="sr-text-link" href="<?php the_permalink(); ?>"><?php esc_html_e('جزئیات خدمت','sedrazavi-legal-theme'); ?> <span aria-hidden="true">←</span></a></article><?php endwhile; ?></div><?php the_posts_pagination(); ?><?php else : ?><p><?php esc_html_e('در این حوزه هنوز خدمتی منتشر نشده است.','sedrazavi-legal-theme'); ?></p><?php endif; ?>
</section></main>
<?php get_footer(); ?>
