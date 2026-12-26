<?php
namespace UniversalElementorSuite;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Central compatibility and editor integration layer.
 *
 * Keep Elementor optional: this class is only booted after Elementor passes
 * the plugin's dependency check. It deliberately avoids private Elementor APIs.
 */
final class Elementor_Compatibility {
    const MINIMUM_VERSION = '3.5.0';

    /** @var self|null */
    private static $instance = null;

    /** @var string */
    private $asset_handle = 'uas-elementor-compat';

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('elementor/frontend/after_register_styles', [$this, 'register_frontend_style']);
        add_action('elementor/frontend/after_enqueue_styles', [$this, 'enqueue_frontend_style']);
        add_action('elementor/editor/after_enqueue_styles', [$this, 'enqueue_editor_style']);
        add_action('admin_notices', [$this, 'maybe_show_environment_notice']);
    }

    /**
     * Register a small, scoped compatibility layer for widgets.
     */
    public function register_frontend_style() {
        $relative = 'assets/css/elementor-compat.css';
        $path = UAS_PATH . $relative;
        if (!is_readable($path)) {
            return;
        }

        wp_register_style(
            $this->asset_handle,
            UAS_URL . $relative,
            [],
            (string) filemtime($path)
        );

        $bento_relative = 'assets/css/editorial-bento.css';
        $bento_path = UAS_PATH . $bento_relative;
        if (is_readable($bento_path)) {
            wp_register_style(
                'uas-editorial-bento',
                UAS_URL . $bento_relative,
                [$this->asset_handle],
                (string) filemtime($bento_path)
            );
        }
    }

    /**
     * Enqueue scoped frontend styles after Elementor has registered widget assets.
     */
    public function enqueue_frontend_style() {
        if (wp_style_is($this->asset_handle, 'registered')) {
            wp_enqueue_style($this->asset_handle);
        }
    }

    /**
     * Make editor controls and preview surfaces legible without styling the whole editor UI.
     */
    public function enqueue_editor_style() {
        $relative = 'assets/css/elementor-editor.css';
        $path = UAS_PATH . $relative;
        if (!is_readable($path)) {
            return;
        }

        wp_enqueue_style(
            'uas-elementor-editor',
            UAS_URL . $relative,
            [],
            (string) filemtime($path)
        );
    }

    /**
     * Show actionable compatibility warnings to administrators only.
     */
    public function maybe_show_environment_notice() {
        if (!current_user_can('manage_options') || !is_admin()) {
            return;
        }

        $messages = [];
        if (version_compare(PHP_VERSION, UAS_MINIMUM_PHP_VERSION, '<')) {
            $messages[] = sprintf(
                /* translators: 1: current PHP version, 2: required PHP version */
                esc_html__('نسخه PHP فعلی (%1$s) پایین‌تر از حداقل نسخه موردنیاز افزونه (%2$s) است.', 'universal-elementor-suite'),
                PHP_VERSION,
                UAS_MINIMUM_PHP_VERSION
            );
        }

        if (defined('ELEMENTOR_VERSION') && version_compare(ELEMENTOR_VERSION, self::MINIMUM_VERSION, '<')) {
            $messages[] = sprintf(
                /* translators: 1: current Elementor version, 2: required Elementor version */
                esc_html__('نسخه المنتور فعلی (%1$s) پشتیبانی نمی‌شود. حداقل نسخه موردنیاز %2$s است.', 'universal-elementor-suite'),
                ELEMENTOR_VERSION,
                self::MINIMUM_VERSION
            );
        }

        if (!$messages) {
            return;
        }

        echo '<div class="notice notice-warning"><p><strong>' .
            esc_html__('Universal Elementor Addon Suite:', 'universal-elementor-suite') .
            '</strong></p><ul>';
        foreach ($messages as $message) {
            echo '<li>' . esc_html($message) . '</li>';
        }
        echo '</ul></div>';
    }

    /**
     * Return a stable feature report for diagnostics and support.
     *
     * @return array
     */
    public static function get_environment_report() {
        return [
            'php_version'             => PHP_VERSION,
            'php_supported'            => version_compare(PHP_VERSION, UAS_MINIMUM_PHP_VERSION, '>='),
            'wordpress_version'        => get_bloginfo('version'),
            'elementor_active'         => did_action('elementor/loaded') > 0,
            'elementor_version'        => defined('ELEMENTOR_VERSION') ? ELEMENTOR_VERSION : '',
            'elementor_supported'      => defined('ELEMENTOR_VERSION') && version_compare(ELEMENTOR_VERSION, self::MINIMUM_VERSION, '>='),
            'elementor_pro_active'     => defined('ELEMENTOR_PRO_VERSION'),
            'elementor_pro_version'    => defined('ELEMENTOR_PRO_VERSION') ? ELEMENTOR_PRO_VERSION : '',
            'widget_register_api'      => class_exists('\\Elementor\\Widgets_Manager') && method_exists('\\Elementor\\Widgets_Manager', 'register'),
            'theme_builder_available'  => class_exists('\\ElementorPro\\Modules\\ThemeBuilder\\Module') || class_exists('\\Elementor\\Modules\\ThemeBuilder\\Module'),
        ];
    }
}
