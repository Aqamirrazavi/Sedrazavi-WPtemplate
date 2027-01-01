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
$assert($anonymous_cases === [], 'anonymous WP_Query cannot enumerate private legal cases');

// Verify the redacted, bounded and checksummed domain inventory contract.
if (class_exists('SRLC_Domain_Audit')) {
    $inventory = SRLC_Domain_Audit::build_inventory(100);
    $indexed_ids = array_column($inventory['redacted_case_record_index'], 'post_id');
    $assert(!empty($inventory['read_only']) && !empty($inventory['redacted']), 'domain inventory declares read-only and redacted semantics');
    $assert(in_array((int) $case_a, $indexed_ids, true) && in_array((int) $case_b, $indexed_ids, true), 'domain inventory indexes case IDs without private content');
    $assert(!array_key_exists('post_title', $inventory['redacted_case_record_index'][0] ?? []), 'domain inventory excludes case titles');
    $assert(!empty($inventory['checksum_sha256']) && 1 === preg_match('/\\A[a-f0-9]{64}\\z/', $inventory['checksum_sha256']), 'domain inventory includes a SHA-256 snapshot checksum');
    $assert(100 === $inventory['inventory_limit'], 'domain inventory enforces the requested bounded limit');
} else {
    throw new RuntimeException('Domain audit component is not loaded in the Legal Core runtime.');
}


// Exercise the Companion portal's signed download path against the private Legal Core vault.
if (class_exists('SedRazavi_Legal_Matter_Portal') && class_exists('SRLC_Document_Vault')) {
    $case_number = 'SRLC-PORTAL-' . (int) $case_a;
    update_post_meta($case_a, '_sedrazavi_case_number', $case_number);
    update_post_meta($case_a, '_sedrazavi_documents', []);
    $vault_reflection = new ReflectionClass('SRLC_Document_Vault');
    $storage_method = $vault_reflection->getMethod('storage_directory');
    $storage_method->setAccessible(true);
    $vault_directory = $storage_method->invoke(null);
    if (is_wp_error($vault_directory)) {
        throw new RuntimeException('Private vault directory unavailable for portal download regression: ' . $vault_directory->get_error_code() . ' — ' . $vault_directory->get_error_message() . '; configured=' . (defined('SRLC_PRIVATE_STORAGE_DIR') ? SRLC_PRIVATE_STORAGE_DIR : 'undefined') . '; exists=' . (is_dir('/var/srlc-private-vault') ? 'yes' : 'no') . '; writable=' . (is_writable('/var/srlc-private-vault') ? 'yes' : 'no') . '; uid=' . (function_exists('posix_geteuid') ? posix_geteuid() : 'unknown'));
    }
    $stored_name = bin2hex(random_bytes(24)) . '.pdf';
    $stored_path = trailingslashit($vault_directory) . $stored_name;
    $document_bytes = "%PDF-1.4\nSedRazavi private portal regression\n";
    if (false === file_put_contents($stored_path, $document_bytes)) {
        throw new RuntimeException('Unable to create private vault fixture.');
    }
    @chmod($stored_path, 0600);
    $document_id = wp_insert_post([
        'post_type' => 'sr_legal_document',
        'post_status' => 'private',
        'post_title' => 'Portal private vault regression',
        'post_author' => $client_a,
    ], true);
    if (is_wp_error($document_id)) {
        @unlink($stored_path);
        throw new RuntimeException('Unable to create private vault document record.');
    }
    update_post_meta($document_id, '_srlc_case_id', (int) $case_a);
    update_post_meta($document_id, '_srlc_storage_name', $stored_name);
    update_post_meta($document_id, '_srlc_original_name', 'portal-regression.pdf');
    update_post_meta($document_id, '_srlc_mime', 'application/pdf');
    update_post_meta($document_id, '_srlc_size', strlen($document_bytes));
    update_post_meta($document_id, '_srlc_sha256', hash('sha256', $document_bytes));
    update_post_meta($case_a, '_sedrazavi_documents', [(int) $document_id]);

    $expires = time() + 300;
    $client_identity = 'user_' . (int) $client_a;
    $payload = (int) $document_id . '|' . $case_number . '|' . $client_identity . '|' . $expires;
    $signature = hash_hmac('sha256', $payload, wp_salt('auth'));
    $token = base64_encode($payload . '|' . $signature);
    wp_set_current_user($client_a);
    $portal = SedRazavi_Legal_Matter_Portal::get_instance();
    $signed_request = new WP_REST_Request('GET', '/sedrazavi/v1/matters/secure-file');
    $signed_request->set_param('token', $token);
    $signed_response = $portal->rest_stream_secure_file($signed_request);
    $assert($signed_response instanceof WP_REST_Response, 'valid signed portal token resolves to a private vault stream response');
    $streamed = '';
    ob_start();
    $served = SRLC_Document_Vault::serve_download(false, $signed_response, $signed_request, rest_get_server());
    $streamed = ob_get_clean();
    $assert(true === $served && hash_equals($document_bytes, $streamed), 'signed portal download streams byte-exact private vault content');

    $wrong_payload = (int) $document_id . '|' . $case_number . '|user_' . (int) $client_b . '|' . $expires;
    $wrong_token = base64_encode($wrong_payload . '|' . hash_hmac('sha256', $wrong_payload, wp_salt('auth')));
    $wrong_request = new WP_REST_Request('GET', '/sedrazavi/v1/matters/secure-file');
    $wrong_request->set_param('token', $wrong_token);
    $wrong_response = $portal->rest_stream_secure_file($wrong_request);
    $assert(is_wp_error($wrong_response), 'signed portal token cannot download a document for an unrelated client');

    $public_attachment = wp_insert_post([
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'post_title' => 'Public attachment must not be treated as a vault document',
        'post_parent' => (int) $case_a,
    ], true);
    update_post_meta($case_a, '_sedrazavi_documents', [(int) $public_attachment]);
    $public_payload = (int) $public_attachment . '|' . $case_number . '|' . $client_identity . '|' . $expires;
    $public_token = base64_encode($public_payload . '|' . hash_hmac('sha256', $public_payload, wp_salt('auth')));
    $public_request = new WP_REST_Request('GET', '/sedrazavi/v1/matters/secure-file');
    $public_request->set_param('token', $public_token);
    $public_response = $portal->rest_stream_secure_file($public_request);
    $assert(is_wp_error($public_response), 'public Media Library attachment is rejected by the signed private-download endpoint');
    wp_delete_post((int) $public_attachment, true);
    wp_delete_post((int) $document_id, true);
    @unlink($stored_path);
} else {
    $assert(false, 'Companion portal and Legal Core vault are loaded for signed download integration coverage');
}

wp_set_current_user($admin_id);
$rest_request = new WP_REST_Request('GET', '/wp/v2/sr_legal_case');
$rest_response = rest_do_request($rest_request);
$assert($rest_response->get_status() === 404, 'WordPress REST API does not expose private case collection');


if (class_exists('SRLC_Migration_Ledger')) {
    $ledger_status = SRLC_Migration_Ledger::get_status();
    $assert(!empty($ledger_status['ready']), 'migration ledger schema is provisioned on plugin activation');
    $assert(count(array_filter($ledger_status['tables'], 'is_int')) === 3, 'migration ledger provisions batch, entry and append-only event tables');
    $assert(false === $ledger_status['data_migration_enabled'] && false === $ledger_status['case_records_modified'] && false === $ledger_status['private_files_modified'], 'migration ledger foundation cannot mutate case records or private files');
} else {
    throw new RuntimeException('Migration ledger component is not loaded.');
}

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
