<?php
/**
 * Accessible legal-practice homepage.
 *
 * Public service cards are loaded from the optional legal service post type.
 * A small native fallback keeps the theme useful before the companion plugins
 * are installed. Elementor-authored front pages remain editable in Elementor.
 */
get_header();
$service_posts = post_type_exists('service') ? get_posts([
    'post_type' => 'service',
    'post_status' => 'publish',
    'posts_per_page' => 6,
    'orderby' => ['menu_order' => 'ASC', 'date' => 'DESC'],
]) : [];
$services = [
    ['⚖', 'مشاوره و دعاوی حقوقی', 'بررسی مسئله، ارزیابی مسیرهای قانونی و همراهی در تصمیم‌گیری آگاهانه.'],
    ['⌂', 'امور ملکی و قراردادها', 'تنظیم، بازبینی و بررسی اختلافات قراردادی و معاملات ملکی.'],
    ['§', 'دعاوی خانواده', 'ارائه راهکار حقوقی متناسب با شرایط و مستندات هر پرونده.'],
    ['▤', 'امور شرکت‌ها و کسب‌وکار', 'پشتیبانی حقوقی کسب‌وکارها، قراردادهای تجاری و اختلافات شرکتی.'],
    ['◇', 'داوری و حل اختلاف', 'بررسی امکان حل‌وفصل اختلاف از مسیر مذاکره و داوری.'],
    ['✦', 'پیگیری و پشتیبانی پرونده', 'اطلاع‌رسانی منظم و پیگیری مراحل در چارچوب توافق و مقررات.'],
];
?>
<main id="primary" class="site-main">
<?php if (function_exists('sedrazavi_standalone_try_render_elementor') && sedrazavi_standalone_try_render_elementor('template-home-lawyer')) : ?>
<?php else : ?>
<section class="sr-hero"><div class="sr-container">
 <span class="sr-eyebrow"><?php esc_html_e('دفتر خدمات و مشاوره حقوقی', 'sedrazavi-lawyer-theme'); ?></span>
 <h1><?php echo esc_html(get_theme_mod('sr_hero_title', 'همراه مطمئن شما در مسیر پیچیده مسائل حقوقی')); ?></h1>
 <p><?php echo esc_html(get_theme_mod('sr_hero_description', 'با بررسی دقیق مستندات، شناخت مسیرهای قانونی و ارتباط شفاف، برای انتخاب آگاهانه در کنار شما هستیم.')); ?></p>
 <div class="sr-hero-actions"><a class="sr-button" href="<?php echo esc_url(home_url('/contact/')); ?>"><?php esc_html_e('درخواست جلسه مشاوره', 'sedrazavi-lawyer-theme'); ?></a><a class="sr-button sr-button--outline" href="<?php echo esc_url(home_url('/services/')); ?>"><?php esc_html_e('آشنایی با خدمات', 'sedrazavi-lawyer-theme'); ?></a></div>
</div></section>
<section class="sr-section"><div class="sr-container">
 <div class="sr-section-head"><span class="sr-eyebrow"><?php esc_html_e('حوزه‌های تخصصی', 'sedrazavi-lawyer-theme'); ?></span><h2><?php esc_html_e('خدمات حقوقی متناسب با نیاز شما', 'sedrazavi-lawyer-theme'); ?></h2><p><?php esc_html_e('هر موضوع پس از دریافت اطلاعات اولیه و بررسی شرایط، در مسیر متناسب با قوانین و مستندات آن پیگیری می‌شود.', 'sedrazavi-lawyer-theme'); ?></p></div>
 <div class="sr-grid">
 <?php if ($service_posts) : foreach ($service_posts as $service_post) : ?>
  <article class="sr-card">
   <?php if (has_post_thumbnail($service_post->ID)) : ?><a class="sr-service-card-image" href="<?php echo esc_url(get_permalink($service_post)); ?>" tabindex="-1" aria-hidden="true"><?php echo get_the_post_thumbnail($service_post->ID, 'medium_large'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a><?php endif; ?>
   <h3><?php echo esc_html(get_the_title($service_post)); ?></h3>
   <p><?php echo esc_html(wp_trim_words(get_the_excerpt($service_post), 26)); ?></p>
   <a class="sr-card-link" href="<?php echo esc_url(get_permalink($service_post)); ?>"><?php esc_html_e('جزئیات خدمت', 'sedrazavi-lawyer-theme'); ?> ←</a>
  </article>
 <?php endforeach; else : foreach ($services as $service) : ?>
  <article class="sr-card"><div class="sr-card-icon" aria-hidden="true"><?php echo esc_html($service[0]); ?></div><h3><?php echo esc_html($service[1]); ?></h3><p><?php echo esc_html($service[2]); ?></p><a class="sr-card-link" href="<?php echo esc_url(home_url('/services/')); ?>"><?php esc_html_e('جزئیات خدمات', 'sedrazavi-lawyer-theme'); ?> ←</a></article>
 <?php endforeach; endif; ?>
 </div>
</div></section>
<section class="sr-section sr-section--soft"><div class="sr-container">
 <div class="sr-section-head"><span class="sr-eyebrow"><?php esc_html_e('رویکرد حرفه‌ای', 'sedrazavi-lawyer-theme'); ?></span><h2><?php esc_html_e('شفافیت، محرمانگی و پیگیری مسئولانه', 'sedrazavi-lawyer-theme'); ?></h2><p><?php esc_html_e('از نخستین گفت‌وگو تا ارائه گزارش از روند کار، ارتباط روشن و حفاظت از اطلاعات اصل اساسی همکاری است.', 'sedrazavi-lawyer-theme'); ?></p></div>
 <div class="sr-grid"><article class="sr-card"><h3>بررسی مستندات</h3><p>تصمیم‌گیری بر پایه اطلاعات و اسناد در دسترس و تشریح محدودیت‌ها و گزینه‌ها.</p></article><article class="sr-card"><h3>ارتباط شفاف</h3><p>تعیین دامنه خدمات، مراحل کار و انتظارات پیش از شروع همکاری.</p></article><article class="sr-card"><h3>محرمانگی اطلاعات</h3><p>دسترسی به اطلاعات پرونده صرفاً در چهارچوب مجوزها و الزامات حرفه‌ای.</p></article></div>
</div></section>
<section class="sr-section"><div class="sr-container"><div class="sr-cta"><div><h2><?php esc_html_e('برای بررسی موضوع حقوقی خود آماده‌اید؟', 'sedrazavi-lawyer-theme'); ?></h2><p><?php esc_html_e('برای هماهنگی جلسه و بررسی اولیه، درخواست خود را ثبت کنید.', 'sedrazavi-lawyer-theme'); ?></p></div><a class="sr-button" href="<?php echo esc_url(home_url('/contact/')); ?>"><?php esc_html_e('ارتباط با دفتر', 'sedrazavi-lawyer-theme'); ?></a></div></div></section>
<?php endif; ?>
</main>
<?php get_footer(); ?>
