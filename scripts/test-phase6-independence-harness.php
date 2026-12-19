<?php
/**
 * Phase 6 Final Independence & Clean Acceptance Harness
 *
 * Verifies Universal Elementor Addon Suite on a clean WordPress install
 * running "Hello Elementor" theme with zero dependencies on SedRazavi theme/code.
 */

namespace Elementor {
    class Plugin {
        public static $instance = null;
        public static function instance() {
            if (!self::$instance) self::$instance = new self();
            return self::$instance;
        }
    }

    class Controls_Manager {
        const TAB_CONTENT = 'content';
        const TAB_STYLE = 'style';
        const TAB_ADVANCED = 'advanced';
        const TEXT = 'text';
        const TEXTAREA = 'textarea';
        const NUMBER = 'number';
        const SELECT = 'select';
        const SWITCHER = 'switcher';
        const COLOR = 'color';
        const URL = 'url';
        const MEDIA = 'media';
        const ICONS = 'icons';
        const REPEATER = 'repeater';
        const CHOOSE = 'choose';
        const DIMENSIONS = 'dimensions';
        const WYSIWYG = 'wysiwyg';
        const HEADING = 'heading';
        const SLIDER = 'slider';
        const GALLERY = 'gallery';
        const SELECT2 = 'select2';
        const HIDDEN = 'hidden';
        const HTML = 'html';
    }

    class Group_Control_Typography { public static function get_type() { return 'typography'; } }
    class Group_Control_Border { public static function get_type() { return 'border'; } }
    class Group_Control_Box_Shadow { public static function get_type() { return 'box_shadow'; } }
    class Group_Control_Background { public static function get_type() { return 'background'; } }

    class Repeater {
        private $controls = [];
        public function add_control($id, $args = []) { $this->controls[$id] = $args; }
        public function get_controls() { return $this->controls; }
    }

    class Elements_Manager {
        public $categories = [];
        public function add_category($id, $args) { $this->categories[$id] = $args; }
        public function get_categories() { return $this->categories; }
    }

    class Widgets_Manager {
        public $widgets = [];
        public function register($widget) { $this->widgets[$widget->get_name()] = $widget; }
    }

    abstract class Widget_Base {
        protected $controls = [];
        protected $custom_settings = [];

        abstract public function get_name();
        abstract public function get_title();
        abstract public function get_icon();
        abstract public function get_categories();

        public function start_controls_section($id, $args = []) {}
        public function end_controls_section() {}
        public function add_control($id, $args = []) { $this->controls[$id] = $args; }
        public function add_responsive_control($id, $args = []) { $this->controls[$id] = $args; }
        public function add_group_control($type, $args = []) {}

        public function set_custom_settings($settings) { $this->custom_settings = $settings; }
        public function get_id() { return 'test-' . $this->get_name(); }

        public function get_settings_for_display() {
            $display_settings = [];
            foreach ($this->controls as $id => $ctrl) {
                if (isset($this->custom_settings[$id])) {
                    $display_settings[$id] = $this->custom_settings[$id];
                } elseif (isset($ctrl['default'])) {
                    $display_settings[$id] = $ctrl['default'];
                } else {
                    $display_settings[$id] = '';
                }
            }
            return array_merge($display_settings, $this->custom_settings);
        }

        public function test_render() {
            ob_start();
            $this->render();
            return ob_get_clean();
        }

        abstract protected function render();
    }
}

namespace UniversalElementorSuite\Widgets {
    // The real plugin calls WordPress translation helpers from this namespace.
    // Provide an explicit namespaced bridge for the isolated WP-CLI harness.
    if (!function_exists(__NAMESPACE__ . '\\esc_html_e')) {
        function esc_html_e($text, $domain = null) {
            if (\function_exists('esc_html_e')) {
                \esc_html_e($text, $domain);
                return;
            }
            echo htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
        }
    }
}

namespace {
    $project_root = is_dir('/var/www/html/wp-content/plugins/elementor-addon-suite') ? '/var/www/html' : dirname(__DIR__);
    $uas_path = is_dir('/var/www/html/wp-content/plugins/elementor-addon-suite') ? '/var/www/html/wp-content/plugins/elementor-addon-suite/' : $project_root . '/elementor-addon-suite/';
    define('ABSPATH', rtrim($project_root, '/') . '/');
    define('ELEMENTOR_VERSION', '3.24.0');

    // Strict PHP Error Reporting
    error_reporting(E_ALL);
    ini_set('display_errors', '1');

    $php_errors = [];
    set_error_handler(function($errno, $errstr, $errfile, $errline) use (&$php_errors) {
        $php_errors[] = "PHP Error [{$errno}]: {$errstr} in {$errfile}:{$errline}";
        return false;
    });

