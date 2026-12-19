<?php
/**
 * Live WordPress catalog acceptance test.
 *
 * Run inside an initialized WordPress + Elementor process with:
 * wp eval-file /scripts/test-elementor-catalog-runtime.php
 */

if (!defined('ABSPATH')) {
    fwrite(STDERR, "FAIL: WordPress bootstrap is not loaded.\\n");
    exit(1);
}

$failures = [];
$report = static function ($label, $passed) use (&$failures) {
    echo ($passed ? "PASS: " : "FAIL: ") . $label . PHP_EOL;
    if (!$passed) {
        $failures[] = $label;
    }
};

$elementor_ready = did_action('elementor/loaded') && class_exists('\\Elementor\\Plugin');
$report('Elementor Free is loaded in the live WordPress runtime', $elementor_ready);

$registered_widgets = [];
if ($elementor_ready && isset(\\Elementor\\Plugin::$instance->widgets_manager)) {
    $registered_widgets = \\Elementor\\Plugin::$instance->widgets_manager->get_widget_types();
}
$custom_widgets = array_values(array_filter(array_keys($registered_widgets), static function ($name) {
    return 0 === strpos((string) $name, 'uas_');
}));
sort($custom_widgets);
$report('All 31 UAS Elementor widgets are registered (found ' . count($custom_widgets) . ')', 31 === count($custom_widgets));

$registered_blocks = class_exists('WP_Block_Type_Registry')
    ? WP_Block_Type_Registry::get_instance()->get_all_registered()
    : [];
$custom_blocks = array_values(array_filter(array_keys($registered_blocks), static function ($name) {
    return 0 === strpos((string) $name, 'sedrazavi/');
}));
sort($custom_blocks);
$report('All 7 native Gutenberg blocks are registered (found ' . count($custom_blocks) . ')', 7 === count($custom_blocks));

$template_root = WP_PLUGIN_DIR . '/elementor-addon-suite/templates';
$template_files = array_merge(
    glob($template_root . '/*.json') ?: [],
    glob($template_root . '/popups/*.json') ?: []
);
$report('Template catalog contains 33 JSON artifacts (found ' . count($template_files) . ')', 33 === count($template_files));

$valid_templates = 0;
foreach ($template_files as $template_file) {
    $raw = file_get_contents($template_file);
    $template = is_string($raw) ? json_decode($raw, true) : null;
    if (
        is_array($template) &&
        !empty($template['title']) &&
        !empty($template['type']) &&
        isset($template['content']) &&
        is_array($template['content'])
    ) {
        $valid_templates++;
    } else {
        $report('Valid Elementor template schema: ' . basename($template_file), false);
    }
}
$report('All catalog JSON files have Elementor title/type/content structure (' . $valid_templates . '/' . count($template_files) . ')', count($template_files) > 0 && $valid_templates === count($template_files));

if ($failures) {
    fwrite(STDERR, PHP_EOL . count($failures) . " catalog runtime assertion(s) failed." . PHP_EOL);
    exit(1);
}

echo PHP_EOL . "PASS: Elementor catalog runtime checks completed." . PHP_EOL;
