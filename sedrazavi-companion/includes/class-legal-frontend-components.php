<?php
/**
 * Safe front-end legal components for the lawyer theme and Elementor Shortcode widget.
 *
 * @package SedRazavi_Companion
 */
if (!defined('ABSPATH')) { exit; }

if (!class_exists('SedRazavi_Legal_Frontend_Components')) {
final class SedRazavi_Legal_Frontend_Components {
    public static function init() {
        add_shortcode('sedrazavi_case_portal', [__CLASS__, 'render_case_portal']);
        add_shortcode('sedrazavi_legal_services', [__CLASS__, 'render_services']);
    }

    /**
     * Render a minimal, privacy-aware case list. Every result is checked against the
     * canonical per-object authorization service before any case information is shown.
     */
    public static function render_case_portal($atts = []) {
        if (!is_user_logged_in()) {
            return '<div class="sr-notice">' . esc_html__('برای مشاهده پرونده‌ها ابتدا وارد حساب کاربری خود شوید.', 'sedrazavi-companion') . '</div>';
        }
        if (!class_exists('SedRazavi_Case_Data_Service') || !SedRazavi_Case_Data_Service::can_access_cases_endpoint()) {
            return '<div class="sr-notice">' . esc_html__('حساب کاربری شما مجوز مشاهده پرونده‌ها را ندارد.', 'sedrazavi-companion') . '</div>';
        }

        $user_id = get_current_user_id();
        $types = array_values(array_intersect(
            SedRazavi_Case_Data_Service::get_case_post_types(),
            get_post_types([], 'names')
        ));
        if (!$types) {
            return '<div class="sr-notice">' . esc_html__('سامانه پرونده در دسترس نیست.', 'sedrazavi-companion') . '</div>';
        }

        $query = new WP_Query([
            'post_type' => $types,
            'post_status' => ['publish', 'private', 'draft', 'pending'],
            'posts_per_page' => 50,
            'orderby' => 'modified',
            'order' => 'DESC',
            'no_found_rows' => true,
            'suppress_filters' => false,
            'meta_query' => [
                'relation' => 'OR',
                ['key' => '_sedrazavi_client_user_id', 'value' => $user_id, 'compare' => '='],
                ['key' => '_sedrazavi_assigned_lawyer_id', 'value' => $user_id, 'compare' => '='],
            ],
            'author' => $user_id,
        ]);

        // Privileged staff can review all cases; clients only see explicitly related cases.
        if (SedRazavi_Case_Data_Service::is_privileged_legal_staff($user_id)) {
            $query = new WP_Query([
                'post_type' => $types, 'post_status' => ['publish', 'private', 'draft', 'pending'],
                'posts_per_page' => 50, 'orderby' => 'modified', 'order' => 'DESC',
                'no_found_rows' => true, 'suppress_filters' => false,
            ]);
        }

        $items = [];
        foreach ($query->posts as $case) {
            if (!SedRazavi_Case_Data_Service::can_user_access_case($case, $user_id)) {
                continue;
            }
            $status = get_post_meta($case->ID, '_sedrazavi_case_status', true);
            $items[] = [
                'title' => get_the_title($case),
                'status' => is_string($status) && $status !== '' ? $status : __('در حال بررسی', 'sedrazavi-companion'),
                'updated' => get_the_modified_date(get_option('date_format'), $case),
            ];
        }
        wp_reset_postdata();

        ob_start();
        ?>
        <section class="sr-case-portal" aria-labelledby="sr-case-portal-title">
            <h2 id="sr-case-portal-title"><?php esc_html_e('پرونده‌های مرتبط با حساب شما', 'sedrazavi-companion'); ?></h2>
            <?php if (!$items) : ?>
                <p class="sr-notice"><?php esc_html_e('در حال حاضر پرونده قابل نمایشی برای این حساب وجود ندارد.', 'sedrazavi-companion'); ?></p>
            <?php else : ?>
                <div class="sr-case-list">
                    <?php foreach ($items as $item) : ?>
                        <article class="sr-card">
                            <h3><?php echo esc_html($item['title']); ?></h3>
                            <p><?php esc_html_e('وضعیت:', 'sedrazavi-companion'); ?> <?php echo esc_html($item['status']); ?></p>
                            <small><?php esc_html_e('آخرین بروزرسانی:', 'sedrazavi-companion'); ?> <?php echo esc_html($item['updated']); ?></small>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * Editable service cards for Gutenberg, classic editor and Elementor Shortcode widget.
     * Content is passed through shortcode attributes and escaped on output.
     */
    public static function render_services($atts = []) {
        $atts = shortcode_atts([
            'title' => __('خدمات حقوقی', 'sedrazavi-companion'),
            'items' => 'مشاوره حقوقی|بررسی و ارزیابی مسئله حقوقی,امور قراردادها|تنظیم و بازبینی قراردادها,دعاوی ملکی|پیگیری اختلافات ملکی',
        ], $atts, 'sedrazavi_legal_services');
        $cards = array_filter(array_map('trim', explode(',', (string) $atts['items'])));
        ob_start();
        ?>
        <section class="sr-section sr-legal-services">
            <div class="sr-container">
                <div class="sr-section-head"><h2><?php echo esc_html($atts['title']); ?></h2></div>
                <div class="sr-grid">
                    <?php foreach ($cards as $card) :
                        $parts = array_map('trim', explode('|', $card, 2));
                        $name = $parts[0] ?? '';
                        $description = $parts[1] ?? '';
                        if ($name === '') { continue; }
                    ?>
                    <article class="sr-card"><h3><?php echo esc_html($name); ?></h3><p><?php echo esc_html($description); ?></p></article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php
        return (string) ob_get_clean();
    }
}
add_action('init', ['SedRazavi_Legal_Frontend_Components', 'init'], 20);
}
