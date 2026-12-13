<?php if (!(function_exists('elementor_theme_do_location') && elementor_theme_do_location('footer'))) : ?>
<footer id="colophon" class="sr-site-footer">
 <div class="sr-container">
  <div class="sr-footer-grid">
   <div><h2><?php bloginfo('name'); ?></h2><p><?php esc_html_e('ارائه خدمات حقوقی مسئولانه، شفاف و مبتنی بر بررسی دقیق نیازهای هر موکل.', 'sedrazavi-lawyer-theme'); ?></p></div>
   <div><h3><?php esc_html_e('دسترسی سریع', 'sedrazavi-lawyer-theme'); ?></h3><?php wp_nav_menu(['theme_location'=>'footer','container'=>false,'fallback_cb'=>'__return_empty_string']); ?></div>
   <div><h3><?php esc_html_e('ارتباط با دفتر', 'sedrazavi-lawyer-theme'); ?></h3><p><?php esc_html_e('برای دریافت اطلاعات و هماهنگی جلسه مشاوره با دفتر تماس بگیرید.', 'sedrazavi-lawyer-theme'); ?></p><a href="<?php echo esc_url(home_url('/contact/')); ?>"><?php esc_html_e('راه‌های ارتباطی', 'sedrazavi-lawyer-theme'); ?> ←</a></div>
  </div>
  <div class="sr-footer-bottom">© <?php echo esc_html(wp_date('Y')); ?> <?php bloginfo('name'); ?>. <?php esc_html_e('تمامی حقوق محفوظ است.', 'sedrazavi-lawyer-theme'); ?></div>
 </div>
</footer>
<?php endif; ?>
<?php wp_footer(); ?></body></html>
