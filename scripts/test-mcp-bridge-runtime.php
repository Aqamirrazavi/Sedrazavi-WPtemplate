<?php
/**
 * Live WordPress runtime contract test for SedRazavi MCP Bridge.
 * Run after activating the plugin: wp eval-file scripts/test-mcp-bridge-runtime.php
 */

function sr_mcp_assert($condition, $message) {
    if (!$condition) {
        fwrite(STDERR, "FAIL: " . $message . PHP_EOL);
        exit(1);
    }
}

function sr_mcp_request($method, $route, $params = array(), $json = false) {
    $request = new WP_REST_Request($method, $route);
    if ($json) {
        $request->set_header('content-type', 'application/json');
        $request->set_body(wp_json_encode($params));
    } else {
        $request->set_body_params($params);
    }
    return rest_do_request($request);
}

sr_mcp_assert(class_exists('SedRazavi_MCP_Bridge'), 'MCP bridge class must be loaded.');
$admin = get_user_by('login', 'qa_admin');
sr_mcp_assert($admin && $admin->ID, 'QA administrator must exist.');
wp_set_current_user((int) $admin->ID);

$health = rest_do_request(new WP_REST_Request('GET', '/sedrazavi-mcp/v1/health'));
sr_mcp_assert(200 === $health->get_status(), 'Health endpoint must return HTTP 200.');
sr_mcp_assert('ok' === $health->get_data()['status'], 'Health endpoint must report ok.');

$unauthorized = sr_mcp_request('POST', '/sedrazavi-mcp/v1/mcp', array('jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize'), true);
sr_mcp_assert(401 === $unauthorized->get_status(), 'MCP endpoint must reject requests without a bearer token.');
sr_mcp_assert(isset($unauthorized->get_headers()['www-authenticate']) || isset($unauthorized->get_headers()['WWW-Authenticate']), '401 response must advertise protected-resource metadata.');

$registration = sr_mcp_request('POST', '/sedrazavi-mcp/v1/oauth/register', array(
    'client_name' => 'SedRazavi MCP Runtime Test',
    'redirect_uris' => array('http://127.0.0.1:8090/callback'),
    'grant_types' => array('authorization_code', 'refresh_token'),
    'response_types' => array('code'),
    'token_endpoint_auth_method' => 'none',
));
sr_mcp_assert(201 === $registration->get_status(), 'Public OAuth client registration must return HTTP 201.');
$client_id = $registration->get_data()['client_id'];

$verifier = str_repeat('a', 43);
$challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
$resource = home_url('/wp-json/sedrazavi-mcp/v1/mcp');
$redirect_uri = 'http://127.0.0.1:8090/callback';
$authorize_params = array(
    'response_type' => 'code',
    'client_id' => $client_id,
    'redirect_uri' => $redirect_uri,
    'state' => 'runtime-state',
    'code_challenge' => $challenge,
    'code_challenge_method' => 'S256',
    'resource' => $resource,
    'scope' => 'mcp:read mcp:write',
);
$authorize_request = new WP_REST_Request('GET', '/sedrazavi-mcp/v1/oauth/authorize');
$authorize_request->set_query_params($authorize_params);
$auth_params_method = new ReflectionMethod('SedRazavi_MCP_Bridge', 'auth_request_params');
$auth_params_method->setAccessible(true);
$validated_auth = $auth_params_method->invoke(SedRazavi_MCP_Bridge::instance(), $authorize_request);
sr_mcp_assert(is_array($validated_auth) && $validated_auth['client_id'] === $client_id, 'Authorization request must validate exact client redirect and PKCE S256.');

$bad_redirect_params = $authorize_params;
$bad_redirect_params['redirect_uri'] = 'https://attacker.example/callback';
$bad_redirect_request = new WP_REST_Request('GET', '/sedrazavi-mcp/v1/oauth/authorize');
$bad_redirect_request->set_query_params($bad_redirect_params);
$bad_redirect_result = $auth_params_method->invoke(SedRazavi_MCP_Bridge::instance(), $bad_redirect_request);
sr_mcp_assert(is_wp_error($bad_redirect_result), 'Authorization must reject unregistered redirect URIs.');

$plain_pkce_params = $authorize_params;
$plain_pkce_params['code_challenge_method'] = 'plain';
$plain_pkce_request = new WP_REST_Request('GET', '/sedrazavi-mcp/v1/oauth/authorize');
$plain_pkce_request->set_query_params($plain_pkce_params);
$plain_pkce_result = $auth_params_method->invoke(SedRazavi_MCP_Bridge::instance(), $plain_pkce_request);
sr_mcp_assert(is_wp_error($plain_pkce_result), 'Authorization must reject plain PKCE.');

