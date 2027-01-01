<!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="sr-header">
  <div class="sr-shell sr-header-inner">
    <a class="sr-brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?>">
      <?php if (has_custom_logo()) { the_custom_logo(); } else { ?>
        <span class="sr-brand-mark" aria-hidden="true">S</span><span><?php bloginfo('name'); ?></span>
      <?php } ?>
    </a>
    <nav class="sr-nav" aria-label="منوی اصلی"><?php wp_nav_menu(array('theme_location'=>'primary','container'=>false,'fallback_cb'=>false)); ?></nav>
    <button class="sr-menu-toggle sr-button sr-button-ghost" type="button" aria-expanded="false" aria-controls="sr-mobile-menu" data-sedr-menu-trigger>منو</button>
  </div>
  <div id="sr-mobile-menu" class="sr-mobile-menu sr-shell" hidden>
    <?php wp_nav_menu(array('theme_location'=>'primary','container'=>false,'fallback_cb'=>false)); ?>
  </div>
</header>
