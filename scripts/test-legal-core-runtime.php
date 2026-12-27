<?php
/**
 * Live WordPress integration tests for the standalone Legal Core plugin.
 * Run only in the disposable productization E2E container.
 */
if (!defined('ABSPATH') || !class_exists('SRLC_Access_Control')) {
    fwrite(STDERR, "Legal Core E2E: WordPress or Legal Core is not loaded.\n");
    exit(1);
}

require_once ABSPATH . 'wp-admin/includes/user.php';

$failures = [];
$assert = static function ($condition, $message) use (&$failures) {
    if ($condition) {
        echo "PASS: {$message}\n";
    } else {
        fwrite(STDERR, "FAIL: {$message}\n");
        $failures[] = $message;
    }
};

$case_type = get_post_type_object('sr_legal_case');
$assert($case_type && !$case_type->public && !$case_type->publicly_queryable && !$case_type->show_in_rest, 'case CPT is private and not exposed through public REST');
$assert(post_type_exists('sr_legal_service') && post_type_exists('sr_legal_consult'), 'legal service and canonical consultation CPTs are registered');
$assert(!isset(rest_get_server()->get_routes()['/wp/v2/sr_legal_case']), 'case CPT is not registered as a public wp/v2 REST route');

$admin_id = get_current_user_id();
$make_user = static function ($suffix, $role) {
    $id = wp_insert_user([
        'user_login' => 'srlc_' . $suffix . '_' . wp_generate_password(6, false, false),
        'user_email' => 'srlc_' . $suffix . '_' . wp_generate_password(6, false, false) . '@example.invalid',
        'user_pass' => wp_generate_password(32, true, true),
        'role' => $role,
    ]);
    if (is_wp_error($id)) {
        throw new RuntimeException($id->get_error_message());
    }
    return (int) $id;
};

$client_a = $make_user('client_a', 'legal_client');
$client_b = $make_user('client_b', 'legal_client');
$attorney_a = $make_user('attorney_a', 'associate_attorney');
$attorney_b = $make_user('attorney_b', 'associate_attorney');
$assistant_a = $make_user('assistant_a', 'paralegal');
$senior = $make_user('senior', 'senior_attorney');

$case_a = wp_insert_post([
    'post_type' => 'sr_legal_case',
    'post_status' => 'private',
    'post_title' => 'SRLC E2E Case A',
    'post_author' => $admin_id,
], true);
$case_b = wp_insert_post([
    'post_type' => 'sr_legal_case',
    'post_status' => 'private',
    'post_title' => 'SRLC E2E Case B',
    'post_author' => $admin_id,
], true);
if (is_wp_error($case_a) || is_wp_error($case_b)) {
    throw new RuntimeException('Unable to create isolated legal case fixtures.');
}
update_post_meta($case_a, '_srlc_client_user_id', $client_a);
update_post_meta($case_a, '_srlc_assigned_attorney_id', $attorney_a);
update_post_meta($case_a, '_srlc_assistant_user_id', $assistant_a);
update_post_meta($case_b, '_srlc_client_user_id', $client_b);
update_post_meta($case_b, '_srlc_assigned_attorney_id', $attorney_b);

$assert(user_can($client_a, 'read_post', $case_a), 'assigned client can read their own case');
$assert(!user_can($client_a, 'read_post', $case_b), 'client cannot read another client case by direct object ID');
$assert(user_can($attorney_a, 'read_post', $case_a) && user_can($attorney_a, 'edit_post', $case_a), 'assigned attorney can read and edit the assigned case');
$assert(!user_can($attorney_b, 'read_post', $case_a), 'unassigned attorney cannot read another attorney case');
$assert(user_can($assistant_a, 'read_post', $case_a), 'assigned paralegal can read the assigned case');
$assert(!user_can($client_a, 'edit_post', $case_a) && !user_can($client_a, 'delete_post', $case_a), 'client cannot edit or delete a case');
$assert(!user_can($attorney_a, 'delete_post', $case_a), 'associate attorney cannot delete a case');
$assert(user_can($senior, 'read_post', $case_a) && user_can($senior, 'read_post', $case_b), 'senior attorney with oversight capability can read all cases');

$visible_case_ids = static function ($user_id) {
    wp_set_current_user((int) $user_id);
    wp_cache_flush();
    $query = new WP_Query([
        'post_type' => 'sr_legal_case',
        'post_status' => ['private'],
        'posts_per_page' => -1,
        'fields' => 'ids',
        'suppress_filters' => false,
        'no_found_rows' => true,
    ]);
    return array_map('intval', $query->posts);
};

$client_a_cases = $visible_case_ids($client_a);
$client_b_cases = $visible_case_ids($client_b);
$attorney_a_cases = $visible_case_ids($attorney_a);
$senior_cases = $visible_case_ids($senior);
$anonymous_cases = $visible_case_ids(0);

$assert($client_a_cases === [(int) $case_a], 'WP_Query returns only the client owned case');
$assert($client_b_cases === [(int) $case_b], 'WP_Query isolates a second client from the first client case');
$assert($attorney_a_cases === [(int) $case_a], 'WP_Query returns only the assigned attorney case');
$assert(count($senior_cases) === 2, 'senior attorney query can list both assigned legal cases');
$assert($anonymous_cases === [], 'anonymous WP_Query cannot enumerate private legal cases');

wp_set_current_user($admin_id);
$rest_request = new WP_REST_Request('GET', '/wp/v2/sr_legal_case');
$rest_response = rest_do_request($rest_request);
$assert($rest_response->get_status() === 404, 'WordPress REST API does not expose private case collection');

wp_delete_post((int) $case_a, true);
wp_delete_post((int) $case_b, true);
foreach ([$client_a, $client_b, $attorney_a, $attorney_b, $assistant_a, $senior] as $user_id) {
    wp_delete_user($user_id);
}
wp_set_current_user($admin_id);

if ($failures) {
    fwrite(STDERR, count($failures) . " Legal Core runtime assertion(s) failed.\n");
    exit(1);
}
echo "PASS: Legal Core WordPress runtime authorization suite completed.\n";