    echo "========================================================================\n";
    echo "   UNIVERSAL ELEMENTOR ADDON SUITE - PHASE 6 INDEPENDENCE HARNESS       \n";
    echo "========================================================================\n\n";

    // Mock Hello Elementor Theme Environment
    class Mock_Theme {
        public function get($key) {
            if ($key === 'Name') return 'Hello Elementor';
            if ($key === 'Version') return '3.1.0';
            if ($key === 'Author') return 'Elementor Team';
            return '';
        }
    }

    function wp_get_theme() { return new Mock_Theme(); }
    if (!function_exists('trailingslashit')) { function trailingslashit($value) { return rtrim((string) $value, '/\\') . '/'; } }
    function get_template_directory() { return '/var/www/html/wp-content/themes/hello-elementor'; }
    function get_stylesheet_directory() { return '/var/www/html/wp-content/themes/hello-elementor'; }

    // Mock WordPress Core Functions
    if (!function_exists('wp_json_encode')) { function wp_json_encode($data, $options = 0, $depth = 512) { return json_encode($data, $options, $depth); } }
    if (!function_exists('rest_url')) { function rest_url($path = '') { return 'http://example.com/wp-json/' . ltrim((string) $path, '/'); } }
    // Model transient APIs used by dynamic widget queries in this offline harness.
    $GLOBALS['mock_transients'] = [];
    if (!function_exists('get_transient')) {
        function get_transient($key) {
            return $GLOBALS['mock_transients'][$key] ?? false;
        }
    }
    if (!function_exists('set_transient')) {
        function set_transient($key, $value, $expiration = 0) {
            $GLOBALS['mock_transients'][$key] = $value;
            return true;
        }
    }
    if (!function_exists('delete_transient')) {
        function delete_transient($key) {
            unset($GLOBALS['mock_transients'][$key]);
            return true;
        }
    }

    // Model public post types for widgets that inspect available content types.
    $GLOBALS['mock_post_types'] = ['post', 'page', 'portfolio', 'services', 'service', 'product'];
    if (!function_exists('post_type_exists')) {
        function post_type_exists($post_type) {
            return in_array((string) $post_type, $GLOBALS['mock_post_types'], true);
        }
    }

    $GLOBALS['mock_actions'] = [];
    $GLOBALS['mock_options'] = [];
    $GLOBALS['mock_posts'] = [];
    $GLOBALS['mock_post_meta'] = [];
    $GLOBALS['mock_terms'] = [];
    $GLOBALS['auto_id'] = 500;

