<?php
/**
 * Template Name: پرتال موکلین و استعلام پرونده
 * @package SedRazavi_Legal
 */
if (!defined('ABSPATH')) { exit; }
get_header();
?>
<main id="primary" class="sr-portal"><div class="sr-container">
<header class="sr-portal-head"><div><span class="sr-eyebrow">فضای اختصاصی موکلین</span><h1>پرتال محرمانه پیگیری امور حقوقی</h1><p>دسترسی امن به اطلاعات و وضعیت پرونده‌هایی که به حساب کاربری شما اختصاص یافته‌اند.</p></div><a class="sr-button sr-button--gold" href="<?php echo esc_url(home_url('/#tracking')); ?>">راهنمای پیگیری پرونده</a></header>
<?php if (!is_user_logged_in()) : ?>
<section class="sr-portal-card sr-portal-empty"><h2>ورود به حساب کاربری ضروری است</h2><p>برای مشاهده اطلاعات اختصاصی پرونده‌ها، ابتدا وارد حساب کاربری خود شوید.</p><a class="sr-button" href="<?php echo esc_url(wp_login_url(get_permalink())); ?>">ورود به پرتال موکلین</a></section>
<?php else :
$uid=get_current_user_id();
$case_types=class_exists('SedRazavi_Case_Data_Service')?SedRazavi_Case_Data_Service::get_case_post_types():['sedrazavi_case','case','arbitration_case'];
$all_cases=get_posts(['post_type'=>$case_types,'post_status'=>['private','publish'],'posts_per_page'=>50,'orderby'=>'date','order'=>'DESC']);
$owned_cases=[];
foreach($all_cases as $case){
 $allowed=class_exists('SedRazavi_Case_Data_Service')?SedRazavi_Case_Data_Service::can_user_access_case($case,$uid):(class_exists('SRLC_Access_Control')?SRLC_Access_Control::user_can_view_case($uid,$case):((int)$case->post_author===$uid||(int)get_post_meta($case->ID,'_sedrazavi_client_user_id',true)===$uid||(int)get_post_meta($case->ID,'_client_user_id',true)===$uid||(int)get_post_meta($case->ID,'_srlc_client_user_id',true)===$uid));
 if($allowed){$owned_cases[]=$case;}
}
$primary_case=!empty($owned_cases)?$owned_cases[0]:null;
$court_branch=$primary_case?(get_post_meta($primary_case->ID,'_sedrazavi_court_branch',true)?:get_post_meta($primary_case->ID,'_court_branch',true)?:get_post_meta($primary_case->ID,'_srlc_court_branch',true)?:'ثبت نشده'):'پرونده فعالی ثبت نشده است';
$next_session=$primary_case?(get_post_meta($primary_case->ID,'_sedrazavi_next_session',true)?:'تعیین نشده'):'—';
$case_status=$primary_case?(get_post_meta($primary_case->ID,'_sedrazavi_case_status',true)?:get_post_meta($primary_case->ID,'_srlc_case_status',true)?:'در حال بررسی'):'—';
?>
<section class="sr-portal-stats">
<article class="sr-portal-card"><span>پرونده‌های قابل مشاهده</span><strong><?php echo esc_html(number_format_i18n(count($owned_cases))); ?></strong><small><?php echo esc_html($court_branch); ?></small></article>
<article class="sr-portal-card"><span>جلسه رسیدگی آینده</span><strong class="sr-portal-value"><?php echo esc_html($next_session); ?></strong><small>بر اساس آخرین اطلاعات ثبت‌شده</small></article>
<article class="sr-portal-card"><span>وضعیت آخرین پرونده</span><strong class="sr-portal-value"><?php echo esc_html($case_status); ?></strong><small>در صورت نیاز با دفتر تماس بگیرید</small></article>
</section>
<section class="sr-portal-card"><h2>پرونده‌های اختصاص‌یافته به شما</h2>
<?php if($owned_cases): ?><div class="sr-portal-case-list"><?php foreach($owned_cases as $case): ?><article><div><h3><?php echo esc_html(get_the_title($case)); ?></h3><p><?php echo esc_html(get_post_meta($case->ID,'_sedrazavi_court_branch',true)?:get_post_meta($case->ID,'_court_branch',true)?:get_post_meta($case->ID,'_srlc_court_branch',true)?:'مرجع رسیدگی ثبت نشده'); ?></p></div><span><?php echo esc_html(get_post_meta($case->ID,'_sedrazavi_case_status',true)?:get_post_meta($case->ID,'_srlc_case_status',true)?:'در حال پیگیری'); ?></span></article><?php endforeach; ?></div><?php else: ?><p>در حال حاضر پرونده‌ای به حساب کاربری شما اختصاص داده نشده است.</p><?php endif; ?>
</section>
<?php endif; ?>
<p class="sr-portal-notice">برای حفظ محرمانگی، اطلاعات این صفحه فقط پس از احراز هویت نمایش داده می‌شود. در صورت مشاهده مغایرت، لطفاً مستقیماً با دفتر تماس بگیرید.</p>
</div></main>
<?php get_footer(); ?>
