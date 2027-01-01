<?php
/** Single legal service template. @package SedRazavi_Legal */
if (!defined('ABSPATH')) { exit; }
get_header();
$elementor_rendered = function_exists('sedrazavi_standalone_try_render_elementor') && sedrazavi_standalone_try_render_elementor('');
if (!$elementor_rendered) :
while (have_posts()) : the_post();
$terms = get_the_terms(get_the_ID(), 'sr_legal_expertise');
$consult = get_theme_mod('sr_legal_consult_url', home_url('/contact/'));
?>
<main id="primary" class="sr-legal-service-page">
 <section class="sr-service-hero"><div class="sr-container">
  <nav class="sr-breadcrumb" aria-label="<?php esc_attr_e('مسیر صفحه','sedrazavi-legal-theme'); ?>"><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('خانه','sedrazavi-legal-theme'); ?></a><span aria-hidden="true">/</span><a href="<?php echo esc_url(get_post_type_archive_link('sr_legal_service')); ?>"><?php esc_html_e('خدمات حقوقی','sedrazavi-legal-theme'); ?></a></nav>
  <?php if ($terms && !is_wp_error($terms)) : ?><div class="sr-term-pills"><?php foreach ($terms as $term) : ?><a href="<?php echo esc_url(get_term_link($term)); ?>"><?php echo esc_html($term->name); ?></a><?php endforeach; ?></div><?php endif; ?>
  <h1><?php the_title(); ?></h1>
  <?php if (has_excerpt()) : ?><p><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
  <a class="sr-button sr-button--gold" href="<?php echo esc_url($consult); ?>"><?php esc_html_e('درخواست بررسی موضوع','sedrazavi-legal-theme'); ?></a>
 </div></section>
 <div class="sr-container sr-service-body"><article <?php post_class('sr-service-content'); ?>><div class="entry-content"><?php the_content(); ?></div></article>
 <aside class="sr-service-aside"><span class="sr-eyebrow"><?php esc_html_e('گام بعدی','sedrazavi-legal-theme'); ?></span><h2><?php esc_html_e('برای ارزیابی دقیق شرایط پرونده، مشاوره تخصصی دریافت کنید.','sedrazavi-legal-theme'); ?></h2><p><?php esc_html_e('امکان اقدام و نتیجه به اسناد، جزئیات و مقررات قابل اعمال بستگی دارد.','sedrazavi-legal-theme'); ?></p><a class="sr-button" href="<?php echo esc_url($consult); ?>"><?php esc_html_e('ثبت درخواست مشاوره','sedrazavi-legal-theme'); ?></a></aside></div>
</main>
<?php endwhile; endif; get_footer(); ?>
