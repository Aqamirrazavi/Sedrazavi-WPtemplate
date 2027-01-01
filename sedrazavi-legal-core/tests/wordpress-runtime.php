<?php
/**
 * Real WordPress runtime regression for the standalone Legal Core ACL.
 * Run after activating the plugin: wp eval-file tests/wordpress-runtime.php
 */
if (!defined('ABSPATH')) { exit(1); }
function srlc_runtime_assert($condition, $message) {
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
    echo "PASS: {$message}\n";
}

srlc_runtime_assert(post_type_exists('sr_legal_case'), 'canonical confidential case CPT is registered');
$case_type = get_post_type_object('sr_legal_case');
srlc_runtime_assert($case_type && false === $case_type->public && false === $case_type->show_in_rest, 'case CPT is non-public and excluded from REST');
srlc_runtime_assert(class_exists('SRLC_Access_Control'), 'Legal Core ACL class is loaded');
srlc_runtime_assert(class_exists('SRLC_Document_Vault'), 'private document vault service is loaded');
srlc_runtime_assert(class_exists('SRLC_Domain_Audit'), 'read-only case domain audit service is loaded');
$domain_inventory = SRLC_Domain_Audit::build_inventory();
srlc_runtime_assert(!empty($domain_inventory['read_only']) && !empty($domain_inventory['redacted']), 'domain audit explicitly marks its output read-only and redacted');
srlc_runtime_assert(isset($domain_inventory['case_records_by_type_and_status'], $domain_inventory['metadata_presence_counts'], $domain_inventory['option_backed_record_counts']), 'domain audit inventories CPTs, metadata presence and option-backed portal records');
srlc_runtime_assert(isset($domain_inventory['registered_case_type_contracts']['sr_legal_case'], $domain_inventory['registered_case_type_contracts']['sedrazavi_case']), 'domain audit reports registered CPT ownership and exposure contracts without exposing case data');
srlc_runtime_assert(!isset($domain_inventory['titles'], $domain_inventory['names'], $domain_inventory['emails'], $domain_inventory['raw_metadata']), 'domain audit does not expose sensitive record content');
$document_type = get_post_type_object('sr_legal_document');
srlc_runtime_assert($document_type && false === $document_type->public && false === $document_type->show_in_rest, 'document records are private and excluded from public REST');

foreach (['legal_client', 'associate_attorney', 'senior_attorney', 'paralegal', 'legal_secretary'] as $role) {
    srlc_runtime_assert(get_role($role) instanceof WP_Role, "operational role {$role} exists");
}

$admin_user = get_user_by('login', 'runtime-admin');
$admin_id = $admin_user ? (int) $admin_user->ID : 0;
srlc_runtime_assert($admin_id > 0, 'runtime administrator account is available');
wp_set_current_user($admin_id);
$client_a = wp_insert_user(['user_login'=>'srlc-client-a-'.wp_generate_password(6,false), 'user_pass'=>wp_generate_password(20), 'role'=>'legal_client']);
$client_b = wp_insert_user(['user_login'=>'srlc-client-b-'.wp_generate_password(6,false), 'user_pass'=>wp_generate_password(20), 'role'=>'legal_client']);
$attorney = wp_insert_user(['user_login'=>'srlc-attorney-'.wp_generate_password(6,false), 'user_pass'=>wp_generate_password(20), 'role'=>'associate_attorney']);
srlc_runtime_assert(!is_wp_error($client_a) && !is_wp_error($client_b) && !is_wp_error($attorney), 'isolated test accounts created');

$case_a = wp_insert_post(['post_type'=>'sr_legal_case','post_status'=>'private','post_title'=>'ACL Runtime Case A','post_author'=>$admin_id]);
$case_b = wp_insert_post(['post_type'=>'sr_legal_case','post_status'=>'private','post_title'=>'ACL Runtime Case B','post_author'=>$admin_id]);
srlc_runtime_assert(!is_wp_error($case_a) && !is_wp_error($case_b), 'private case fixtures created');
update_post_meta($case_a, '_srlc_client_user_id', (string)$client_a);
update_post_meta($case_a, '_srlc_assigned_attorney_id', (string)$attorney);
update_post_meta($case_b, '_srlc_client_user_id', (string)$client_b);
$outsider = wp_insert_user(['user_login'=>'srlc-outsider-'.wp_generate_password(6,false), 'user_pass'=>wp_generate_password(20), 'role'=>'subscriber']);
$outsider_case = wp_insert_post(['post_type'=>'sr_legal_case','post_status'=>'private','post_title'=>'Unassigned author case','post_author'=>$outsider]);
srlc_runtime_assert(!is_wp_error($outsider) && !is_wp_error($outsider_case), 'unassigned author fixture created');
srlc_runtime_assert(!user_can($outsider, 'read_post', $outsider_case), 'case author without explicit assignment cannot read confidential case');
wp_set_current_user($outsider);
$outsider_query = new WP_Query(['post_type'=>'sr_legal_case','post_status'=>['private'],'posts_per_page'=>-1,'fields'=>'ids']);
srlc_runtime_assert(!in_array((int)$outsider_case, array_map('intval', $outsider_query->posts), true), 'unassigned case author cannot enumerate own confidential case through WP_Query');
wp_set_current_user($admin_id);

