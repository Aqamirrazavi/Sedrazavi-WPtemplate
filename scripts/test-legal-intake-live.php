<?php
/**
 * Live legal intake, triage and booking persistence checks for disposable WordPress CI.
 */
if (!defined('ABSPATH') || !class_exists('SedRazavi_Legal_Intake_Appointments')) {
    fwrite(STDERR, "Legal intake E2E: companion module is not loaded.\n");
    exit(1);
}
require_once ABSPATH . 'wp-admin/includes/user.php';
function sr_legal_e2e_assert($condition, $message) {
    if (!$condition) {
        fwrite(STDERR, "FAIL: " . $message . "\n");
        exit(1);
    }
    echo "PASS: " . $message . "\n";
}
sr_legal_e2e_assert(class_exists('SedRazavi_Demo_Importer', false), 'Companion bootstrap loads the demo importer class');
require ABSPATH . 'wp-content/plugins/sedrazavi-companion/includes/class-demo-importer.php';
sr_legal_e2e_assert(class_exists('SedRazavi_Demo_Importer', false), 'demo importer remains load-safe after a repeated include');
global $wpdb;
// Private vault schema and one-time token semantics must work even when the
// operator has not configured the off-webroot directory yet.
sr_legal_e2e_assert(class_exists('SedRazavi_Legal_Private_Storage'), 'private legal storage adapter is loaded');
$vault = SedRazavi_Legal_Private_Storage::get_instance();
$vault->maybe_install_schema();
$vault_documents_table = $vault->documents_table();
$vault_tokens_table = $vault->tokens_table();
foreach ([$vault_documents_table, $vault_tokens_table] as $vault_table) {
    $vault_found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $vault_table));
    sr_legal_e2e_assert($vault_found === $vault_table, 'private vault schema exists: ' . $vault_table);
}
if (!defined('SEDRAZAVI_PRIVATE_VAULT_DIR')) {
    sr_legal_e2e_assert(is_wp_error($vault->storage_root()), 'vault fails closed when no off-webroot directory is configured');
    $vault_test_root = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'sedrazavi-vault-e2e-' . strtolower(wp_generate_password(10, false, false));
    define('SEDRAZAVI_PRIVATE_VAULT_DIR', $vault_test_root);
}
$vault_root_result = $vault->storage_root();
sr_legal_e2e_assert(is_string($vault_root_result) && is_dir($vault_root_result), 'vault accepts an explicitly configured off-webroot directory');
$vault_web_root = realpath(ABSPATH);
sr_legal_e2e_assert(!$vault_web_root || strpos($vault_root_result . DIRECTORY_SEPARATOR, rtrim($vault_web_root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) !== 0,
    'vault storage resolves outside the public WordPress root');
$unsafe_path = $vault->absolute_file_path(['storage_key' => '../../etc/passwd']);
sr_legal_e2e_assert(is_wp_error($unsafe_path), 'vault rejects path traversal storage keys');
$vault_user_id = get_current_user_id();
$vault_created_user_id = 0;
if ($vault_user_id <= 0) {
    $vault_user_login = 'sr_vault_token_' . strtolower(wp_generate_password(8, false, false));
    $vault_user_id = wp_insert_user([
        'user_login' => $vault_user_login,
        'user_pass' => wp_generate_password(32, true, true),
        'user_email' => $vault_user_login . '@example.test',
        'role' => 'subscriber',
    ]);
    if (!is_wp_error($vault_user_id)) {
        $vault_created_user_id = (int) $vault_user_id;
    }
}
sr_legal_e2e_assert(!is_wp_error($vault_user_id) && $vault_user_id > 0, 'vault token test identity is available');
$vault_document_id = wp_generate_uuid4();
$vault_matter_id = 'VAULT-E2E-' . wp_generate_password(8, false, false);
$vault_inserted = $wpdb->insert($vault_documents_table, [
    'document_id' => $vault_document_id,
    'matter_id' => $vault_matter_id,
    'storage_key' => str_repeat('a', 48) . '.pdf',
    'original_name' => 'e2e-document.pdf',
    'mime_type' => 'application/pdf',
    'file_size' => 123,
    'sha256' => str_repeat('b', 64),
    'created_by' => (int) $vault_user_id,
    'created_at' => current_time('mysql', true),
], ['%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%s']);
sr_legal_e2e_assert($vault_inserted === 1, 'vault test document metadata can be persisted');
$vault_token = $vault->issue_download_token($vault_document_id, $vault_matter_id, (int) $vault_user_id);
sr_legal_e2e_assert(is_string($vault_token) && strlen($vault_token) === 64, 'vault issues a high-entropy one-time download token');
$wrong_user_consume = $vault->consume_download_token($vault_token, (int) $vault_user_id + 10000);
sr_legal_e2e_assert(is_wp_error($wrong_user_consume), 'vault download token is bound to its issuing user');
$correct_consume = $vault->consume_download_token($vault_token, (int) $vault_user_id);
sr_legal_e2e_assert(is_array($correct_consume) && $correct_consume['document_id'] === $vault_document_id, 'vault token can be consumed by its issuing user');
$replay_consume = $vault->consume_download_token($vault_token, (int) $vault_user_id);
sr_legal_e2e_assert(is_wp_error($replay_consume), 'vault rejects token replay after first consumption');
$revocation_token = $vault->issue_download_token($vault_document_id, $vault_matter_id, (int) $vault_user_id);
sr_legal_e2e_assert(is_string($revocation_token), 'vault can issue a second token before revocation');
sr_legal_e2e_assert($vault->revoke_document($vault_document_id, $vault_matter_id), 'staff revocation marks the private document inactive');
sr_legal_e2e_assert(!$vault->get_document($vault_document_id, $vault_matter_id), 'revoked document is no longer retrievable');
$revoked_token_consume = $vault->consume_download_token($revocation_token, (int) $vault_user_id);
sr_legal_e2e_assert(is_wp_error($revoked_token_consume), 'document revocation invalidates outstanding download tokens');
$wpdb->delete($vault_tokens_table, ['document_id' => $vault_document_id], ['%s']);
$wpdb->delete($vault_documents_table, ['document_id' => $vault_document_id], ['%s']);
if ($vault_created_user_id > 0) {
    require_once ABSPATH . 'wp-admin/includes/user.php';
    wp_delete_user($vault_created_user_id);
}
if (!empty($vault_test_root) && is_dir($vault_test_root . DIRECTORY_SEPARATOR . 'files')) {
    @rmdir($vault_test_root . DIRECTORY_SEPARATOR . 'files');
    @rmdir($vault_test_root);
}

// Atomic Addons limiter must count independently by scope and caller IP.
$rate_scope = 'e2e_atomic_' . strtolower(wp_generate_password(8, false, false));
sr_legal_e2e_assert(sedrazavi_addons_rate_limit_check($rate_scope, 2, 600),
    'Addons rate limiter accepts the first request in a fresh bucket');
sr_legal_e2e_assert(sedrazavi_addons_rate_limit_check($rate_scope, 2, 600),
    'Addons rate limiter accepts requests up to the configured threshold');
sr_legal_e2e_assert(!sedrazavi_addons_rate_limit_check($rate_scope, 2, 600),
    'Addons rate limiter blocks requests beyond the configured threshold');

// Case access must come from an explicit client binding or lawyer assignment,
// never merely from WordPress post authorship.
$case_author_login = 'sr_case_author_' . strtolower(wp_generate_password(8, false, false));
$case_author_id = wp_insert_user(array(
    'user_login' => $case_author_login,
    'user_pass' => wp_generate_password(32, true, true),
    'user_email' => $case_author_login . '@example.test',
    'role' => 'subscriber',
));
$case_lawyer_login = 'sr_case_lawyer_' . strtolower(wp_generate_password(8, false, false));
$case_lawyer_id = wp_insert_user(array(
    'user_login' => $case_lawyer_login,
    'user_pass' => wp_generate_password(32, true, true),
    'user_email' => $case_lawyer_login . '@example.test',
    'role' => 'subscriber',
));
$case_client_login = 'sr_case_client_' . strtolower(wp_generate_password(8, false, false));
$case_client_id = wp_insert_user(array(
    'user_login' => $case_client_login,
    'user_pass' => wp_generate_password(32, true, true),
    'user_email' => $case_client_login . '@example.test',
    'role' => 'subscriber',
));
sr_legal_e2e_assert(!is_wp_error($case_author_id) && !is_wp_error($case_lawyer_id) && !is_wp_error($case_client_id),
    'case authorization test identities are provisioned');
$case_id = wp_insert_post(array(
    'post_type' => SedRazavi_Case_Data_Service::CANONICAL_CPT,
    'post_status' => 'private',
    'post_title' => 'Confidential E2E case',
    'post_author' => (int) $case_author_id,
));
sr_legal_e2e_assert(!is_wp_error($case_id) && $case_id > 0, 'confidential test case is created');
update_post_meta($case_id, '_sedrazavi_documents', [[
    'id' => 'legacy-public-file',
    'name' => 'legacy-confidential.pdf',
    'url' => 'https://example.test/wp-content/uploads/legacy-confidential.pdf',
]]);
sr_legal_e2e_assert(!SedRazavi_Case_Data_Service::can_user_access_case($case_id, (int) $case_author_id),
    'ordinary post authorship alone does not grant confidential case access');
update_post_meta($case_id, '_sedrazavi_assigned_lawyer_id', (int) $case_lawyer_id);
sr_legal_e2e_assert(SedRazavi_Case_Data_Service::can_user_access_case($case_id, (int) $case_lawyer_id),
    'explicit assigned lawyer can access the confidential case');
update_post_meta($case_id, '_sedrazavi_client_user_id', (int) $case_client_id);
sr_legal_e2e_assert(SedRazavi_Case_Data_Service::can_user_access_case($case_id, (int) $case_client_id),
    'explicit client binding grants access to the confidential case');

// Exercise the matter portal's own data projection and access check. Post authorship
// must not silently become a client binding when the canonical meta is absent.
delete_post_meta($case_id, '_sedrazavi_client_user_id');
delete_post_meta($case_id, '_sedrazavi_assigned_lawyer_id');
$previous_user_id = get_current_user_id();
wp_set_current_user((int) $case_author_id);
$matter_portal = SedRazavi_Legal_Matter_Portal::get_instance();
$matter_request = new WP_REST_Request('GET', '/sedrazavi/v1/matters/case-details');
$matter_request->set_param('matter_id', 'CASE-' . (int) $case_id);
$author_matter_result = $matter_portal->rest_get_case_details($matter_request);
sr_legal_e2e_assert(is_wp_error($author_matter_result) && $author_matter_result->get_error_code() === 'forbidden_access',
    'matter portal does not infer client ownership from post authorship');
update_post_meta($case_id, '_sedrazavi_assigned_lawyer_id', (int) $case_lawyer_id);
wp_set_current_user((int) $case_lawyer_id);
$lawyer_matter_result = $matter_portal->rest_get_case_details($matter_request);
sr_legal_e2e_assert($lawyer_matter_result instanceof WP_REST_Response,
    'matter portal allows explicitly assigned legal counsel');
update_post_meta($case_id, '_sedrazavi_client_user_id', (int) $case_client_id);
wp_set_current_user((int) $case_client_id);
$client_matter_result = $matter_portal->rest_get_case_details($matter_request);
sr_legal_e2e_assert($client_matter_result instanceof WP_REST_Response,
    'matter portal allows explicitly bound client');
$client_matter_data = $client_matter_result->get_data();
sr_legal_e2e_assert(empty($client_matter_data['matter']['documents']),
    'matter portal does not expose legacy public-upload document URLs');
wp_set_current_user((int) $previous_user_id);
wp_delete_post((int) $case_id, true);
wp_delete_user((int) $case_author_id);
wp_delete_user((int) $case_lawyer_id);
wp_delete_user((int) $case_client_id);

// SMS adapter must fail closed without credentials and accept only a confirmed
// provider response. The success path is preempted locally; no external SMS is sent.
if (class_exists('SedRazavi_SMS_Gateway_Adapter')) {
    $sms_adapter = SedRazavi_SMS_Gateway_Adapter::get_instance();
    $old_sms_provider = get_option('sedrazavi_sms_provider', null);
    $old_sms_key = get_option('sedrazavi_sms_api_key', null);
    update_option('sedrazavi_sms_provider', 'ippanel');
    update_option('sedrazavi_sms_api_key', '');
    $missing_key_result = $sms_adapter->dispatch_sms('09120000000', 'e2e-test', ['code' => '000000']);
    sr_legal_e2e_assert(is_wp_error($missing_key_result) && $missing_key_result->get_error_code() === 'sms_provider_not_configured',
        'SMS adapter refuses to report delivery without provider credentials');

    update_option('sedrazavi_sms_api_key', 'e2e-dummy-key');
    $mock_sms_http = function ($preempt, $args, $url) {
        return [
            'headers' => [],
            'body' => '{"status":"accepted"}',
            'response' => ['code' => 202, 'message' => 'Accepted'],
            'cookies' => [],
            'filename' => null,
        ];
    };
    add_filter('pre_http_request', $mock_sms_http, 10, 3);
    $accepted_result = $sms_adapter->dispatch_sms('09120000000', 'e2e-test', ['code' => '000000']);
    remove_filter('pre_http_request', $mock_sms_http, 10);
    sr_legal_e2e_assert($accepted_result === true, 'SMS adapter accepts a confirmed 2xx provider response');

    if ($old_sms_provider === null) { delete_option('sedrazavi_sms_provider'); }
    else { update_option('sedrazavi_sms_provider', $old_sms_provider); }
    if ($old_sms_key === null) { delete_option('sedrazavi_sms_api_key'); }
    else { update_option('sedrazavi_sms_api_key', $old_sms_key); }
}

$engine = SedRazavi_Legal_Intake_Appointments::get_instance();
$engine->maybe_install_schema();
$intake_table = $wpdb->prefix . 'sedrazavi_legal_intake';
$appointment_table = $wpdb->prefix . 'sedrazavi_legal_appointments';
$rate_table = $wpdb->prefix . 'sedrazavi_legal_rate_limits';
foreach ([$intake_table, $appointment_table, $rate_table] as $table) {
    $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));
    sr_legal_e2e_assert($found === $table, 'legal schema exists: ' . $table);
}
$_SERVER['REMOTE_ADDR'] = '203.0.113.77';
$phone = '0912' . (string) random_int(1000000, 9999999);
$intake_request = new WP_REST_Request('POST', '/sedrazavi/v1/intake/submit');
$intake_request->set_param('name', 'موکل آزمایشی');
$intake_request->set_param('phone', $phone);
$intake_request->set_param('topic', 'e2e-legal-intake');
$intake_request->set_param('urgency', 'normal');
$intake_request->set_param('privacy_consent', true);
$intake = $engine->rest_submit_intake($intake_request);
$intake_data = $intake instanceof WP_REST_Response ? $intake->get_data() : [];
sr_legal_e2e_assert($intake instanceof WP_REST_Response && !empty($intake_data['reference_code']), 'intake submission persists and returns a tracking reference');
$reference = sanitize_text_field($intake_data['reference_code']);
$stored = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$intake_table} WHERE reference_code = %s", $reference), ARRAY_A);
sr_legal_e2e_assert(is_array($stored) && $stored['phone'] === $phone, 'intake is stored in the indexed database table');
$queue = $engine->rest_get_triage_queue(new WP_REST_Request('GET', '/sedrazavi/v1/intake/queue'));
$queue_data = $queue instanceof WP_REST_Response ? $queue->get_data() : [];
sr_legal_e2e_assert(!empty($queue_data['records']) && $queue_data['records'][0]['reference_code'] === $reference, 'staff triage reads from durable intake table');
$update = new WP_REST_Request('POST', '/sedrazavi/v1/intake/update-status');
$update->set_param('reference_code', $reference);
$update->set_param('status', 'under_review');
$update->set_param('assigned_to', 'E2E reviewer');
$updated = $engine->rest_update_intake_status($update);
sr_legal_e2e_assert($updated instanceof WP_REST_Response, 'triage status and assignment update succeeds');
$stored = $wpdb->get_row($wpdb->prepare("SELECT status, assigned_to FROM {$intake_table} WHERE reference_code = %s", $reference), ARRAY_A);
sr_legal_e2e_assert($stored && $stored['status'] === 'under_review' && $stored['assigned_to'] === 'E2E reviewer', 'triage mutation is persisted');
$blocked = null;
for ($i = 0; $i < 5; $i++) {
    $rate_request = new WP_REST_Request('POST', '/sedrazavi/v1/intake/submit');
    $rate_request->set_param('name', 'موکل آزمایشی');
    $rate_request->set_param('phone', $phone);
    $rate_request->set_param('privacy_consent', true);
    $rate_result = $engine->rest_submit_intake($rate_request);
    if (is_wp_error($rate_result) && $rate_result->get_error_code() === 'rate_limited') {
        $blocked = $rate_result;
        break;
    }
}
sr_legal_e2e_assert(is_wp_error($blocked) && $blocked->get_error_code() === 'rate_limited', 'public intake rate limit blocks excess writes');