sr_mcp_assert(is_string($client_id) && 0 === strpos($client_id, 'sr_'), 'DCR must issue a public client_id.');

$code = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
set_transient('sr_mcp_code_' . hash('sha256', $code), array(
    'client_id' => $client_id,
    'redirect_uri' => $redirect_uri,
    'code_challenge' => $challenge,
    'scope' => array('mcp:read', 'mcp:write'),
    'resource' => $resource,
    'user_id' => (int) $admin->ID,
    'created_at' => time(),
), 300);

$token = sr_mcp_request('POST', '/sedrazavi-mcp/v1/oauth/token', array(
    'grant_type' => 'authorization_code',
    'client_id' => $client_id,
    'code' => $code,
    'redirect_uri' => $redirect_uri,
    'code_verifier' => $verifier,
    'resource' => $resource,
));
sr_mcp_assert(200 === $token->get_status(), 'Authorization code + PKCE exchange must return HTTP 200.');
$tokens = $token->get_data();
sr_mcp_assert(!empty($tokens['access_token']) && !empty($tokens['refresh_token']), 'Token response must include access and refresh tokens.');
sr_mcp_assert('Bearer' === $tokens['token_type'], 'Token type must be Bearer.');
$token_index = get_option('sedrazavi_mcp_token_index', array());
sr_mcp_assert(isset($token_index[$client_id]['access'][0]) && isset($token_index[$client_id]['refresh'][0]), 'Hashed token index must support administrator revocation.');
$bridge = SedRazavi_MCP_Bridge::instance();
sr_mcp_assert(false !== has_action('admin_menu', array($bridge, 'register_admin_page')), 'MCP client management screen must be registered in WordPress settings.');
sr_mcp_assert(false !== has_action('admin_post_sedrazavi_mcp_revoke_client', array($bridge, 'handle_revoke_client')), 'Administrator client revocation handler must be registered.');


$initialize_request = new WP_REST_Request('POST', '/sedrazavi-mcp/v1/mcp');
$initialize_request->set_header('content-type', 'application/json');
$initialize_request->set_header('Authorization', 'Bearer ' . $tokens['access_token']);
$initialize_request->set_body(wp_json_encode(array(
    'jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize',
    'params' => array('protocolVersion' => '2025-11-25', 'capabilities' => array(), 'clientInfo' => array('name' => 'runtime-test', 'version' => '1')),
)));
$initialize = rest_do_request($initialize_request);
sr_mcp_assert(200 === $initialize->get_status(), 'Authenticated MCP initialize must return HTTP 200.');
sr_mcp_assert(isset($initialize->get_data()['result']['serverInfo']['name']), 'Initialize response must include serverInfo.');

$modern_discover = new WP_REST_Request('POST', '/sedrazavi-mcp/v1/mcp');
$modern_discover->set_header('content-type', 'application/json');
$modern_discover->set_header('Authorization', 'Bearer ' . $tokens['access_token']);
$modern_discover->set_header('MCP-Protocol-Version', '2026-07-28');
$modern_discover->set_body(wp_json_encode(array(
    'jsonrpc' => '2.0',
    'id' => 'discover-1',
    'method' => 'server/discover',
    'params' => array('_meta' => array(
        'io.modelcontextprotocol/protocolVersion' => '2026-07-28',
        'io.modelcontextprotocol/clientCapabilities' => (object) array(),
    )),
)));
$discovered = rest_do_request($modern_discover);
sr_mcp_assert(200 === $discovered->get_status(), 'Modern server/discover must return HTTP 200.');
sr_mcp_assert(in_array('2026-07-28', $discovered->get_data()['result']['supportedVersions'], true), 'Modern discovery must advertise the 2026 protocol version.');

$list_request = new WP_REST_Request('POST', '/sedrazavi-mcp/v1/mcp');
$list_request->set_header('content-type', 'application/json');
$list_request->set_header('Authorization', 'Bearer ' . $tokens['access_token']);
$list_request->set_header('MCP-Protocol-Version', '2025-11-25');
$list_request->set_body(wp_json_encode(array('jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list')));
$list = rest_do_request($list_request);
sr_mcp_assert(200 === $list->get_status(), 'tools/list must return HTTP 200.');
$tool_names = array_map(function($tool) { return $tool['name']; }, $list->get_data()['result']['tools']);
sr_mcp_assert(in_array('get_site_info', $tool_names, true) && in_array('create_draft_page', $tool_names, true), 'Expected read and draft-only tools must be registered.');