srlc_runtime_assert(user_can($client_a, 'read_post', $case_a), 'client can read own case by object capability');
srlc_runtime_assert(SRLC_Access_Control::user_can_upload_to_case($client_a, get_post($case_a)), 'assigned client can upload evidence without gaining case-edit capability');
srlc_runtime_assert(SRLC_Access_Control::user_can_upload_to_case($attorney, get_post($case_a)), 'assigned attorney can upload case evidence');
srlc_runtime_assert(!SRLC_Access_Control::user_can_upload_to_case($client_b, get_post($case_a)), 'unrelated client cannot upload case evidence');
srlc_runtime_assert(!user_can($client_a, 'read_post', $case_b), 'client cannot read another client case by object capability');
srlc_runtime_assert(!user_can($client_a, 'edit_post', $case_a), 'client cannot edit own case');

srlc_runtime_assert(user_can($attorney, 'read_post', $case_a), 'assigned attorney can read assigned case');
srlc_runtime_assert(!user_can($attorney, 'read_post', $case_b), 'assigned attorney cannot read unassigned case');

wp_set_current_user($client_a);
$owned_query = new WP_Query(['post_type'=>'sr_legal_case','post_status'=>['private'],'posts_per_page'=>-1,'suppress_filters'=>true,'fields'=>'ids']);
srlc_runtime_assert(false === $owned_query->query_vars['suppress_filters'], 'ACL forcibly overrides suppress_filters=true');
srlc_runtime_assert(array_map('intval', $owned_query->posts) === [(int)$case_a], 'real WP_Query returns only the current client case');

$mixed_query = new WP_Query(['post_type'=>['post','sr_legal_case'],'post_status'=>['private','publish'],'posts_per_page'=>-1,'fields'=>'ids']);
srlc_runtime_assert(in_array((int)$case_a, array_map('intval', $mixed_query->posts), true), 'mixed post-type query retains authorized case');
srlc_runtime_assert(!in_array((int)$case_b, array_map('intval', $mixed_query->posts), true), 'mixed post-type query excludes unauthorized case');

wp_set_current_user(0);
$anonymous_query = new WP_Query(['post_type'=>'sr_legal_case','post_status'=>['private'],'posts_per_page'=>-1,'fields'=>'ids']);
srlc_runtime_assert(empty($anonymous_query->posts), 'anonymous query cannot enumerate private case records');

wp_set_current_user($admin_id);
$admin_query = new WP_Query(['post_type'=>'sr_legal_case','post_status'=>['private'],'posts_per_page'=>-1,'fields'=>'ids']);
$admin_ids = array_map('intval', $admin_query->posts);
sort($admin_ids);
$expected_ids = [(int)$case_a,(int)$case_b,(int)$outsider_case];
sort($expected_ids);
srlc_runtime_assert($admin_ids === $expected_ids, 'administrator with case-management capability can enumerate all cases');

