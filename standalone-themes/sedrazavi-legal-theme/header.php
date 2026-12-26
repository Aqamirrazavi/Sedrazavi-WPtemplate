<!doctype html>
<html <?php language_attributes(); ?> dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class('sr-standalone-theme'); ?>>
<?php wp_body_open(); ?>
<a class="sr-skip-link" href="#primary"><?php esc_html_e('پرش به محتوای اصلی', 'sedrazavi-legal-theme'); ?></a>
<?php if (!(function_exists('elementor_theme_do_location') && elementor_theme_do_location('header'))) : ?>
<header class="sr-site-header" id="masthead"><div class="sr-container sr-header-inner">
<a class="sr-brand" href="<?php echo esc_url(home_url('/')); ?>" rel="home">
<span class="sr-brand-mark" aria-hidden="true">§</span><span><span class="sr-brand-name"><?php echo esc_html(get_theme_mod('sr_legal_brand_name',get_bloginfo('name')) ?: get_bloginfo('name')); ?></span><span class="sr-brand-caption"><?php echo esc_html(get_theme_mod('sr_legal_operating_mode','solo')==='firm'?'مؤسسه حقوقی و وکالت':(get_theme_mod('sr_legal_attorney_name','')?:'وکیل پایه‌یک دادگستری')); ?></span></span>
</a>
<nav class="sr-primary-nav" aria-label="<?php esc_attr_e('ناوبری اصلی', 'sedrazavi-legal-theme'); ?>">
<?php if (has_nav_menu('primary')) { wp_nav_menu(['theme_location'=>'primary','container'=>false,'items_wrap'=>'<ul class="sr-nav-list">%3$s</ul>','fallback_cb'=>false]); } else { ?>
<a href="<?php echo esc_url(home_url('/#legal-services')); ?>">حوزه‌های فعالیت</a><a href="<?php echo esc_url(home_url('/#about')); ?>">درباره ما</a><a href="<?php echo esc_url(home_url('/#process')); ?>">فرایند همکاری</a>
<?php } ?>
</nav>
<a class="sr-header-cta" href="<?php echo esc_url(get_theme_mod('sr_legal_consult_url', home_url('/contact/'))); ?>">درخواست مشاوره</a>
</div></header>
<?php endif; ?>