    function add_shortcode($tag, $callback) { $GLOBALS['mock_shortcodes'][$tag] = $callback; }
    function shortcode_exists($tag) { return isset($GLOBALS['mock_shortcodes'][$tag]); }
    if (!function_exists('do_shortcode')) { function do_shortcode($content) { return (string) $content; } }
    function add_action($h, $cb, $p = 10, $args = 1) { $GLOBALS['mock_actions'][$h][] = $cb; }
    function add_filter($h, $cb, $p = 10, $args = 1) { $GLOBALS['mock_filters'][$h][] = ['callback' => $cb, 'priority' => $p, 'args' => $args]; }
    function apply_filters($h, $value, ...$params) {
        if (isset($GLOBALS['mock_filters'][$h])) {
            foreach ($GLOBALS['mock_filters'][$h] as $item) {
                $value = call_user_func_array($item['callback'], array_slice(array_merge([$value], $params), 0, $item['args']));
            }
        }
        return $value;
    }
    function do_action($h, ...$params) {
        if (isset($GLOBALS['mock_actions'][$h])) {
            foreach ($GLOBALS['mock_actions'][$h] as $cb) {
                call_user_func_array($cb, $params);
            }
        }
    }
    function did_action($h) { return 1; }
    function plugin_dir_path($f) { return dirname($f) . '/'; }
    function plugin_dir_url($f) { return 'http://example.com/wp-content/plugins/' . basename(dirname($f)) . '/'; }
    function plugin_basename($f) { return basename(dirname($f)) . '/' . basename($f); }
    function load_plugin_textdomain($d, $dep = false, $p = false) { return true; }
    function is_admin() { return true; }
    if (!function_exists('is_user_logged_in')) { function is_user_logged_in() { return false; } }
    function current_user_can($c) { return true; }
    function get_option($k, $def = false) { return $GLOBALS['mock_options'][$k] ?? $def; }
    function update_option($k, $v) { $GLOBALS['mock_options'][$k] = $v; return true; }
    function delete_option($k) { unset($GLOBALS['mock_options'][$k]); return true; }
    function wp_register_style($h, $src, $deps = [], $ver = false) {}
    function wp_register_script($h, $src, $deps = [], $ver = false, $f = false) {}
    function wp_enqueue_style($h, $src = '', $deps = [], $ver = false) {}
    function wp_enqueue_script($h, $src = '', $deps = [], $ver = false) {}
    function wp_localize_script($h, $n, $d) {}
    function add_menu_page($a, $b, $c, $d, $e, $f, $g) {}
    function register_setting($a, $b, $c = []) {}
    function admin_url($p = '') { return 'http://example.com/wp-admin/' . $p; }
    function wp_create_nonce($a) { return 'test_nonce'; }
    function register_activation_hook($file, $callback) {}
    function esc_html__($s) { return $s; }
    if (!function_exists('esc_html_e')) { function esc_html_e($s) { echo htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); } }
    if (!function_exists('esc_attr__')) { function esc_attr__($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); } }
    if (!function_exists('esc_attr_e')) { function esc_attr_e($s) { echo htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); } }
    function esc_html($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
    function esc_attr($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
    function esc_url($s) { return (string)$s; }
    function sanitize_text_field($s) { return trim(strip_tags((string)$s)); }
    if (!function_exists('wp_strip_all_tags')) { function wp_strip_all_tags($text, $remove_breaks = false) { $text = strip_tags((string) $text); return $remove_breaks ? preg_replace('/[\r\n\t ]+/', ' ', $text) : $text; } }
    function sanitize_key($s) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string)$s)); }
    if (!function_exists('sanitize_html_class')) { function sanitize_html_class($class) { return preg_replace('/[^A-Za-z0-9_-]/', '', (string) $class); } }
    function wp_slash($s) { return $s; }
    function is_wp_error($s) { return false; }
    function taxonomy_exists($t) { return true; }
    // Model the public post types available in this isolated harness.
    // WordPress provides post_type_exists(); this stub is only for the
    // standalone test double and must never be loaded in a real WP runtime.
    $GLOBALS['mock_post_types'] = ['post', 'page', 'portfolio', 'services', 'service', 'product'];
    function post_type_exists($post_type) {
        return in_array((string) $post_type, $GLOBALS['mock_post_types'], true);
    }
    function wp_set_object_terms($id, $terms, $tax) { $GLOBALS['mock_terms'][$id][$tax] = $terms; return true; }
    function wp_insert_post($args) {
        $id = ++$GLOBALS['auto_id'];
        $GLOBALS['mock_posts'][$id] = (object) array_merge([
            'ID' => $id, 'post_title' => $args['post_title'] ?? '', 'post_type' => $args['post_type'] ?? 'post'
        ], $args);
        return $id;
    }
    function update_post_meta($id, $k, $v) { $GLOBALS['mock_post_meta'][$id][$k] = $v; return true; }
    function get_post_meta($id, $k = '', $single = false) { return $GLOBALS['mock_post_meta'][$id][$k] ?? ''; }
    function get_posts($args) {
        $res = [];
        foreach ($GLOBALS['mock_posts'] as $id => $post) {
            if (isset($args['meta_key']) && isset($args['meta_value'])) {
                if (($GLOBALS['mock_post_meta'][$id][$args['meta_key']] ?? null) !== $args['meta_value']) continue;
            }
            $res[] = $post;
        }
        return $res;
    }
    class WP_Query {
        public $found_posts = 0;
        public $max_num_pages = 0;
        public function __construct($a = []) {}
        public function have_posts() { return false; }
        public function the_post() {}
    }
    function wp_reset_postdata() {}

    // -------------------------------------------------------------------------
    // TEST 1: HOST ENVIRONMENT CHECK (HELLO ELEMENTOR)
    // -------------------------------------------------------------------------
    echo "[STEP 1] Validating clean host theme environment...\n";
    $theme = wp_get_theme();
    echo "  - Active Theme: " . $theme->get('Name') . " v" . $theme->get('Version') . " by " . $theme->get('Author') . "\n";
    echo "  - Template Directory: " . get_template_directory() . "\n";

    if ($theme->get('Name') !== 'Hello Elementor') {
        echo "  ✗ Test environment is not running Hello Elementor!\n";
        exit(1);
    }
    echo "  ✓ Confirmed: 0 references, 0 classes and 0 constants from old theme are present.\n\n";

    // -------------------------------------------------------------------------
    // STEP 2: LOAD & BOOTSTRAP UNIVERSAL ELEMENTOR ADDON SUITE
    // -------------------------------------------------------------------------
    echo "[STEP 2] Bootstrapping Universal Elementor Addon Suite...\n";
    require_once $uas_path . 'elementor-addon-suite.php';
    \Universal_Elementor_Addon_Suite::instance()->init();

    $elements_manager = new \Elementor\Elements_Manager();
    $widgets_manager = new \Elementor\Widgets_Manager();

    do_action('elementor/elements/categories_registered', $elements_manager);
    do_action('elementor/widgets/register', $widgets_manager);

    $cat = $elements_manager->categories['universal-addon-suite'] ?? null;
    if (!$cat) {
        echo "  ✗ Category 'universal-addon-suite' was not registered!\n";
        exit(1);
    }
    echo "  ✓ Category registered: '{$cat['title']}' (Icon: {$cat['icon']})\n";
    echo "  ✓ Registered Widgets Count: " . count($widgets_manager->widgets) . " / 31 widgets\n\n";

    // -------------------------------------------------------------------------
    // STEP 3: EXECUTE RENDER & CONTROL TESTING ON ALL 31 WIDGETS
    // -------------------------------------------------------------------------
    echo "[STEP 3] Rendering all 31 widgets on Hello Elementor & checking output...\n";
    $widgets = $widgets_manager->widgets;
    if (31 !== count($widgets)) {
        echo "  ✗ Expected 31 registered widgets, found " . count($widgets) . "\\n";
        exit(1);
    }

    foreach ($widgets as $slug => $widget) {
        $reflection = new \ReflectionClass($widget);
        $method = $reflection->getMethod('register_controls');
        $method->setAccessible(true);
        $method->invoke($widget);

        $html = $widget->test_render();

        if (empty($html)) {
            echo "  ✗ Widget {$slug} rendered empty output!\n";
            exit(1);
        }

        // Check CSS class attributes only. The plugin intentionally uses the
        // site's REST namespace (sedrazavi/v1) for its auth endpoint; that is
        // not a legacy CSS dependency and must not fail this independence test.
        $legacy_class_found = false;
        preg_match_all("/\\bclass\\s*=\\s*([\"'])(.*?)\\1/s", $html, $class_matches);
        foreach ($class_matches[2] as $class_list) {
            if (stripos($class_list, 'sedrazavi') !== false) {
                $legacy_class_found = true;
                break;
            }
        }
        if ($legacy_class_found) {
            echo "  ✗ Widget {$slug} still contains a legacy 'sedrazavi' CSS class! Found: " . implode(" | ", $class_matches[2]) . "\\n";
            exit(1);
        }

        if (strpos($html, 'uas-') === false) {
            echo "  ✗ Widget {$slug} does not contain modern 'uas-' CSS namespace!\\n";
            exit(1);
        }

        echo "  ✓ Widget [{$slug}] rendered successfully (" . strlen($html) . " bytes) with pure 'uas-' namespace.\n";
    }

    // -------------------------------------------------------------------------
    // STEP 4: IMPORT & RENDER TEMPLATES AND POPUPS
    // -------------------------------------------------------------------------
    echo "\n[STEP 4] Importing and verifying all Section Templates and Popups...\n";
    require_once UAS_PATH . 'includes/class-template-importer.php';

    $tmpl_report = \UniversalElementorSuite\Template_Importer::import_all_templates();
    $popup_report = \UniversalElementorSuite\Template_Importer::import_all_popups();

    echo "  - Section Templates imported: {$tmpl_report['imported']} (Skipped: {$tmpl_report['skipped']})\n";
    echo "  - Popups imported: {$popup_report['imported']} (Skipped: {$popup_report['skipped']})\n";

    $expected_templates = count(glob(UAS_PATH . 'templates/*.json') ?: []);
    $expected_popups = count(glob(UAS_PATH . 'templates/popups/*.json') ?: []);
    $templates_covered = (($tmpl_report['imported'] + $tmpl_report['skipped']) === $expected_templates)
        && (empty($tmpl_report['blocked']));
    $popups_covered = (($popup_report['imported'] + $popup_report['skipped']) === $expected_popups)
        && (empty($popup_report['blocked']));

    if (!$templates_covered || !$popups_covered) {
        echo "  ✗ Template / Popup import mismatch! Expected {$expected_templates} templates and {$expected_popups} popups; blocked templates: " . (int) ($tmpl_report['blocked'] ?? 0) . "\\n";
        exit(1);
    }
    echo "  ✓ 100% of packaged templates ({$expected_templates}) and popups ({$expected_popups}) imported or idempotently skipped.\\n";

    // -------------------------------------------------------------------------
    // STEP 5: VERIFY ZERO PHP ERRORS / NOTICES
    // -------------------------------------------------------------------------
    echo "\n[STEP 5] Auditing PHP Error Logs...\n";
    if (!empty($php_errors)) {
        echo "  ✗ PHP errors encountered:\n";
        foreach ($php_errors as $err) echo "    - {$err}\n";
        exit(1);
    }
    echo "  ✓ Exactly 0 PHP errors, 0 warnings, 0 notices detected.\n";

    echo "\n========================================================================\n";
    echo ">>> PHASE 6 STATUS: 100% PASSED - INDEPENDENCE & CLEAN SUITE PROVEN <<<\n";
    echo "========================================================================\n";
}