srlc_runtime_assert(WP_Block_Type_Registry::get_instance()->is_registered('sedrazavi-legal-core/consultation-form'), 'native consultation Gutenberg block is registered');
$vault_routes = rest_get_server()->get_routes();
srlc_runtime_assert(isset($vault_routes['/srlc/v1/cases/(?P<case_id>\\d+)/documents']), 'private document upload route is registered');
srlc_runtime_assert(isset($vault_routes['/srlc/v1/documents/(?P<document_id>\\d+)/download']), 'authorized private document download route is registered');
srlc_runtime_assert(class_exists('ZipArchive'), 'ZIP extension is available for strict DOCX validation');
$docx_reflection = new ReflectionMethod('SRLC_Document_Vault', 'is_valid_docx');
$invalid_docx = wp_tempnam('srlc-invalid-docx');
$invalid_zip = new ZipArchive();
$invalid_zip->open($invalid_docx, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$invalid_zip->addFromString('renamed-payload.txt', 'not a Word document');
$invalid_zip->close();
srlc_runtime_assert(false === $docx_reflection->invoke(null, $invalid_docx), 'DOCX validator rejects arbitrary ZIP archives renamed to DOCX');
$valid_docx = wp_tempnam('srlc-valid-docx');
$valid_zip = new ZipArchive();
$valid_zip->open($valid_docx, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$valid_zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="xml" ContentType="application/xml"/></Types>');
$valid_zip->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body/></w:document>');
$valid_zip->close();
srlc_runtime_assert(true === $docx_reflection->invoke(null, $valid_docx), 'DOCX validator accepts a structurally valid minimal Office Open XML package');
@unlink($invalid_docx);
@unlink($valid_docx);
// Media Library must reject a contextual upload targeting a confidential case.
$previous_request = $_REQUEST;
$_REQUEST['post'] = (string) $case_a;
$blocked_media_upload = apply_filters('wp_handle_upload_prefilter', [
    'name' => 'confidential-evidence.pdf',
    'type' => 'application/pdf',
    'tmp_name' => '/tmp/nonexistent-srlc-test-upload',
    'error' => 0,
    'size' => 128,
]);
$_REQUEST = $previous_request;
srlc_runtime_assert(!empty($blocked_media_upload['error']), 'Media Library prefilter rejects uploads explicitly targeting a confidential case');
// Public uploads must never become child attachments of confidential case records.
$case_media = wp_insert_attachment([
    'post_title' => 'Confidential case media must stay detached',
    'post_status' => 'inherit',
    'post_mime_type' => 'image/jpeg',
    'post_parent' => (int) $case_a,
], false, (int) $case_a, true);
srlc_runtime_assert(!is_wp_error($case_media) && $case_media > 0, 'new Media Library attachment fixture is created successfully');
$case_media_parent = (int) wp_get_post_parent_id($case_media);
srlc_runtime_assert(0 === $case_media_parent, 'new Media Library attachment cannot be linked to a confidential case (actual parent: ' . $case_media_parent . ')');
$ordinary_parent = wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'Ordinary public page']);
$ordinary_media = wp_insert_attachment([
    'post_title' => 'Ordinary page media remains supported',
    'post_status' => 'inherit',
    'post_mime_type' => 'image/jpeg',
    'post_parent' => (int) $ordinary_parent,
], false, (int) $ordinary_parent, true);
srlc_runtime_assert(!is_wp_error($ordinary_media) && (int) $ordinary_parent === (int) wp_get_post_parent_id($ordinary_media), 'ordinary Media Library attachment can remain linked to a public page');
wp_update_post(['ID' => (int) $ordinary_media, 'post_parent' => (int) $case_a]);
srlc_runtime_assert(0 === (int) wp_get_post_parent_id($ordinary_media), 'updating an existing attachment cannot link it to a confidential case');

