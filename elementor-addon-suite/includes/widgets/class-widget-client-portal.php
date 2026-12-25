<?php
namespace UniversalElementorSuite\Widgets;

use Elementor\Controls_Manager;
use UniversalElementorSuite\Universal_Widget_Base;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic Multi-Niche Client Portal Elementor Widget
 */
class Universal_Client_Portal_Widget extends Universal_Widget_Base {

    public function get_name() {
        return 'uas_client_portal';
    }

    public function get_title() {
        return esc_html__('پورتال هوشمند مشتری و کاربر', 'universal-elementor-suite');
    }

    public function get_icon() {
        return 'eicon-user-preferences';
    }

    public function get_style_depends() {
        return ['uas-widgets-core'];
    }

    protected function register_controls() {
        $this->start_controls_section(
            'section_content',
            [
                'label' => esc_html__('پیکربندی پورتال کاربر', 'universal-elementor-suite'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'portal_title',
            [
                'label'   => esc_html__('عنوان بالای پورتال', 'universal-elementor-suite'),
                'type'    => Controls_Manager::TEXT,
                'default' => esc_html__('داشبورد کاربری و خدمات اختصاصی', 'universal-elementor-suite'),
            ]
        );

        $this->add_control(
            'show_stats',
            [
                'label'        => esc_html__('نمایش محتوای پنل خدمات', 'universal-elementor-suite'),
                'type'         => Controls_Manager::SWITCHER,
                'default'      => 'yes',
                'return_value' => 'yes',
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'section_style',
            [
                'label' => esc_html__('استایل و ظاهر نئونی', 'universal-elementor-suite'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'card_bg',
            [
                'label'     => esc_html__('رنگ پس‌زمینه کارت‌ها', 'universal-elementor-suite'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0F172A',
                'selectors' => [
                    '{{WRAPPER}} .sr-client-portal-box' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $title = !empty($settings['portal_title']) ? $settings['portal_title'] : esc_html__('داشبورد کاربری و خدمات اختصاصی', 'universal-elementor-suite');
        $show_stats = !empty($settings['show_stats']) && 'yes' === $settings['show_stats'];
        // Elementor render smoke tests and partial WordPress bootstrap contexts may
        // not expose the user API. Fail closed to the logged-out presentation.
        $is_auth = function_exists('is_user_logged_in') && is_user_logged_in();
        $user = $is_auth && function_exists('wp_get_current_user')
            ? wp_get_current_user()
            : null;
        $permalink = function_exists('get_permalink') ? get_permalink() : '';
        $login_url = function_exists('wp_login_url')
            ? \wp_login_url($permalink)
            : '/wp-login.php';

        // If shortcode function exists and produces output, we can integrate it, otherwise render pure native semantic UI
        ?>
        <section class="uas-client-portal-widget-wrapper sr-client-portal-widget-wrapper" dir="rtl" aria-labelledby="uas-client-portal-title-<?php echo esc_attr($this->get_id()); ?>">
            <div class="uas-client-portal-box sr-client-portal-box">
                <div class="uas-client-portal-header">
                    <h3 id="uas-client-portal-title-<?php echo esc_attr($this->get_id()); ?>" class="uas-client-portal-title"><?php echo esc_html($title); ?></h3>
                    <?php if ($is_auth && $user): ?>
                        <span class="uas-client-portal-user-status">
                            <?php echo esc_html($user->display_name); ?> (آنلاین)
                        </span>
                    <?php else: ?>
                        <a class="uas-client-portal-login" href="<?php echo esc_url($login_url); ?>">ورود به حساب</a>
                    <?php endif; ?>
                </div>

                <?php if ($show_stats): ?>
                    <div class="uas-client-portal-content">
                        <?php
                        // Prefer the live multi-niche customer dashboard; fall back to the
                        // legal client portal only when the companion dashboard is absent.
                        if (function_exists('shortcode_exists') && \\shortcode_exists('sedrazavi_dynamic_portal')) {
                            echo \\do_shortcode('[sedrazavi_dynamic_portal]');
                        } elseif (function_exists('shortcode_exists') && \\shortcode_exists('sedrazavi_client_portal')) {
                            echo \\do_shortcode('[sedrazavi_client_portal]');
                        } else {
                            echo '<p class="uas-client-portal-empty" role="status">' .
                                esc_html__('برای نمایش اطلاعات پنل، افزونه خدمات مشتری را فعال کنید.', 'universal-elementor-suite') .
                                '</p>';
                        }
                        ?>
                    </div>
                <?php else: ?>
                    <p class="uas-client-portal-empty" role="status">
                        <?php echo esc_html__('نمایش محتوای پنل خدمات از تنظیمات این ویجت غیرفعال شده است.', 'universal-elementor-suite'); ?>
                    </p>
                <?php endif; ?>
            </div>
        </section>
        <?php
    }
}
