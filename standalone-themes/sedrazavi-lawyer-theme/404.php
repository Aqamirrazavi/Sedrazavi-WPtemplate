<?php
get_header();
?>
<main id="primary" class="site-main">
    <section class="sr-content">
        <div class="sr-container sr-content-inner">
            <span class="sr-eyebrow"><?php esc_html_e('خطای ۴۰۴', 'sedrazavi-lawyer-theme'); ?></span>
            <h1><?php esc_html_e('صفحه موردنظر پیدا نشد', 'sedrazavi-lawyer-theme'); ?></h1>
            <p><?php esc_html_e('ممکن است نشانی تغییر کرده باشد یا صفحه حذف شده باشد. از جست‌وجو یا پیوندهای زیر استفاده کنید.', 'sedrazavi-lawyer-theme'); ?></p>
            <?php get_search_form(); ?>
            <p><a class="sr-button" href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('بازگشت به صفحه اصلی', 'sedrazavi-lawyer-theme'); ?></a></p>
        </div>
    </section>
</main>
<?php get_footer(); ?>
