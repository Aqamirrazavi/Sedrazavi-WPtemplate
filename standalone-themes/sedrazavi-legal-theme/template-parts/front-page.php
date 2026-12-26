<?php
/**
 * Minimal, conversion-focused legal firm homepage.
 *
 * @package SedRazavi_Legal
 */
if (!defined('ABSPATH')) { exit; }
$services = post_type_exists('sr_legal_service') ? get_posts([
    'post_type' => 'sr_legal_service',
    'post_status' => 'publish',
    'posts_per_page' => 6,
    'orderby' => 'menu_order date',
    'order' => 'ASC',
]) : [];
$phone = get_theme_mod('sr_legal_phone', '');
$attorney_name = get_theme_mod('sr_legal_attorney_name', '');
$license_number = get_theme_mod('sr_legal_license_number', '');
$bar_association = get_theme_mod('sr_legal_bar_association', '');
$consult_url = get_theme_mod('sr_legal_consult_url', home_url('/contact/'));
?>
<main id="primary">
<section class="sr-hero"><div class="sr-container sr-hero-grid">
<div><span class="sr-eyebrow"><?php echo esc_html(get_theme_mod('sr_legal_eyebrow', 'وکیل شما در مسیر تصمیم‌های مهم')); ?></span>
<h1><?php echo wp_kses_post(get_theme_mod('sr_legal_hero_title', 'دفاعی دقیق، راهبردی روشن، <em>اعتمادی ماندگار</em>')); ?></h1>
<p class="sr-hero-copy"><?php echo esc_html(get_theme_mod('sr_legal_hero_text', 'ارائه خدمات حقوقی و وکالتی با رویکردی مسئولانه، شفاف و مبتنی بر تحلیل دقیق پرونده؛ از مشاوره نخست تا پیگیری حرفه‌ای موضوع.')); ?></p>
<div class="sr-hero-actions"><a class="sr-button sr-button--gold" href="<?php echo esc_url($consult_url); ?>">درخواست مشاوره <span aria-hidden="true">←</span></a><a class="sr-button sr-button--outline" href="#legal-services">آشنایی با حوزه‌های تخصصی</a></div></div>
<aside class="sr-hero-panel"><span class="sr-panel-kicker">رویکرد حرفه‌ای ما</span><h2 class="sr-panel-title">هر پرونده، یک مسیر مستقل و سنجیده</h2><?php if($attorney_name || $license_number || $bar_association): ?><div class="sr-attorney-credentials"><?php if($attorney_name): ?><strong><?php echo esc_html($attorney_name); ?></strong><?php endif; ?><?php if($license_number): ?><span>شماره پروانه: <bdi class="sr-ltr-isolate" dir="ltr"><?php echo esc_html($license_number); ?></bdi></span><?php endif; ?><?php if($bar_association): ?><span><?php echo esc_html($bar_association); ?></span><?php endif; ?><small>اطلاعات هویتی درج‌شده توسط مدیریت دفتر</small></div><?php endif; ?><ul class="sr-trust-list"><li>بررسی مستندات و ارزیابی واقع‌بینانه موقعیت حقوقی</li><li>تبیین مسیر، هزینه‌ها و ریسک‌ها پیش از اقدام</li><li>ارتباط منظم و حفظ محرمانگی اطلاعات موکل</li><li>پیگیری مسئولانه و گزارش‌دهی شفاف</li></ul></aside>
</div></section>
<section class="sr-section sr-section--white" id="legal-services"><div class="sr-container"><header class="sr-section-head"><span class="sr-eyebrow">حوزه‌های فعالیت</span><h2>خدمات حقوقی متناسب با مسئله شما</h2><p>از مشاوره و تنظیم اسناد تا نمایندگی و پیگیری دعاوی؛ خدمات بر اساس ماهیت و نیاز هر موضوع ارائه می‌شود.</p></header>
<div class="sr-services-grid"><?php
$defaults = [
['01','دعاوی حقوقی و قراردادها','تحلیل اختلافات، تنظیم و بازبینی قراردادها و پیگیری دعاوی حقوقی.'],
['02','امور کیفری','ارزیابی پرونده، تنظیم دفاعیات و پیگیری موضوعات کیفری در چارچوب قانون.'],
['03','امور خانواده و ارث','مشاوره و پیگیری مسائل خانواده، انحصار وراثت و تقسیم ترکه.'],
['04','املاک و مستغلات','رسیدگی به اختلافات ملکی، تعهدات، معاملات و دعاوی مرتبط.'],
['05','شرکت‌ها و کسب‌وکار','مشاوره حقوقی کسب‌وکار، اسناد تجاری و اختلافات شرکا.'],
['06','داوری و حل اختلاف','بررسی امکان حل‌وفصل توافقی و نمایندگی در فرایندهای داوری.'],
];
foreach ($defaults as $i => $item) :
$title = $item[1]; $excerpt = $item[2]; $url = $consult_url;
if (isset($services[$i])) { $title = get_the_title($services[$i]); $excerpt = wp_trim_words(wp_strip_all_tags(get_post_field('post_content',$services[$i]->ID)), 22); $url = get_permalink($services[$i]); }
?><article class="sr-service-card"><span class="sr-service-index"><?php echo esc_html($item[0]); ?></span><h3><?php echo esc_html($title); ?></h3><p><?php echo esc_html($excerpt); ?></p><a class="sr-text-link" href="<?php echo esc_url($url); ?>">جزئیات و مشاوره <span aria-hidden="true">←</span></a></article><?php endforeach; ?></div></div></section>
<section class="sr-section" id="about"><div class="sr-container sr-about-grid"><div class="sr-about-visual"><div><strong>01</strong><span>دقت در تحلیل؛ تعهد در پیگیری</span></div></div><div class="sr-about-copy"><span class="sr-eyebrow">درباره دفتر حقوقی</span><h2>تصمیم حقوقی خوب، با شناخت دقیق مسئله آغاز می‌شود.</h2><p>در هر موضوع، ابتدا اسناد و واقعیت‌ها بررسی می‌شوند؛ سپس گزینه‌های قانونی، محدودیت‌ها و ریسک‌های هر مسیر به زبان روشن توضیح داده می‌شوند تا تصمیم‌گیری آگاهانه و مسئولانه ممکن باشد.</p><p>اصل بنیادین این مجموعه، صداقت حرفه‌ای، رعایت محرمانگی و پرهیز از وعده نتیجه قطعی در فرایندهای قضایی است.</p><div class="sr-stat-row"><div class="sr-stat"><strong>شفاف</strong><span>در توضیح مسیر و هزینه‌ها</span></div><div class="sr-stat"><strong>محرمانه</strong><span>در نگهداری اطلاعات موکل</span></div><div class="sr-stat"><strong>مسئولانه</strong><span>در پیگیری امور حقوقی</span></div></div></div></div></section>
<section class="sr-section sr-section--white" id="process"><div class="sr-container"><header class="sr-section-head"><span class="sr-eyebrow">فرایند همکاری</span><h2>مسیر همکاری، روشن و مرحله‌به‌مرحله</h2><p>از نخستین تماس تا تعیین اقدام بعدی، هر مرحله با اطلاع و هماهنگی شما انجام می‌شود.</p></header><div class="sr-process-grid"><article class="sr-process-step"><h3>ثبت درخواست</h3><p>شرح کوتاه موضوع و تعیین زمان مناسب برای ارتباط.</p></article><article class="sr-process-step"><h3>بررسی اولیه</h3><p>شناخت مسئله، مرور اسناد و تعیین اطلاعات تکمیلی.</p></article><article class="sr-process-step"><h3>ارائه راهکار</h3><p>توضیح گزینه‌ها، ریسک‌ها، هزینه‌ها و زمان‌بندی احتمالی.</p></article><article class="sr-process-step"><h3>اقدام و پیگیری</h3><p>شروع همکاری با توافق روشن و گزارش‌دهی منظم.</p></article></div></div></section>
<section class="sr-section"><div class="sr-container"><div class="sr-cta-band"><div><h2>برای بررسی موضوع حقوقی خود آماده‌اید؟</h2><p>درخواست خود را ثبت کنید تا امکان هماهنگی جلسه بررسی شود.</p></div><a class="sr-button sr-button--gold" href="<?php echo esc_url($consult_url); ?>">درخواست وقت مشاوره</a></div></div></section>
</main>