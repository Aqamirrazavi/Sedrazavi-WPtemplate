<?php
/**
 * Build the disposable Elementor project kit used by the WordPress E2E suite.
 *
 * @package SedRazavi_E2E
 */

if (!defined('ABSPATH') || !class_exists('UniversalElementorSuite' . chr(92) . 'Package_Manager')) {
    fwrite(STDERR, "Site A custom bundle build failed: package manager is unavailable.\n");
    exit(1);
}

$manager = \UniversalElementorSuite\Package_Manager::instance();
$result = $manager->build_custom_project_bundle(array(
    'project_name'       => 'E2E Legal Sovereign Kit',
    'project_slug'       => 'e2e-legal-sovereign-kit',
    'selected_widgets'   => array('hero', 'pricing_switcher', 'case_timeline'),
    'selected_templates' => array('template-case-timeline'),
    'selected_blocks'    => array('sovereign-section', 'sovereign-badge'),
    'selected_cpts'      => array('portfolio', 'services'),
    'design_tokens'      => array(
        'primary_color'   => '#D4AF37',
        'secondary_color' => '#0B132B',
        'font_family'     => 'Vazirmatn',
    ),
    'niche' => 'legal',
));

if (empty($result['success']) || empty($result['zip_path']) || !is_file($result['zip_path']) || !is_readable($result['zip_path'])) {
    fwrite(STDERR, "Site A custom bundle build failed: " . wp_json_encode($result) . "\n");
    exit(1);
}

echo $result['zip_path'];
