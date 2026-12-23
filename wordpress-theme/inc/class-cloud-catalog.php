<?php
/**
 * SedRazavi Cloud Preset Catalog & Theme Generator.
 *
 * The catalog is informational. Theme generation is restricted to trusted,
 * built-in presets and administrators with the install_themes capability.
 *
 * @package SedRazavi
 * @version 6.1.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class SedRazavi_Cloud_Catalog {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('wp_ajax_sedrazavi_fetch_catalog', array($this, 'ajax_fetch_catalog'));
        add_action('wp_ajax_sedrazavi_generate_standalone_theme', array($this, 'ajax_generate_standalone_theme'));
        add_action('wp_ajax_sedrazavi_generate_child_theme', array($this, 'ajax_generate_standalone_theme'));
    }

    public function get_catalog_items() {
        return array(
            'law-core' => array(
                'id' => 'law-core',
                'title' => __('دفتر وکالت و دعاوی حقوقی (SedRazavi Legal Core)', 'sedrazavi'),
                'category' => 'legal',
                'categoryLabel' => __('حقوقی و وکالت', 'sedrazavi'),
                'description' => __('تمپلیت‌های تخصصی دادگاه، محاسبه‌گر تمبر مالیاتی، رادار ریسک پرونده و پرونده الکترونیک موکلین.', 'sedrazavi'),
                'version' => '3.4.0',
                'author' => 'SedRazavi Group',
                'accentColor' => '#D97706',
                'presetId' => 'lawyer',
                'cptCount' => 6,
                'shortcodes' => 14,
            ),
            'ecommerce-shop' => array(
                'id' => 'ecommerce-shop',
                'title' => __('فروشگاه تخصصی و فایل‌های دیجیتال (SedRazavi Commerce)', 'sedrazavi'),
                'category' => 'ecommerce',
                'categoryLabel' => __('فروشگاه و تجارت', 'sedrazavi'),
                'description' => __('سبد خرید شناور ایجکس، درگاه بانکی شاپرک، فیلتر محصولات پیشرفته، صدور فاکتور و دانلود امن فایل‌ها.', 'sedrazavi'),
                'version' => '2.8.2',
                'author' => 'Commerce Team',
                'accentColor' => '#10B981',
                'presetId' => 'corporate',
                'cptCount' => 4,
                'shortcodes' => 11,
            ),
            'medical-health' => array(
                'id' => 'medical-health',
                'title' => __('کلینیک و سلامت هوشمند (SedRazavi Clinic & Med)', 'sedrazavi'),
                'category' => 'medical',
                'categoryLabel' => __('پزشکی و سلامت', 'sedrazavi'),
                'description' => __('سیستم پیشرفته نوبت‌دهی آنلاین، پرونده الکترونیک بیمار، تریاژ علائم بیماری و مشاوره تصویری پزشک.', 'sedrazavi'),
                'version' => '1.9.0',
                'author' => 'Health Network',
                'accentColor' => '#06B6D4',
                'presetId' => 'doctor',
                'cptCount' => 5,
                'shortcodes' => 9,
            ),
            'corporate-enterprise' => array(
                'id' => 'corporate-enterprise',
                'title' => __('شرکت مهندسی و بازرگانی بین‌الملل (SedRazavi Enterprise)', 'sedrazavi'),
                'category' => 'corporate',
                'categoryLabel' => __('مهندسی و شرکتی', 'sedrazavi'),
                'description' => __('شبیه‌ساز قراردادهای اینکوترمز، پورتال مناقصات و ضمانت‌نامه‌ها، نمودار ماتریس تحلیل ریسک و رزومه شرکتی.', 'sedrazavi'),
                'version' => '2.3.1',
                'author' => 'Enterprise Group',
                'accentColor' => '#6366F1',
                'presetId' => 'corporate',
                'cptCount' => 7,
                'shortcodes' => 12,
            ),
            'media-podcast-hub' => array(
                'id' => 'media-podcast-hub',
                'title' => __('استودیو چندرسانه‌ای، پادکست و ویدئو (SedRazavi Media)', 'sedrazavi'),
                'category' => 'media',
                'categoryLabel' => __('رسانه و پادکست', 'sedrazavi'),
                'description' => __('پخش‌کننده استریم صوتی پیشرفته، آرشیو ویدئوهای HD، فیلتر موضوعی و قابلیت دانلود در کیفیت‌های مختلف.', 'sedrazavi'),
                'version' => '2.6.0',
                'author' => 'Media Studio',
                'accentColor' => '#EC4899',
                'presetId' => 'video_media',
                'cptCount' => 3,
                'shortcodes' => 8,
            ),
            'creative-agency' => array(
                'id' => 'creative-agency',
                'title' => __('پورتفولیو و آژانس خلاق دیجیتال (SedRazavi Creative Studio)', 'sedrazavi'),
                'category' => 'creative',
                'categoryLabel' => __('طراحی و دیزاین', 'sedrazavi'),
                'description' => __('طراحی مینیمال و نئومورفیک، بنتوگرید نمونه‌کارها، شوکیس انیمیشن‌دار پروژه‌ها و پنل ثبت سفارش هوشمند.', 'sedrazavi'),
                'version' => '1.8.5',
                'author' => 'Design Studio',
                'accentColor' => '#F59E0B',
                'presetId' => 'web_agency',
                'cptCount' => 4,
                'shortcodes' => 10,
            ),
        );
    }

    public function ajax_fetch_catalog() {
        if (!current_user_can('install_themes')) {
            wp_send_json_error(array('message' => __('دسترسی مشاهده کاتالوگ پوسته‌ها را ندارید.', 'sedrazavi')), 403);
        }

        $items = $this->get_catalog_items();
        wp_send_json_success(array('items' => $items, 'total' => count($items)));
    }

    /**
     * Generate a minimal standalone starter theme from a built-in preset.
     * Existing theme directories are never overwritten.
     */
    public function ajax_generate_standalone_theme() {
        check_ajax_referer('sedrazavi_security_nonce', 'nonce');

        if (!current_user_can('install_themes')) {
            wp_send_json_error(array('message' => __('دسترسی نصب پوسته مورد نیاز است.', 'sedrazavi')), 403);
        }

        if (!function_exists('WP_Filesystem')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }

        $preset_key = isset($_POST['preset_key']) ? sanitize_key(wp_unslash($_POST['preset_key'])) : '';
        $catalog = $this->get_catalog_items();
        if (!$preset_key || !isset($catalog[$preset_key])) {
            wp_send_json_error(array('message' => __('صنف مورد نظر در فهرست مجاز یافت نشد.', 'sedrazavi')), 404);
        }

        $item = $catalog[$preset_key];
        $slug = 'sedrazavi-' . sanitize_title($item['id']) . '-theme';
        $theme_root = get_theme_root();
        $theme_dir = trailingslashit($theme_root) . $slug;

        if (file_exists($theme_dir)) {
            wp_send_json_error(array('message' => __('پوشه این پوسته از قبل وجود دارد؛ برای جلوگیری از بازنویسی، عملیات متوقف شد.', 'sedrazavi')), 409);
        }

        if (!wp_mkdir_p($theme_dir)) {
            wp_send_json_error(array('message' => __('ساخت پوشه پوسته ناموفق بود. دسترسی نوشتن سرور را بررسی کنید.', 'sedrazavi')), 500);
        }

        $style_content = "/*\n"
            . "Theme Name: " . sanitize_text_field($item['title']) . " (Starter)\n"
            . "Theme URI: https://sedrazavi.ir\n"
            . "Description: " . sanitize_text_field($item['description']) . "\n"
            . "Author: " . sanitize_text_field($item['author']) . "\n"
            . "Version: " . sanitize_text_field($item['version']) . "\n"
            . "Text Domain: " . sanitize_key($slug) . "\n"
            . "*/\n\n"
            . ":root { --sr-accent: " . sanitize_hex_color($item['accentColor']) . "; }\n"
            . "*,*::before,*::after{box-sizing:border-box}\n"
            . "html{line-height:1.6;-webkit-text-size-adjust:100%}\n"
            . "body{margin:0;font-family:system-ui,-apple-system,'Segoe UI',sans-serif;background:#f8fafc;color:#0f172a}\n"
            . "img{max-width:100%;height:auto}\n"
            . ".site-main{width:min(100% - 2rem,1200px);margin-inline:auto;padding-block:2rem}\n"
            . "@media(max-width:600px){.site-main{width:min(100% - 1.25rem,1200px);padding-block:1.25rem}}\n";

        $header_php = "<?php if (!defined('ABSPATH')) { exit; } ?><!doctype html>\n<html <?php language_attributes(); ?> dir=\"<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>\">\n<head>\n<meta charset=\"<?php bloginfo('charset'); ?>\">\n<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n<?php wp_head(); ?>\n</head>\n<body <?php body_class('sr-standalone-theme'); ?>>\n<?php wp_body_open(); ?>\n";
        $footer_php = "<?php if (!defined('ABSPATH')) { exit; } wp_footer(); ?>\n</body>\n</html>\n";
        $index_php = "<?php if (!defined('ABSPATH')) { exit; } get_header(); ?>\n<main id=\"primary\" class=\"site-main\">\n<?php if (have_posts()) : while (have_posts()) : the_post(); ?>\n<article <?php post_class(); ?>><h1><?php the_title(); ?></h1><?php the_content(); ?></article>\n<?php endwhile; else : ?><p><?php esc_html_e('محتوایی برای نمایش وجود ندارد.', 'sedrazavi'); ?></p><?php endif; ?>\n</main>\n<?php get_footer(); ?>\n";
        $functions_content = "<?php\nif (!defined('ABSPATH')) { exit; }\n"
            . "add_action('after_setup_theme', function () {\n"
            . "    add_theme_support('title-tag');\n"
            . "    add_theme_support('post-thumbnails');\n"
            . "    add_theme_support('responsive-embeds');\n"
            . "    add_theme_support('html5', array('search-form','comment-form','gallery','caption','style','script'));\n"
            . "    register_nav_menus(array('primary' => __('منوی اصلی', ' . "'" . sanitize_key($slug) . "'" . ')));\n"
            . "});\n"
            . "add_action('wp_enqueue_scripts', function () {\n"
            . "    wp_enqueue_style('" . sanitize_key($slug) . "-style', get_stylesheet_uri(), array(), '" . sanitize_text_field($item['version']) . "');\n"
            . "});\n";

        $files = array(
            'style.css' => $style_content,
            'header.php' => $header_php,
            'footer.php' => $footer_php,
            'index.php' => $index_php,
            'functions.php' => $functions_content,
        );

        $written = array();
        foreach ($files as $filename => $contents) {
            $target = trailingslashit($theme_dir) . $filename;
            $result = file_put_contents($target, $contents, LOCK_EX);
            if (false === $result) {
                foreach ($written as $created_file) {
                    if (file_exists($created_file)) {
                        wp_delete_file($created_file);
                    }
                }
                if (is_dir($theme_dir)) {
                    @rmdir($theme_dir);
                }
                wp_send_json_error(array('message' => __('نوشتن فایل‌های پوسته ناموفق بود؛ فایل‌های ایجادشده پاک‌سازی شدند.', 'sedrazavi')), 500);
            }
            $written[] = $target;
        }

        wp_send_json_success(array(
            'message' => sprintf(__('پوسته آغازگر «%s» ساخته شد. این خروجی یک اسکلت مستقل است و پیش از تحویل مشتری باید محتوای تخصصی، آزمون و بازبینی شود.', 'sedrazavi'), $item['title']),
            'folder' => $slug,
            'preset' => $item['presetId'],
            'files' => array_keys($files),
            'theme_path' => $theme_dir,
            'is_starter' => true,
        ));
    }
}

function sedrazavi_cloud_catalog() {
    return SedRazavi_Cloud_Catalog::get_instance();
}

sedrazavi_cloud_catalog();