// Digits login must never elevate a staff identity into a client role.
if (function_exists('sedrazavi_normalize_iran_phone')) {
    $staff_login = 'sr_digits_staff_' . strtolower(wp_generate_password(8, false, false));
    $staff_id = wp_insert_user(array(
        'user_login' => $staff_login,
        'user_pass' => wp_generate_password(32, true, true),
        'user_email' => $staff_login . '@example.test',
        'role' => 'administrator',
    ));
    sr_legal_e2e_assert(!is_wp_error($staff_id) && $staff_id > 0, 'Digits role test staff identity is provisioned');
    do_action('digits_after_login', (int) $staff_id);
    $staff_after = get_user_by('id', $staff_id);
    sr_legal_e2e_assert($staff_after && in_array('administrator', (array) $staff_after->roles, true)
        && !in_array('sedrazavi_client', (array) $staff_after->roles, true)
        && !in_array('sr_client', (array) $staff_after->roles, true),
        'Digits login does not grant client role to administrator');
    wp_delete_user((int) $staff_id);

    $client_login = 'sr_digits_client_' . strtolower(wp_generate_password(8, false, false));
    $client_id = wp_insert_user(array(
        'user_login' => $client_login,
        'user_pass' => wp_generate_password(32, true, true),
        'user_email' => $client_login . '@example.test',
        'role' => 'subscriber',
    ));
    sr_legal_e2e_assert(!is_wp_error($client_id) && $client_id > 0, 'Digits role test client identity is provisioned');
    do_action('digits_after_login', (int) $client_id);
    $client_after = get_user_by('id', $client_id);
    sr_legal_e2e_assert($client_after && (in_array('sr_client', (array) $client_after->roles, true)
        || in_array('sedrazavi_client', (array) $client_after->roles, true)),
        'Digits login grants only a dedicated client role to subscriber identity');
    wp_delete_user((int) $client_id);
}