$call = new WP_REST_Request('POST', '/sedrazavi-mcp/v1/mcp');
$call->set_header('content-type', 'application/json');
$call->set_header('Authorization', 'Bearer ' . $tokens['access_token']);
$call->set_header('MCP-Protocol-Version', '2025-11-25');
$call->set_body(wp_json_encode(array('jsonrpc' => '2.0', 'id' => 3, 'method' => 'tools/call', 'params' => array('name' => 'create_draft_page', 'arguments' => array('title' => 'MCP Runtime Draft', 'content' => '<p>Created by runtime test.</p>')))));
$created = rest_do_request($call);
sr_mcp_assert(200 === $created->get_status(), 'Draft creation tool call must return HTTP 200.');
$tool_text = $created->get_data()['result']['content'][0]['text'];
$tool_data = json_decode($tool_text, true);
sr_mcp_assert(isset($tool_data['id']) && 'draft' === $tool_data['status'], 'MCP page tool must create a draft, never publish.');
wp_delete_post((int) $tool_data['id'], true);

$refresh = sr_mcp_request('POST', '/sedrazavi-mcp/v1/oauth/token', array(
    'grant_type' => 'refresh_token',
    'client_id' => $client_id,
    'refresh_token' => $tokens['refresh_token'],
));
sr_mcp_assert(200 === $refresh->get_status(), 'Refresh token exchange must succeed.');
$rotated = $refresh->get_data();
sr_mcp_assert(!empty($rotated['refresh_token']) && $rotated['refresh_token'] !== $tokens['refresh_token'], 'Refresh tokens must rotate.');

$revoke = sr_mcp_request('POST', '/sedrazavi-mcp/v1/oauth/revoke', array('token' => $rotated['access_token']));
sr_mcp_assert(200 === $revoke->get_status(), 'Token revocation endpoint must return HTTP 200.');
$revoked = new WP_REST_Request('POST', '/sedrazavi-mcp/v1/mcp');
$revoked->set_header('Authorization', 'Bearer ' . $rotated['access_token']);
$revoked->set_header('content-type', 'application/json');
$revoked->set_body(wp_json_encode(array('jsonrpc' => '2.0', 'id' => 4, 'method' => 'ping')));
$revoked_response = rest_do_request($revoked);
sr_mcp_assert(401 === $revoked_response->get_status(), 'Revoked access tokens must be rejected.');

$second_refresh = sr_mcp_request('POST', '/sedrazavi-mcp/v1/oauth/token', array(
    'grant_type' => 'refresh_token',
    'client_id' => $client_id,
    'refresh_token' => $rotated['refresh_token'],
));
sr_mcp_assert(200 === $second_refresh->get_status(), 'A second refresh must issue a fresh token family before admin revocation.');

$bridge->revoke_client($client_id);
$clients_after_revoke = get_option('sedrazavi_mcp_oauth_clients', array());
$index_after_revoke = get_option('sedrazavi_mcp_token_index', array());
sr_mcp_assert(!isset($clients_after_revoke[$client_id]) && !isset($index_after_revoke[$client_id]), 'Administrator revocation must remove the client and its token index.');

$admin_revoked_request = new WP_REST_Request('POST', '/sedrazavi-mcp/v1/mcp');
$admin_revoked_request->set_header('Authorization', 'Bearer ' . $second_refresh->get_data()['access_token']);
$admin_revoked_request->set_header('content-type', 'application/json');
$admin_revoked_request->set_body(wp_json_encode(array('jsonrpc' => '2.0', 'id' => 5, 'method' => 'ping')));
$admin_revoked_response = rest_do_request($admin_revoked_request);
sr_mcp_assert(401 === $admin_revoked_response->get_status(), 'Administrator client revocation must invalidate all indexed access tokens.');

$refresh_after_admin_revoke = sr_mcp_request('POST', '/sedrazavi-mcp/v1/oauth/token', array(
    'grant_type' => 'refresh_token',
    'client_id' => $client_id,
    'refresh_token' => $second_refresh->get_data()['refresh_token'],
));
sr_mcp_assert(401 === $refresh_after_admin_revoke->get_status(), 'Administrator client revocation must disable further refresh exchanges.');

echo "PASS: MCP bridge live WordPress runtime, OAuth PKCE token exchange, refresh rotation, scoped tool calls, draft-only page creation, and revocation." . PHP_EOL;
