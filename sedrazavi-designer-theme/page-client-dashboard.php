<?php
/**
 * Template Name: Client Dashboard
 *
 * Account dashboard shell. All customer-specific data must come from registered
 * services/shortcodes; this template deliberately contains no demo project data.
 *
 * @package SedRazavi_Designer_Theme
 * @version 1.1.0
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!is_user_logged_in()) {
    wp_safe_redirect(home_url('/portal-auth/'));
    exit;
}

$current_user = wp_get_current_user();
$display_name = $current_user && $current_user->exists()
    ? ($current_user->display_name ?: $current_user->user_login)
    : esc_html__('کاربر', 'sedrazavi-designer');

get_header();
?>

<section class="sr-container sr-dashboard-container" aria-labelledby="sr-dashboard-title">
    <header class="sr-dashboard-topbar">
        <div>
            <span class="sr-badge-pill"><?php esc_html_e('حساب کاربری', 'sedrazavi-designer'); ?></span>
            <h1 class="sr-dash-title" id="sr-dashboard-title">
                <?php
                printf(
                    /* translators: %s: current user's display name */
                    esc_html__('سلام %s', 'sedrazavi-designer'),
                    esc_html($display_name)
                );
                ?>
            </h1>
            <p class="sr-side-desc"><?php esc_html_e('وضعیت خدمات، اشتراک‌ها و فایل‌هایی را که واقعاً به حساب شما اختصاص داده شده‌اند از این بخش پیگیری کنید.', 'sedrazavi-designer'); ?></p>
        </div>
        <div class="sr-dash-actions">
            <a href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>" class="sr-btn sr-btn-sm sr-btn-outline">
                <span><?php esc_html_e('خروج از حساب', 'sedrazavi-designer'); ?></span>
            </a>
        </div>
    </header>

    <div class="sr-dash-grid">
        <div class="sr-dash-main">
            <section class="sr-card sr-dash-card" aria-labelledby="sr-account-services-title">
                <div class="sr-card-head">
                    <h2 class="sr-card-title" id="sr-account-services-title"><?php esc_html_e('خدمات و منابع حساب شما', 'sedrazavi-designer'); ?></h2>
                </div>

                <?php if (shortcode_exists('sedrazavi_dynamic_portal')): ?>
                    <?php echo do_shortcode('[sedrazavi_dynamic_portal]'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted, registered first-party shortcode. ?>
                <?php else: ?>
                    <div class="sr-empty-state" role="status">
                        <h3><?php esc_html_e('پنل خدمات هنوز در دسترس نیست', 'sedrazavi-designer'); ?></h3>
                        <p><?php esc_html_e('برای نمایش اشتراک‌ها و فایل‌های حساب، افزونه SedRazavi Companion باید نصب و فعال باشد. پس از فعال‌سازی، اطلاعات واقعی حساب در این قسمت نمایش داده می‌شود.', 'sedrazavi-designer'); ?></p>
                    </div>
                <?php endif; ?>
            </section>

            <section class="sr-card sr-dash-card" aria-labelledby="sr-project-tracking-title">
                <div class="sr-card-head">
                    <h2 class="sr-card-title" id="sr-project-tracking-title"><?php esc_html_e('پیگیری پروژه و سفارش', 'sedrazavi-designer'); ?></h2>
                </div>
                <p class="sr-side-desc"><?php esc_html_e('برای مشاهده وضعیت سفارشی که کد رهگیری آن را دریافت کرده‌اید، از سامانه رهگیری استفاده کنید. فقط اطلاعات ثبت‌شده در سامانه نمایش داده می‌شود.', 'sedrazavi-designer'); ?></p>
                <p>
                    <a href="<?php echo esc_url(home_url('/track-order/')); ?>" class="sr-btn sr-btn-sm sr-btn-glow">
                        <?php esc_html_e('ورود به سامانه رهگیری', 'sedrazavi-designer'); ?>
                    </a>
                </p>
            </section>
        </div>

        <aside class="sr-dash-side" aria-label="<?php esc_attr_e('راهنمای حساب کاربری', 'sedrazavi-designer'); ?>">
            <section class="sr-card sr-dash-card" aria-labelledby="sr-account-help-title">
                <h2 class="sr-card-title" id="sr-account-help-title"><?php esc_html_e('راهنمای دسترسی', 'sedrazavi-designer'); ?></h2>
                <p class="sr-side-desc"><?php esc_html_e('اگر سفارش یا فایلی در حساب شما دیده نمی‌شود، ابتدا با همان حسابی وارد شوید که هنگام ثبت سفارش استفاده کرده‌اید. در صورت ادامه مشکل، از راه ارتباطی ثبت‌شده در سایت با پشتیبانی تماس بگیرید.', 'sedrazavi-designer'); ?></p>
                <?php
                $support_email = sanitize_email((string) get_theme_mod('sedrazavi_email', ''));
                $support_phone = trim((string) get_theme_mod('sedrazavi_phone', ''));
                ?>
                <div class="sr-support-channels">
                    <?php if ($support_email): ?>
                        <a class="sr-contact-pill" href="<?php echo esc_url('mailto:' . $support_email); ?>">
                            <span><?php esc_html_e('ایمیل پشتیبانی', 'sedrazavi-designer'); ?></span>
                            <strong><?php echo esc_html($support_email); ?></strong>
                        </a>
                    <?php endif; ?>
                    <?php if ($support_phone): ?>
                        <a class="sr-contact-pill" href="<?php echo esc_url('tel:' . preg_replace('/[^0-9+]/', '', $support_phone)); ?>">
                            <span><?php esc_html_e('تلفن تماس', 'sedrazavi-designer'); ?></span>
                            <strong><?php echo esc_html($support_phone); ?></strong>
                        </a>
                    <?php endif; ?>
                    <?php if (!$support_email && !$support_phone): ?>
                        <p class="sr-side-desc"><?php esc_html_e('اطلاعات تماس پشتیبانی هنوز توسط مدیر سایت تنظیم نشده است.', 'sedrazavi-designer'); ?></p>
                    <?php endif; ?>
                </div>
            </section>
        </aside>
    </div>
</section>

<?php
get_footer();