// Simulate a pre-hardening database row to verify the read-only migration inventory.
// Direct SQL intentionally bypasses WordPress hooks, as a legacy row predates this plugin.
global $wpdb;
$legacy_inserted = $wpdb->insert($wpdb->posts, [
    'post_author' => $admin_id,
    'post_date' => current_time('mysql'),
    'post_date_gmt' => current_time('mysql', true),
    'post_content' => '',
    'post_title' => 'Legacy public attachment audit fixture',
    'post_excerpt' => '',
    'post_status' => 'inherit',
    'comment_status' => 'closed',
    'ping_status' => 'closed',
    'post_name' => 'legacy-public-attachment-audit-fixture',
    'post_modified' => current_time('mysql'),
    'post_modified_gmt' => current_time('mysql', true),
    'post_parent' => (int) $case_a,
    'guid' => 'https://example.test/wp-content/uploads/legacy-audit-fixture.pdf',
    'menu_order' => 0,
    'post_type' => 'attachment',
    'post_mime_type' => 'application/pdf',
    'comment_count' => 0,
]);
$legacy_media = (int) $wpdb->insert_id;
clean_post_cache($legacy_media);
$legacy_items = SRLC_Document_Vault::get_legacy_case_attachments(500);
$legacy_ids = array_map('intval', array_column($legacy_items, 'ID'));
srlc_runtime_assert(1 === $legacy_inserted && $legacy_media > 0 && in_array($legacy_media, $legacy_ids, true), 'read-only media audit detects legacy attachments still parented to confidential cases');
$legacy_inventory = null;
foreach ($legacy_items as $legacy_item) {
    if ((int) $legacy_item['ID'] === $legacy_media) { $legacy_inventory = $legacy_item; break; }
}
srlc_runtime_assert(is_array($legacy_inventory) && array_key_exists('relative_path', $legacy_inventory) && array_key_exists('file_exists', $legacy_inventory) && array_key_exists('size_bytes', $legacy_inventory) && array_key_exists('sha256', $legacy_inventory) && array_key_exists('integrity_status', $legacy_inventory) && isset($legacy_inventory['case_post_type']) && 'sr_legal_case' === $legacy_inventory['case_post_type'], 'legacy media audit returns file inventory and identifies the owning case CPT');
srlc_runtime_assert('missing' === $legacy_inventory['integrity_status'] && false === $legacy_inventory['file_exists'], 'legacy media audit identifies missing disk files without modifying attachment records');
srlc_runtime_assert((int) $case_a === (int) $legacy_inventory['associated_case_id'] && 'post_parent' === $legacy_inventory['association_source'], 'legacy media audit exposes the resolved case relation and its source');
$meta_linked_media = wp_insert_post([
    'post_title' => 'Legacy metadata-linked attachment',
    'post_status' => 'inherit',
    'post_parent' => 0,
    'post_type' => 'attachment',
    'post_mime_type' => 'application/pdf',
]);
update_post_meta($meta_linked_media, '_srlc_case_id', (string) $case_a);
$metadata_items = SRLC_Document_Vault::get_legacy_case_attachments(500);
$metadata_inventory = null;
foreach ($metadata_items as $metadata_item) {
    if ((int) $metadata_item['ID'] === (int) $meta_linked_media) { $metadata_inventory = $metadata_item; break; }
}
srlc_runtime_assert(is_array($metadata_inventory) && (int) $case_a === (int) $metadata_inventory['associated_case_id'] && 'postmeta:_srlc_case_id' === $metadata_inventory['association_source'], 'read-only media audit detects explicit legacy case links stored only in attachment metadata');
wp_delete_attachment((int) $meta_linked_media, true);
update_post_meta($legacy_media, '_wp_attached_file', '../outside-private-area.pdf');
$unsafe_path_items = SRLC_Document_Vault::get_legacy_case_attachments(500);
$unsafe_path_status = '';
foreach ($unsafe_path_items as $unsafe_path_item) {
    if ((int) $unsafe_path_item['ID'] === $legacy_media) { $unsafe_path_status = $unsafe_path_item['integrity_status']; break; }
}
srlc_runtime_assert('invalid_relative_path' === $unsafe_path_status, 'legacy media audit rejects traversal paths before filesystem resolution');
wp_delete_attachment($legacy_media, true);

wp_delete_attachment((int) $case_media, true);
wp_delete_attachment((int) $ordinary_media, true);
wp_delete_post((int) $ordinary_parent, true);

$document_fixture = wp_insert_post(['post_type'=>'sr_legal_document','post_status'=>'private','post_title'=>'Private fixture document','post_author'=>$admin_id]);
update_post_meta($document_fixture, '_srlc_case_id', (int)$case_a);
update_post_meta($document_fixture, '_srlc_storage_name', str_repeat('a',48).'.pdf');
wp_set_current_user($client_b);
$denied_download = rest_do_request(new WP_REST_Request('GET', '/srlc/v1/documents/'.$document_fixture.'/download'));
srlc_runtime_assert(in_array($denied_download->get_status(), [401,403], true), 'unrelated client cannot download another case document');
wp_set_current_user($client_a);
$own_download = rest_do_request(new WP_REST_Request('GET', '/srlc/v1/documents/'.$document_fixture.'/download'));
srlc_runtime_assert(404 === $own_download->get_status(), 'assigned client passes authorization but missing vault file is not served');
wp_delete_post((int)$document_fixture, true);

if (class_exists('Elementor\\Plugin') && isset(\Elementor\Plugin::$instance->widgets_manager)) {
    $registered_widgets = \Elementor\Plugin::$instance->widgets_manager->get_widget_types();
    foreach (['srlc_legal_services', 'srlc_attorney_profile', 'srlc_expertise_grid', 'srlc_legal_faq', 'srlc_consultation_cta'] as $widget_name) {
        srlc_runtime_assert(isset($registered_widgets[$widget_name]), "Elementor widget {$widget_name} is registered in the live editor runtime");
    }
} else {
    srlc_runtime_assert(false, 'Elementor Free runtime is available for Legal Core widget registration');
}

