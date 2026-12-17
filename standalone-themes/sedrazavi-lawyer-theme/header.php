<!doctype html>
<html <?php language_attributes(); ?> dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class('sr-standalone-theme'); ?>>
<?php wp_body_open(); ?>
<a class="sr-skip-link" href="#primary"><?php esc_html_e('پرش به محتوای اصلی', 'sedrazavi-lawyer-theme'); ?></a>
<?php if (!(function_exists('elementor_theme_do_location') && elementor_theme_do_location('header'))) : ?>
<header id="masthead" class="site-header">
 <div class="sr-container sr-header-inner">
  <div class="site-branding">
   <?php if (has_custom_logo()) { the_custom_logo(); } else { ?>
    <span class="sr-brand-mark" aria-hidden="true">S</span>
    <a class="site-logo" href="<?php echo esc_url(home_url('/')); ?>"><?php bloginfo('name'); ?></a>
   <?php } ?>
  </div>
  <nav class="sr-main-nav" id="sr-primary-navigation" aria-label="<?php esc_attr_e('ناوبری اصلی', 'sedrazavi-lawyer-theme'); ?>">
   <?php wp_nav_menu(['theme_location'=>'primary','container'=>false,'fallback_cb'=>function(){ echo '<ul><li><a href="'.esc_url(home_url('/')).'">'.esc_html__('صفحه اصلی','sedrazavi-lawyer-theme').'</a></li></ul>'; }]); ?>
  </nav>
  <div class="sr-header-actions">
   <a class="sr-button" href="<?php echo esc_url(home_url('/contact/')); ?>"><?php esc_html_e('درخواست مشاوره', 'sedrazavi-lawyer-theme'); ?></a>
   <button class="sr-mobile-toggle" type="button" aria-controls="sr-primary-navigation" aria-expanded="false"><span aria-hidden="true">☰</span><span class="screen-reader-text"><?php esc_html_e('باز کردن منو', 'sedrazavi-lawyer-theme'); ?></span></button>
  </div>
 </div>
</header>
<?php endif; ?>
