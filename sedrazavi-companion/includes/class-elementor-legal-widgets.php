<?php
/**
 * Native Elementor adapters for the canonical legal frontend shortcodes.
 *
 * Companion owns legal data and authorization; these widgets only expose
 * presentation controls and delegate output to the secured frontend layer.
 *
 * @package SedRazavi_Companion
 */
if (!defined('ABSPATH')) {
    exit;
}

add_action('elementor/elements/categories_registered', function ($elements_manager) {
    if (method_exists($elements_manager, 'add_category')) {
        $elements_manager->add_category('sedrazavi-legal', [
            'title' => __('اجزای حقوقی SedRazavi', 'sedrazavi-companion'),
            'icon' => 'fa fa-balance-scale',
        ]);
    }
});

add_action('elementor/widgets/register', function ($widgets_manager) {
    if (!class_exists('\Elementor\Widget_Base') || !class_exists('\Elementor\Controls_Manager')) {
        return;
    }

    if (!class_exists('SedRazavi_Elementor_Legal_Services_Widget')) {
        class SedRazavi_Elementor_Legal_Services_Widget extends \Elementor\Widget_Base {
            public function get_name() { return 'sedrazavi_legal_services'; }
            public function get_title() { return __('کارت‌های خدمات حقوقی', 'sedrazavi-companion'); }
            public function get_icon() { return 'eicon-posts-grid'; }
            public function get_categories() { return ['sedrazavi-legal']; }

            protected function register_controls() {
                $this->start_controls_section('content_section', [
                    'label' => __('محتوا', 'sedrazavi-companion'),
                    'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
                ]);
                $this->add_control('title', [
                    'label' => __('عنوان بخش', 'sedrazavi-companion'),
                    'type' => \Elementor\Controls_Manager::TEXT,
                    'default' => __('خدمات حقوقی', 'sedrazavi-companion'),
                ]);
                $this->add_control('items', [
                    'label' => __('خدمات (هر خط: عنوان | توضیح)', 'sedrazavi-companion'),
                    'type' => \Elementor\Controls_Manager::TEXTAREA,
                    'default' => "مشاوره حقوقی | بررسی و ارزیابی مسئله حقوقی\nامور قراردادها | تنظیم و بازبینی قراردادها\nدعاوی ملکی | پیگیری اختلافات ملکی",
                    'rows' => 6,
                ]);
                $this->end_controls_section();
            }

            protected function render() {
                $settings = $this->get_settings_for_display();
                $cards = [];
                foreach (preg_split('/\r\n|\r|\n/', (string) ($settings['items'] ?? '')) as $line) {
                    $line = sanitize_text_field(trim($line));
                    $line = str_replace(['"', "'", '[', ']'], '', $line);
                    if ($line !== '') {
                        $cards[] = str_replace(',', '،', $line);
                    }
                }
                $shortcode = sprintf(
                    '[sedrazavi_legal_services title="%s" items="%s"]',
                    esc_attr(str_replace(['"', "'", '[', ']'], '', sanitize_text_field((string) ($settings['title'] ?? '')))),
                    esc_attr(implode(',', $cards))
                );
                echo do_shortcode($shortcode); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            }
        }
    }

    if (!class_exists('SedRazavi_Elementor_Case_Portal_Widget')) {
        class SedRazavi_Elementor_Case_Portal_Widget extends \Elementor\Widget_Base {
            public function get_name() { return 'sedrazavi_case_portal'; }
            public function get_title() { return __('پرتال پرونده‌های موکل', 'sedrazavi-companion'); }
            public function get_icon() { return 'eicon-lock-user'; }
            public function get_categories() { return ['sedrazavi-legal']; }

            protected function register_controls() {
                $this->start_controls_section('content_section', [
                    'label' => __('نمایش پرتال', 'sedrazavi-companion'),
                    'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
                ]);
                $this->add_control('title', [
                    'label' => __('عنوان پرتال', 'sedrazavi-companion'),
                    'type' => \Elementor\Controls_Manager::TEXT,
                    'default' => __('پرونده‌های مرتبط با حساب شما', 'sedrazavi-companion'),
                ]);
                $this->add_control('notice', [
                    'type' => \Elementor\Controls_Manager::RAW_HTML,
                    'raw' => __('این ویجت فقط پرونده‌هایی را نمایش می‌دهد که سرویس مرکزی Companion دسترسی کاربر جاری را برای آن‌ها تأیید کند.', 'sedrazavi-companion'),
                    'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
                ]);
                $this->end_controls_section();
            }

            protected function render() {
                if (shortcode_exists('sedrazavi_case_portal')) {
                    $settings = $this->get_settings_for_display();
                    $portal_title = str_replace(['"', "'", '[', ']'], '', sanitize_text_field((string) ($settings['title'] ?? '')));
                    $shortcode = sprintf('[sedrazavi_case_portal title="%s"]', esc_attr($portal_title));
                    echo do_shortcode($shortcode); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    return;
                }
                echo '<div class="sr-notice">' . esc_html__('ماژول پرتال پرونده در دسترس نیست.', 'sedrazavi-companion') . '</div>';
            }
        }
    }

    if (method_exists($widgets_manager, 'register')) {
        $widgets_manager->register(new SedRazavi_Elementor_Legal_Services_Widget());
        $widgets_manager->register(new SedRazavi_Elementor_Case_Portal_Widget());
    }
});