// WordPress privacy callbacks must find a phone-linked client and remove both
// canonical table rows and legacy migration snapshots.
$privacy_email = 'legal-e2e-' . wp_generate_password(8, false, false) . '@example.test';
$privacy_user_id = wp_insert_user(array(
    'user_login' => 'legal_e2e_' . wp_generate_password(8, false, false),
    'user_pass' => wp_generate_password(32, true, true),
    'user_email' => $privacy_email,
    'role' => 'subscriber',
));
sr_legal_e2e_assert(!is_wp_error($privacy_user_id) && $privacy_user_id > 0, 'privacy test client identity is provisioned');
update_user_meta($privacy_user_id, '_sedrazavi_phone', $phone);
$export = $engine->export_user_personal_data($privacy_email);
sr_legal_e2e_assert(!empty($export['data']) && $export['done'] === true, 'privacy export resolves the verified phone-linked account');
update_option('sedrazavi_legal_intake_records', [[
    'reference_code' => 'LEGACY-E2E-' . wp_generate_password(5, false, false),
    'phone' => $phone,
    'retention_expires' => gmdate('Y-m-d H:i:s', time() + DAY_IN_SECONDS),
]]);
update_option('sedrazavi_legal_appointments_records', [[
    'booking_id' => 'APT-LEGACY-E2E-' . wp_generate_password(5, false, false),
    'phone' => $phone,
]]);
$erase = $engine->erase_user_personal_data($privacy_email);
sr_legal_e2e_assert($erase['done'] === true && $erase['items_retained'] === false, 'privacy erasure completes across canonical and legacy stores');
$remaining_intakes = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$intake_table} WHERE phone = %s", $phone));
$legacy_intakes = get_option('sedrazavi_legal_intake_records', []);
$legacy_appointments = get_option('sedrazavi_legal_appointments_records', []);
sr_legal_e2e_assert($remaining_intakes === 0, 'privacy erasure removes canonical intake records');
sr_legal_e2e_assert(empty($legacy_intakes) && empty($legacy_appointments), 'privacy erasure removes legacy snapshot copies');
require_once ABSPATH . 'wp-admin/includes/user.php';
wp_delete_user((int) $privacy_user_id);

