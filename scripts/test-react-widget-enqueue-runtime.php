<?php
/**
 * Verify React-based Elementor widgets enqueue the runtime from Elementor post meta.
 * Run in a clean WordPress runtime after activating the SedRazavi theme.
 */
function sr_react_enqueue_assert($condition, $message) {
    if (!$condition) {
        fwrite(STDERR, "FAIL: " . $message . PHP_EOL);
        exit(1);
    }
}

sr_react_enqueue_assert(function_exists('enqueue_react_assets'), 'Theme React enqueue function must be loaded.');
$test_page_id = wp_insert_post(array(
    'post_type' => 'page',
    'post_status' => 'publish',
    'post_title' => 'React widget enqueue acceptance fixture',
    'post_content' => '',
), true);
sr_react_enqueue_assert(!is_wp_error($test_page_id) && $test_page_id > 0, 'Temporary Elementor fixture page created.');

$elementor_data = array(
    array(
        'id' => 'reactfixture1',
        'elType' => 'widget',
        'widgetType' => 'uas_email_otp',
        'settings' => array(),
        'elements' => array(),
    ),
);
update_post_meta($test_page_id, '_elementor_data', wp_json_encode($elementor_data));
$GLOBALS['post'] = get_post($test_page_id);
setup_postdata($GLOBALS['post']);
wp_set_current_user(get_current_user_id());

enqueue_react_assets();
$scripts = wp_scripts();
sr_react_enqueue_assert(in_array('sedrazavi-react-bundle-js', (array) $scripts->queue, true), 'React bundle must enqueue when a React Elementor widget exists only in _elementor_data.');
sr_react_enqueue_assert(in_array('sedrazavi-react-mount-engine', (array) $scripts->queue, true), 'React mount engine must enqueue for Elementor React widgets.');

wp_reset_postdata();
wp_delete_post($test_page_id, true);
echo "PASS: Elementor React widget post-meta detection enqueues the bundle and mount engine." . PHP_EOL;
