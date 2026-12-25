<?php
/**
 * SedRazavi Dynamic Multi-Niche Client Dashboard
 *
 * Provides a smart adaptable client portal that automatically renders relevant tabs:
 * LMS (SpotPlayer licenses), VIP (Subscription status), Downloads, and Financial invoices.
 *
 * @package SedRazavi_Companion
 * @version 5.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class SedRazavi_Dynamic_Client_Dashboard {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_shortcode('sedrazavi_dynamic_portal', [$this, 'render_portal_shortcode']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('rest_api_init', [$this, 'register_rest_routes']);
    }

    /**
     * Load the portal's own styles only where its UI is rendered.
     * The shortcode must not depend on utility classes supplied by a specific theme.
     */
    public function enqueue_assets() {
        global $post;
        $has_shortcode = is_singular()
            && is_object($post)
            && !empty($post->post_content)
            && has_shortcode($post->post_content, 'sedrazavi_dynamic_portal');
        $is_dashboard_template = function_exists('is_page_template')
            && is_page_template('page-client-dashboard.php');

        if (!$has_shortcode && !$is_dashboard_template) {
            return;
        }

        $relative_path = 'assets/css/dynamic-client-dashboard.css';
        $absolute_path = SEDRAZAVI_COMPANION_DIR . $relative_path;
        if (file_exists($absolute_path)) {
            wp_enqueue_style(
                'sedrazavi-dynamic-client-dashboard',
                SEDRAZAVI_COMPANION_URI . $relative_path,
                [],
                filemtime($absolute_path)
            );
        }
    }

    public function render_portal_shortcode($atts) {
        $user_id = get_current_user_id();
        $is_logged_in = is_user_logged_in();
        $current_user = wp_get_current_user();

        $vip_status = ['isVip' => false, 'daysRemaining' => 0];
        if (class_exists('SedRazavi_VIP_Paywall')) {
            $vip_service = SedRazavi_VIP_Paywall::get_instance();
            if (is_object($vip_service) && method_exists($vip_service, 'get_user_vip_status')) {
                $status = $vip_service->get_user_vip_status($user_id);
                if (is_array($status)) {
                    $vip_status = wp_parse_args($status, $vip_status);
                }
            }
        }
        $licenses = $user_id ? get_user_meta($user_id, '_sedrazavi_spotplayer_licenses', true) : [];
        $licenses = is_array($licenses) ? $licenses : [];
        $downloads = ($user_id && function_exists('wc_get_customer_available_downloads'))
            ? wc_get_customer_available_downloads($user_id)
            : [];
        $downloads = is_array($downloads) ? $downloads : [];

        ob_start();
        ?>
        <section class="sr-dynamic-portal-suite" dir="rtl" aria-labelledby="sr-dynamic-portal-title">
            <header class="sr-dynamic-portal-header">
                <div class="sr-dynamic-portal-profile">
                    <div class="sr-dynamic-portal-avatar" aria-hidden="true">
                        <?php
                        $display_name = ($is_logged_in && is_object($current_user)) ? (string) $current_user->display_name : '';
                        echo $is_logged_in
                            ? esc_html(function_exists('mb_substr') ? mb_substr($display_name, 0, 1, 'UTF-8') : substr($display_name, 0, 1))
                            : '؟';
                        ?>
                    </div>
                    <div class="sr-dynamic-portal-user">
                        <h2 class="sr-dynamic-portal-name" id="sr-dynamic-portal-title">
                            <?php echo $is_logged_in ? esc_html($current_user->display_name) : esc_html__('حساب کاربری مهمان', 'sedrazavi-companion'); ?>
                        </h2>
                        <p class="sr-dynamic-portal-email">
                            <?php echo $is_logged_in ? esc_html($current_user->user_email) : esc_html__('برای مشاهده خدمات حساب وارد شوید.', 'sedrazavi-companion'); ?>
                        </p>
                    </div>
                </div>

                <div class="sr-dynamic-portal-vip<?php echo !empty($vip_status['isVip']) ? ' is-active' : ''; ?>">
                    <?php if (!empty($vip_status['isVip'])): ?>
                        <span class="sr-dynamic-portal-status-dot" aria-hidden="true"></span>
                        <span><?php
                            $days_remaining = isset($vip_status['daysRemaining']) ? absint($vip_status['daysRemaining']) : 0;
                            echo $days_remaining > 0
                                ? esc_html(sprintf(__('اشتراک ویژه فعال؛ %s روز باقی‌مانده', 'sedrazavi-companion'), number_format_i18n($days_remaining)))
                                : esc_html__('اشتراک ویژه فعال', 'sedrazavi-companion');
                        ?></span>
                    <?php else: ?>
                        <a href="<?php echo esc_url(home_url('/#vip-plans')); ?>" class="sr-dynamic-portal-vip-link">
                            <?php esc_html_e('مشاهده طرح‌های ویژه', 'sedrazavi-companion'); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </header>

            <div class="sr-dynamic-portal-grid">
                <section class="sr-dynamic-portal-card" aria-labelledby="sr-dynamic-licenses-title">
                    <header class="sr-dynamic-portal-card-header">
                        <h3 id="sr-dynamic-licenses-title"><?php esc_html_e('لایسنس دوره‌های من', 'sedrazavi-companion'); ?></h3>
                        <span class="sr-dynamic-portal-count"><?php echo esc_html(number_format_i18n(count($licenses))); ?> <?php esc_html_e('دوره', 'sedrazavi-companion'); ?></span>
                    </header>

                    <?php if (empty($licenses)): ?>
                        <p class="sr-dynamic-portal-empty" role="status"><?php esc_html_e('هنوز لایسنسی برای حساب شما ثبت نشده است.', 'sedrazavi-companion'); ?></p>
                    <?php else: ?>
                        <ul class="sr-dynamic-portal-list">
                            <?php foreach ($licenses as $license): ?>
                                <?php
                                $course_title = isset($license['courseTitle']) ? sanitize_text_field($license['courseTitle']) : '';
                                $license_key = isset($license['licenseKey']) ? sanitize_text_field($license['licenseKey']) : '';
                                if (!$course_title && !$license_key) {
                                    continue;
                                }
                                ?>
                                <li class="sr-dynamic-portal-item">
                                    <span class="sr-dynamic-portal-item-title"><?php echo esc_html($course_title ?: __('دوره آموزشی', 'sedrazavi-companion')); ?></span>
                                    <?php if ($license_key): ?>
                                        <code class="sr-dynamic-portal-license-key" dir="ltr"><?php echo esc_html($license_key); ?></code>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>

                <section class="sr-dynamic-portal-card" aria-labelledby="sr-dynamic-downloads-title">
                    <header class="sr-dynamic-portal-card-header">
                        <h3 id="sr-dynamic-downloads-title"><?php esc_html_e('فایل‌های قابل دریافت', 'sedrazavi-companion'); ?></h3>
                        <span class="sr-dynamic-portal-count"><?php echo esc_html(number_format_i18n(count($downloads))); ?> <?php esc_html_e('فایل', 'sedrazavi-companion'); ?></span>
                    </header>

                    <?php if (empty($downloads)): ?>
                        <p class="sr-dynamic-portal-empty" role="status"><?php esc_html_e('در حال حاضر فایل دانلودی به حساب شما اختصاص داده نشده است.', 'sedrazavi-companion'); ?></p>
                    <?php else: ?>
                        <ul class="sr-dynamic-portal-list">
                            <?php foreach ($downloads as $download): ?>
                                <?php
                                $download_url = isset($download['download_url']) ? esc_url($download['download_url']) : '';
                                $download_name = isset($download['download_name']) ? sanitize_text_field($download['download_name']) : '';
                                ?>
                                <?php if ($download_url && $download_name): ?>
                                    <li class="sr-dynamic-portal-item">
                                        <a class="sr-dynamic-portal-download" href="<?php echo $download_url; ?>" rel="nofollow">
                                            <span><?php echo esc_html($download_name); ?></span>
                                            <span class="sr-dynamic-portal-download-label"><?php esc_html_e('دریافت فایل', 'sedrazavi-companion'); ?></span>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    public function register_rest_routes() {
        register_rest_route('sedrazavi/v1', '/portal/summary', [
            'methods'             => 'GET',
            'callback'            => [$this, 'rest_get_portal_summary'],
            'permission_callback' => static function ($request) {
                if (!is_user_logged_in()) {
                    return new WP_Error(
                        'rest_not_logged_in',
                        __('Authentication required.', 'sedrazavi-companion'),
                        ['status' => 401]
                    );
                }
                return true;
            },
        ]);
    }

    public function rest_get_portal_summary() {
        $user_id = get_current_user_id();
        $vip_status = ['isVip' => false, 'daysRemaining' => 0];
        if (class_exists('SedRazavi_VIP_Paywall')) {
            $vip_service = SedRazavi_VIP_Paywall::get_instance();
            if (is_object($vip_service) && method_exists($vip_service, 'get_user_vip_status')) {
                $status = $vip_service->get_user_vip_status($user_id);
                if (is_array($status)) {
                    $vip_status = wp_parse_args($status, $vip_status);
                }
            }
        }
        $licenses = $user_id ? get_user_meta($user_id, '_sedrazavi_spotplayer_licenses', true) : [];
        $licenses = is_array($licenses) ? $licenses : [];

        return rest_ensure_response([
            'isLoggedIn' => is_user_logged_in(),
            'vip'        => $vip_status,
            'licenses'   => $licenses,
        ]);
    }
}