$slots = $engine->rest_get_available_slots(new WP_REST_Request('GET', '/sedrazavi/v1/appointments/slots'));
$slot_data = $slots instanceof WP_REST_Response ? $slots->get_data() : [];
$slot_id = '';
foreach (($slot_data['days'] ?? []) as $day) {
    foreach (($day['windows'] ?? []) as $window) {
        if (($window['status'] ?? '') === 'available') {
            $slot_id = (string) $window['slot_id'];
            break 2;
        }
    }
}
sr_legal_e2e_assert($slot_id !== '', 'an available future appointment slot is exposed');
$booking = new WP_REST_Request('POST', '/sedrazavi/v1/appointments/book');
$booking->set_param('slot_id', $slot_id);
$booking->set_param('name', 'موکل آزمایشی');
$booking->set_param('phone', $phone);
$booking->set_param('meeting_type', 'phone');
$booked = $engine->rest_book_appointment($booking);
$booking_data = $booked instanceof WP_REST_Response ? $booked->get_data() : [];
sr_legal_e2e_assert($booked instanceof WP_REST_Response && !empty($booking_data['booking_id']), 'appointment booking is persisted');
$duplicate = $engine->rest_book_appointment($booking);
sr_legal_e2e_assert(is_wp_error($duplicate) && $duplicate->get_error_code() === 'slot_taken', 'unique active-slot constraint prevents duplicate booking');