$consultation_type = get_post_type_object('sr_legal_consult');
srlc_runtime_assert($consultation_type && false === $consultation_type->public && false === $consultation_type->publicly_queryable && false === $consultation_type->show_in_rest, 'consultation submissions are private and excluded from public REST');
srlc_runtime_assert(!isset(rest_get_server()->get_routes()['/wp/v2/sr_legal_case']), 'confidential case collection is absent from core REST routes');
srlc_runtime_assert(!isset(rest_get_server()->get_routes()['/wp/v2/sr_legal_consult']), 'consultation collection is absent from core REST routes');
// Exercise public discovery as an anonymous visitor, not as the runtime administrator.
wp_set_current_user(0);
$case_type_route = rest_do_request(new WP_REST_Request('GET', '/wp/v2/types/sr_legal_case'));
srlc_runtime_assert(in_array($case_type_route->get_status(), [401, 403, 404], true), 'anonymous REST type enumeration is denied for the confidential case type');
$public_search = new WP_REST_Request('GET', '/wp/v2/search');
$public_search->set_param('search', 'ACL Runtime Case');
$public_search->set_param('per_page', 100);
$public_search_response = rest_do_request($public_search);
$public_search_items = $public_search_response->get_data();
$search_leaked_case = false;
if (is_array($public_search_items)) {
    foreach ($public_search_items as $search_item) {
        if (isset($search_item['title']) && false !== stripos(wp_strip_all_tags((string) $search_item['title']), 'ACL Runtime Case')) {
            $search_leaked_case = true;
            break;
        }
    }
}
srlc_runtime_assert(200 === $public_search_response->get_status() && !$search_leaked_case, 'anonymous REST search cannot discover confidential case titles');

wp_set_current_user($client_a);
$implicit_query = new WP_Query(['post_status'=>['private','publish'],'posts_per_page'=>-1,'fields'=>'ids']);
srlc_runtime_assert(!in_array((int)$case_b, array_map('intval', $implicit_query->posts), true), 'implicit post-type queries do not leak unrelated confidential cases');
$any_query = new WP_Query(['post_type'=>'any','post_status'=>['private','publish'],'posts_per_page'=>-1,'fields'=>'ids']);
srlc_runtime_assert(!in_array((int)$case_b, array_map('intval', $any_query->posts), true), 'any-post-type queries do not leak unrelated confidential cases');
srlc_runtime_assert(get_page_by_path('contact') instanceof WP_Post, 'activation provisions the native contact page');

// Public publishing surfaces must not index or enumerate confidential cases.
wp_set_current_user(0);
$public_post_types = get_post_types(['public' => true], 'names');
srlc_runtime_assert(!in_array('sr_legal_case', $public_post_types, true), 'confidential case type is excluded from public post-type and sitemap discovery');
$feed_query = new WP_Query(['feed' => 'rss2', 'post_type' => 'any', 'post_status' => ['publish', 'private'], 'posts_per_page' => -1]);
$feed_case_ids = [];
foreach ((array) $feed_query->posts as $feed_post) {
    if ($feed_post instanceof WP_Post && 'sr_legal_case' === $feed_post->post_type) { $feed_case_ids[] = (int) $feed_post->ID; }
}
srlc_runtime_assert(empty($feed_case_ids), 'feed-style broad queries do not include confidential case records');
$case_revisions_route = rest_do_request(new WP_REST_Request('GET', '/wp/v2/sr_legal_case/' . (int) $case_a . '/revisions'));
srlc_runtime_assert(in_array($case_revisions_route->get_status(), [401, 403, 404], true), 'confidential case revisions are not exposed through core REST');
$case_comments_route = new WP_REST_Request('GET', '/wp/v2/comments');
$case_comments_route->set_param('post', (int) $case_a);
wp_set_current_user(0);
$case_comments_response = rest_do_request($case_comments_route);
$case_comment_items = $case_comments_response->get_data();
$comments_denied = in_array($case_comments_response->get_status(), [401, 403, 404], true);
$comments_empty = 200 === $case_comments_response->get_status() && (!is_array($case_comment_items) || 0 === count($case_comment_items));
srlc_runtime_assert($comments_denied || $comments_empty, 'anonymous REST comments query denies access or returns no comments for confidential cases');

echo "PASS: standalone Legal Core real WordPress runtime suite completed\n";