$cancel_request = new WP_REST_Request('POST', '/sedrazavi/v1/appointments/update-status');
$cancel_request->set_param('booking_id', $booking_data['booking_id']);
$cancel_request->set_param('status', 'cancelled');
$cancelled = $engine->rest_update_appointment_status($cancel_request);
sr_legal_e2e_assert($cancelled instanceof WP_REST_Response, 'appointment cancellation releases its active slot');
$next_slot_id = '';
foreach (($slot_data['days'] ?? []) as $day) {
    foreach (($day['windows'] ?? []) as $window) {
        if (($window['status'] ?? '') === 'available' && (string) $window['slot_id'] !== $slot_id) {
            $next_slot_id = (string) $window['slot_id'];
            break 2;
        }
    }
}
sr_legal_e2e_assert($next_slot_id !== '', 'a second future slot is available for rescheduling');
$reschedule = new WP_REST_Request('POST', '/sedrazavi/v1/appointments/reschedule');
$reschedule->set_param('booking_id', $booking_data['booking_id']);
$reschedule->set_param('new_slot_id', $next_slot_id);
$rescheduled = $engine->rest_reschedule_appointment($reschedule);
sr_legal_e2e_assert($rescheduled instanceof WP_REST_Response, 'cancelled appointment can be rescheduled to a valid slot');
$stored_booking = $wpdb->get_row($wpdb->prepare(
    "SELECT slot_id, slot_active, status FROM {$appointment_table} WHERE booking_id = %s",
    $booking_data['booking_id']
), ARRAY_A);
sr_legal_e2e_assert($stored_booking && $stored_booking['slot_id'] === $next_slot_id
    && $stored_booking['slot_active'] === $next_slot_id && $stored_booking['status'] === 'scheduled',
    'reschedule persists new slot and restores active booking state');
$duplicate_rescheduled = new WP_REST_Request('POST', '/sedrazavi/v1/appointments/book');
$duplicate_rescheduled->set_param('slot_id', $next_slot_id);
$duplicate_rescheduled->set_param('name', 'موکل آزمایشی دوم');
$duplicate_rescheduled->set_param('phone', $phone);
$duplicate_rescheduled->set_param('meeting_type', 'phone');
$duplicate_rescheduled_result = $engine->rest_book_appointment($duplicate_rescheduled);
sr_legal_e2e_assert(is_wp_error($duplicate_rescheduled_result)
    && $duplicate_rescheduled_result->get_error_code() === 'slot_taken',
    'rescheduled slot remains protected from concurrent duplicate booking');
$wpdb->delete($intake_table, ['phone' => $phone], ['%s']);
$wpdb->delete($appointment_table, ['phone' => $phone], ['%s']);
echo "Legal intake live integration checks completed.\n";
