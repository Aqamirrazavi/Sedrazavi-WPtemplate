<?php
/**
 * Plugin Name: SedRazavi MCP Bridge
 * Description: Secure Streamable HTTP MCP server for WordPress with OAuth 2.1, PKCE, resource discovery, and scoped tools.
 * Version: 0.1.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * Text Domain: sedrazavi-mcp-bridge
 */

if (!defined('ABSPATH')) {
    exit;
}

final class SedRazavi_MCP_Bridge {
    const VERSION = '0.1.0';
    const NS = 'sedrazavi-mcp/v1';
    const RESOURCE_PATH = '/wp-json/sedrazavi-mcp/v1/mcp';
    const ACCESS_TTL = 900;
    const REFRESH_TTL = 2592000;

    private static $instance = null;

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('init', array($this, 'register_well_known_rewrites'));
        add_filter('query_vars', array($this, 'register_query_vars'));
        add_action('template_redirect', array($this, 'serve_well_known'), 0);
        add_action('rest_api_init', array($this, 'register_routes'));
        add_action('admin_menu', array($this, 'register_admin_page'));
        add_action('admin_post_sedrazavi_mcp_revoke_client', array($this, 'handle_revoke_client'));
    }

    public static function activate() {
        $self = self::instance();
        $self->register_well_known_rewrites();
        flush_rewrite_rules(false);
    }

    public static function deactivate() {
        flush_rewrite_rules(false);
    }

    public function register_well_known_rewrites() {
        add_rewrite_rule('^\.well-known/oauth-protected-resource/?$', 'index.php?sedrazavi_mcp_well_known=resource', 'top');
        add_rewrite_rule('^\\.well-known/oauth-protected-resource/.+/?$', 'index.php?sedrazavi_mcp_well_known=resource', 'top');
        add_rewrite_rule('^\.well-known/oauth-authorization-server/?$', 'index.php?sedrazavi_mcp_well_known=authorization', 'top');
    }

    public function register_query_vars($vars) {
        $vars[] = 'sedrazavi_mcp_well_known';
        return $vars;
    }

    private function issuer() {
        return untrailingslashit(home_url('/'));
    }

    private function resource_url() {
        return home_url(self::RESOURCE_PATH);
    }

    private function oauth_url($endpoint) {
        return rest_url(self::NS . '/oauth/' . ltrim($endpoint, '/'));
    }

    public function serve_well_known() {
        $kind = get_query_var('sedrazavi_mcp_well_known');
        if (!$kind) {
            return;
        }

        nocache_headers();
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');

        if ('resource' === $kind) {
            $payload = array(
                'resource' => $this->resource_url(),
                'authorization_servers' => array($this->issuer()),
                'scopes_supported' => array('mcp:read', 'mcp:write'),
                'bearer_methods_supported' => array('header'),
            );
        } elseif ('authorization' === $kind) {
            $payload = array(
                'issuer' => $this->issuer(),
                'authorization_endpoint' => $this->oauth_url('authorize'),
                'token_endpoint' => $this->oauth_url('token'),
                'registration_endpoint' => $this->oauth_url('register'),
                'revocation_endpoint' => $this->oauth_url('revoke'),
                'response_types_supported' => array('code'),
                'response_modes_supported' => array('query'),
                'grant_types_supported' => array('authorization_code', 'refresh_token'),
                'token_endpoint_auth_methods_supported' => array('none'),
                'code_challenge_methods_supported' => array('S256'),
                'scopes_supported' => array('mcp:read', 'mcp:write'),
                'client_id_metadata_document_supported' => true,
                'authorization_response_iss_parameter_supported' => true,
            );
        } else {
            status_header(404);
            echo wp_json_encode(array('error' => 'not_found'));
            exit;
        }

        echo wp_json_encode($payload);
        exit;
    }

    public function register_admin_page() {
        add_options_page(
            'SedRazavi MCP Bridge',
            'MCP Bridge',
            'manage_options',
            'sedrazavi-mcp-bridge',
            array($this, 'render_admin_page')
        );
    }

    public function render_admin_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        $clients = get_option('sedrazavi_mcp_oauth_clients', array());
        $token_index = get_option('sedrazavi_mcp_token_index', array());
        if (!is_array($clients)) {
            $clients = array();
        }
        if (!is_array($token_index)) {
            $token_index = array();
        }
        $client_ids = array_unique(array_merge(array_keys($clients), array_keys($token_index)));
        echo '<div class="wrap"><h1>SedRazavi MCP Bridge</h1>';
        echo '<p>Registered public OAuth clients and active token families. No plaintext access or refresh tokens are stored or displayed.</p>';
        if (isset($_GET['revoked'])) {
            echo '<div class="notice notice-success is-dismissible"><p>Client registration and all indexed tokens were revoked.</p></div>';
        }
        if (!$client_ids) {
            echo '<p>No OAuth clients have connected yet.</p></div>';
            return;
        }
        echo '<table class="widefat striped"><thead><tr><th>Client</th><th>Client ID</th><th>Redirect URIs</th><th>Last token activity</th><th>Actions</th></tr></thead><tbody>';
        foreach ($client_ids as $client_id) {
            $client = isset($clients[$client_id]) && is_array($clients[$client_id]) ? $clients[$client_id] : array();
            $tokens = isset($token_index[$client_id]) && is_array($token_index[$client_id]) ? $token_index[$client_id] : array();
            $name = isset($client['client_name']) ? $client['client_name'] : $client_id;
            $redirects = isset($client['redirect_uris']) ? implode(', ', (array) $client['redirect_uris']) : 'Client ID Metadata Document';
            $updated = !empty($tokens['updated_at']) ? date_i18n(get_option('date_format') . ' ' . get_option('time_format'), (int) $tokens['updated_at']) : '—';
            echo '<tr><td>' . esc_html($name) . '</td><td><code>' . esc_html($client_id) . '</code></td><td>' . esc_html($redirects) . '</td><td>' . esc_html($updated) . '</td><td>';
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
            echo '<input type="hidden" name="action" value="sedrazavi_mcp_revoke_client">';
            echo '<input type="hidden" name="client_id" value="' . esc_attr($client_id) . '">';
            wp_nonce_field('sedrazavi_mcp_revoke_client_' . $client_id);
            submit_button('Revoke client and tokens', 'delete small', 'submit', false);
            echo '</form></td></tr>';
        }
        echo '</tbody></table></div>';
    }

    public function revoke_client($client_id) {
        if (!is_string($client_id) || '' === $client_id || strlen($client_id) > 2048) {
            return false;
        }
        $clients = get_option('sedrazavi_mcp_oauth_clients', array());
        if (is_array($clients) && isset($clients[$client_id])) {
            unset($clients[$client_id]);
            update_option('sedrazavi_mcp_oauth_clients', $clients, false);
        }
        $token_index = get_option('sedrazavi_mcp_token_index', array());
        if (is_array($token_index) && isset($token_index[$client_id]) && is_array($token_index[$client_id])) {
            foreach (array('access', 'refresh') as $kind) {
                foreach ((array) ($token_index[$client_id][$kind] ?? array()) as $hash) {
                    if (is_string($hash) && preg_match('/^[a-f0-9]{64}$/', $hash)) {
                        delete_transient('sr_mcp_' . $kind . '_' . $hash);
                    }
                }
            }
            unset($token_index[$client_id]);
            update_option('sedrazavi_mcp_token_index', $token_index, false);
        }
        return true;
    }

    public function handle_revoke_client() {
        if (!current_user_can('manage_options')) {
            wp_die('You are not allowed to revoke MCP clients.', '', array('response' => 403));
        }
        $client_id = isset($_POST['client_id']) ? trim((string) wp_unslash($_POST['client_id'])) : '';
        if ('' === $client_id || strlen($client_id) > 2048) {
            wp_die('Invalid client identifier.', '', array('response' => 400));
        }
        check_admin_referer('sedrazavi_mcp_revoke_client_' . $client_id);

        $this->revoke_client($client_id);

        wp_safe_redirect(add_query_arg('revoked', '1', admin_url('options-general.php?page=sedrazavi-mcp-bridge')));
        exit;
    }

    public function register_routes() {
        register_rest_route(self::NS, '/health', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array($this, 'health'),
            'permission_callback' => '__return_true',
        ));
        register_rest_route(self::NS, '/oauth/register', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => array($this, 'register_client'),
            'permission_callback' => '__return_true',
        ));
        register_rest_route(self::NS, '/oauth/authorize', array(
            array('methods' => WP_REST_Server::READABLE, 'callback' => array($this, 'authorize'), 'permission_callback' => '__return_true'),
            array('methods' => WP_REST_Server::CREATABLE, 'callback' => array($this, 'authorize'), 'permission_callback' => '__return_true'),
        ));
        register_rest_route(self::NS, '/oauth/token', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => array($this, 'token'),
            'permission_callback' => '__return_true',
        ));
        register_rest_route(self::NS, '/oauth/revoke', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => array($this, 'revoke'),
            'permission_callback' => '__return_true',
        ));
        register_rest_route(self::NS, '/mcp', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => array($this, 'handle_mcp'),
            'permission_callback' => '__return_true',
        ));
    }

    public function health() {
        return rest_ensure_response(array(
            'status' => 'ok',
            'service' => 'SedRazavi MCP Bridge',
            'version' => self::VERSION,
            'transport' => 'streamable-http-json',
            'authorization' => 'oauth2.1-pkce',
        ));
    }

    private function json_error($message, $status, $code = 'invalid_request') {
        return new WP_REST_Response(array('error' => $code, 'error_description' => $message), $status);
    }

    private function rate_limit($bucket, $limit, $window) {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : 'unknown';
        $key = 'sr_mcp_rl_' . hash('sha256', $bucket . '|' . $ip);
        $count = (int) get_transient($key);
        if ($count >= $limit) {
            return false;
        }
        set_transient($key, $count + 1, $window);
        return true;
    }

    private function valid_redirect_uri($uri) {
        if (!is_string($uri) || '' === $uri || false !== strpos($uri, '#')) {
            return false;
        }
        $parts = wp_parse_url($uri);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }
        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        if ('https' === $scheme) {
            return true;
        }
        return 'http' === $scheme && in_array($host, array('127.0.0.1', 'localhost', '[::1]', '::1'), true);
    }

    private function client_metadata($client_id) {
        if (!is_string($client_id) || '' === $client_id) {
            return new WP_Error('invalid_client', 'A valid client_id is required.');
        }

        if (0 === strpos($client_id, 'https://')) {
            $response = wp_safe_remote_get($client_id, array(
                'timeout' => 6,
                'redirection' => 0,
                'limit_response_size' => 32768,
                'headers' => array('Accept' => 'application/json'),
            ));
            if (is_wp_error($response) || 200 !== (int) wp_remote_retrieve_response_code($response)) {
                return new WP_Error('invalid_client', 'Client metadata could not be retrieved.');
            }
            $metadata = json_decode(wp_remote_retrieve_body($response), true);
            if (!is_array($metadata) || empty($metadata['client_id']) || !hash_equals($client_id, (string) $metadata['client_id'])) {
                return new WP_Error('invalid_client', 'Client metadata document is invalid.');
            }
            if (isset($metadata['token_endpoint_auth_method']) && 'none' !== $metadata['token_endpoint_auth_method']) {
                return new WP_Error('invalid_client', 'Only public clients using token_endpoint_auth_method=none are supported.');
            }
            if (empty($metadata['redirect_uris']) || !is_array($metadata['redirect_uris'])) {
                return new WP_Error('invalid_client', 'Client metadata must include redirect_uris.');
            }
            foreach ($metadata['redirect_uris'] as $uri) {
                if (!$this->valid_redirect_uri($uri)) {
                    return new WP_Error('invalid_client', 'A client redirect URI is not permitted.');
                }
            }
            $metadata['grant_types'] = isset($metadata['grant_types']) ? (array) $metadata['grant_types'] : array('authorization_code');
            $metadata['response_types'] = isset($metadata['response_types']) ? (array) $metadata['response_types'] : array('code');
            if (!in_array('authorization_code', $metadata['grant_types'], true) || !in_array('code', $metadata['response_types'], true)) {
                return new WP_Error('invalid_client', 'Client must support authorization_code and code.');
            }
            return $metadata;
        }

        $clients = get_option('sedrazavi_mcp_oauth_clients', array());
        if (!is_array($clients) || empty($clients[$client_id])) {
            return new WP_Error('invalid_client', 'Unknown OAuth client.');
        }
        return $clients[$client_id];
    }

    public function register_client(WP_REST_Request $request) {
        if (!$this->rate_limit('register', 20, HOUR_IN_SECONDS)) {
            return $this->json_error('Client registration rate limit exceeded.', 429, 'rate_limited');
        }
        $params = $request->get_json_params();
        if (!is_array($params)) {
            $params = $request->get_params();
        }
        $redirects = isset($params['redirect_uris']) ? (array) $params['redirect_uris'] : array();
        if (!$redirects || count($redirects) > 10) {
            return $this->json_error('One to ten redirect_uris are required.', 400);
        }
        foreach ($redirects as $uri) {
            if (!$this->valid_redirect_uri($uri)) {
                return $this->json_error('Redirect URI must use HTTPS or a loopback HTTP address.', 400);
            }
        }
        $grants = isset($params['grant_types']) ? (array) $params['grant_types'] : array('authorization_code', 'refresh_token');
        $responses = isset($params['response_types']) ? (array) $params['response_types'] : array('code');
        if (!in_array('authorization_code', $grants, true) || !in_array('code', $responses, true)) {
            return $this->json_error('Only authorization_code with response_type=code is supported.', 400);
        }
        try {
            $client_id = 'sr_' . bin2hex(random_bytes(20));
        } catch (Exception $e) {
            return $this->json_error('Secure client identifier generation failed.', 503, 'server_error');
        }
        $metadata = array(
            'client_id' => $client_id,
            'client_name' => sanitize_text_field(isset($params['client_name']) ? $params['client_name'] : 'MCP Client'),
            'redirect_uris' => array_values($redirects),
            'grant_types' => array('authorization_code', 'refresh_token'),
            'response_types' => array('code'),
            'token_endpoint_auth_method' => 'none',
            'created_at' => time(),
        );
        $clients = get_option('sedrazavi_mcp_oauth_clients', array());
        if (!is_array($clients)) {
            $clients = array();
        }
        if (count($clients) >= 100) {
            return $this->json_error('OAuth client registry is full; remove unused clients in WordPress settings.', 507, 'server_error');
        }
        $clients[$client_id] = $metadata;
        update_option('sedrazavi_mcp_oauth_clients', $clients, false);

        return new WP_REST_Response(array(
            'client_id' => $client_id,
            'client_id_issued_at' => time(),
            'client_name' => $metadata['client_name'],
            'redirect_uris' => $metadata['redirect_uris'],
            'grant_types' => $metadata['grant_types'],
            'response_types' => $metadata['response_types'],
            'token_endpoint_auth_method' => 'none',
        ), 201);
    }

    private function auth_request_params(WP_REST_Request $request) {
        $params = $request->get_params();
        $client_id = isset($params['client_id']) ? (string) $params['client_id'] : '';
        $client = $this->client_metadata($client_id);
        if (is_wp_error($client)) {
            return $client;
        }
        $redirect = isset($params['redirect_uri']) ? (string) $params['redirect_uri'] : '';
        if (empty($client['redirect_uris']) || !in_array($redirect, (array) $client['redirect_uris'], true)) {
            return new WP_Error('invalid_request', 'redirect_uri does not exactly match the registered client.');
        }
        $state = isset($params['state']) ? (string) $params['state'] : '';
        $challenge = isset($params['code_challenge']) ? (string) $params['code_challenge'] : '';
        $method = isset($params['code_challenge_method']) ? (string) $params['code_challenge_method'] : '';
        $resource = isset($params['resource']) ? (string) $params['resource'] : '';
        $scope = isset($params['scope']) ? preg_split('/\s+/', trim((string) $params['scope'])) : array('mcp:read');
        if ('code' !== (isset($params['response_type']) ? $params['response_type'] : '') || '' === $state || !preg_match('/^[A-Za-z0-9_-]{43,128}$/', $challenge) || 'S256' !== $method) {
            return new WP_Error('invalid_request', 'Authorization Code with PKCE S256, state, and response_type=code are required.');
        }
        if (!hash_equals($this->resource_url(), $resource)) {
            return new WP_Error('invalid_target', 'The resource parameter must exactly match this MCP server URL.');
        }
        $allowed = array('mcp:read', 'mcp:write');
        $scope = array_values(array_unique(array_intersect($scope, $allowed)));
        if (!in_array('mcp:read', $scope, true)) {
            return new WP_Error('invalid_scope', 'The mcp:read scope is required.');
        }
        return array(
            'client_id' => $client_id,
            'client' => $client,
            'redirect_uri' => $redirect,
            'state' => $state,
            'code_challenge' => $challenge,
            'scope' => $scope,
            'resource' => $resource,
        );
    }

    public function authorize(WP_REST_Request $request) {
        $data = $this->auth_request_params($request);
        if (is_wp_error($data)) {
            return $this->json_error($data->get_error_message(), 400, $data->get_error_code());
        }

        if (!is_user_logged_in()) {
            $login_url = wp_login_url(add_query_arg($request->get_query_params(), $this->oauth_url('authorize')));
            wp_safe_redirect($login_url);
            exit;
        }
        if (!current_user_can('edit_posts') || (in_array('mcp:write', $data['scope'], true) && !current_user_can('manage_options'))) {
            return $this->json_error('The signed-in WordPress user is not permitted to authorize the requested scope.', 403, 'access_denied');
        }

        if ('GET' === $request->get_method()) {
            $action = esc_url($this->oauth_url('authorize'));
            $nonce = wp_nonce_field('sedrazavi_mcp_authorize', '_wpnonce', true, false);
            $scopes = esc_html(implode(', ', $data['scope']));
            $site = esc_html(get_bloginfo('name'));
            $client_name = esc_html(isset($data['client']['client_name']) ? $data['client']['client_name'] : $data['client_id']);
            $redirect_label = esc_html($data['redirect_uri']);
            $html = '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Authorize MCP access</title></head><body style="font-family:system-ui;max-width:620px;margin:8vh auto;padding:24px;line-height:1.6"><h1>Allow MCP access?</h1><p><strong>' . $client_name . '</strong> is requesting permission to connect to <strong>' . $site . '</strong>.</p><p>Redirect destination: <code>' . $redirect_label . '</code></p><p>Requested permissions: <strong>' . $scopes . '</strong></p><form method="post" action="' . $action . '">' . $nonce;
            foreach ($request->get_query_params() as $key => $value) {
                if (is_scalar($value) && !in_array($key, array('_wpnonce'), true)) {
                    $html .= '<input type="hidden" name="' . esc_attr($key) . '" value="' . esc_attr((string) $value) . '">';
                }
            }
            $html .= '<button type="submit" name="approve" value="yes" style="padding:12px 20px;background:#14532d;color:#fff;border:0;border-radius:8px;margin-right:8px">Approve</button><button type="submit" name="approve" value="no" style="padding:12px 20px;background:#334155;color:#fff;border:0;border-radius:8px">Deny</button></form></body></html>';
            wp_die($html, 'Authorize MCP access', array('response' => 200));
        }

        $nonce = isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';
        if (!wp_verify_nonce($nonce, 'sedrazavi_mcp_authorize')) {
            return $this->json_error('Authorization form nonce is invalid or expired.', 403, 'access_denied');
        }
        $approved = isset($_POST['approve']) && 'yes' === sanitize_text_field(wp_unslash($_POST['approve']));
        $redirect = $data['redirect_uri'];
        $query = array('state' => $data['state']);
        if (!$approved) {
            $query['error'] = 'access_denied';
            $query['error_description'] = 'The resource owner denied the request.';
        } else {
            try {
                $code = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
            } catch (Exception $e) {
                return $this->json_error('Secure authorization code generation failed.', 503, 'server_error');
            }
            $record = array(
                'client_id' => $data['client_id'],
                'redirect_uri' => $redirect,
                'code_challenge' => $data['code_challenge'],
                'scope' => $data['scope'],
                'resource' => $data['resource'],
                'user_id' => get_current_user_id(),
                'created_at' => time(),
            );
            set_transient('sr_mcp_code_' . hash('sha256', $code), $record, 300);
            $query['code'] = $code;
        }
        $query['iss'] = $this->issuer();
        wp_redirect(add_query_arg($query, $redirect), 302);
        exit;
    }

    private function token_response($client_id, $user_id, $scope, $resource) {
        try {
            $access = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
            $refresh = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
        } catch (Exception $e) {
            return $this->json_error('Secure token generation failed.', 503, 'server_error');
        }
        $now = time();
        $token_record = array(
            'client_id' => $client_id,
            'user_id' => (int) $user_id,
            'scope' => array_values($scope),
            'resource' => $resource,
            'issued_at' => $now,
        );
        set_transient('sr_mcp_access_' . hash('sha256', $access), $token_record, self::ACCESS_TTL);
        set_transient('sr_mcp_refresh_' . hash('sha256', $refresh), $token_record, self::REFRESH_TTL);
        $index = get_option('sedrazavi_mcp_token_index', array());
        if (!is_array($index)) {
            $index = array();
        }
        if (!isset($index[$client_id]) || !is_array($index[$client_id])) {
            $index[$client_id] = array('access' => array(), 'refresh' => array());
        }
        $access_hashes = array_merge((array) ($index[$client_id]['access'] ?? array()), array(hash('sha256', $access)));
        $refresh_hashes = array_merge((array) ($index[$client_id]['refresh'] ?? array()), array(hash('sha256', $refresh)));
        while (count($access_hashes) > 200) {
            $expired_hash = array_shift($access_hashes);
            delete_transient('sr_mcp_access_' . $expired_hash);
        }
        while (count($refresh_hashes) > 200) {
            $expired_hash = array_shift($refresh_hashes);
            delete_transient('sr_mcp_refresh_' . $expired_hash);
        }
        $index[$client_id]['access'] = $access_hashes;
        $index[$client_id]['refresh'] = $refresh_hashes;
        $index[$client_id]['user_id'] = (int) $user_id;
        $index[$client_id]['updated_at'] = $now;
        update_option('sedrazavi_mcp_token_index', $index, false);
        $response = new WP_REST_Response(array(
            'access_token' => $access,
            'token_type' => 'Bearer',
            'expires_in' => self::ACCESS_TTL,
            'refresh_token' => $refresh,
            'scope' => implode(' ', $scope),
        ), 200);
        $response->header('Cache-Control', 'no-store');
        $response->header('Pragma', 'no-cache');
        return $response;
    }

    public function token(WP_REST_Request $request) {
        if (!$this->rate_limit('token', 60, MINUTE_IN_SECONDS)) {
            return $this->json_error('Token endpoint rate limit exceeded.', 429, 'rate_limited');
        }
        $params = $request->get_body_params();
        if (!$params) {
            $params = $request->get_params();
        }
        $grant = isset($params['grant_type']) ? (string) $params['grant_type'] : '';
        $client_id = isset($params['client_id']) ? (string) $params['client_id'] : '';
        $client = $this->client_metadata($client_id);
        if (is_wp_error($client)) {
            return $this->json_error('OAuth client is invalid.', 401, 'invalid_client');
        }

        if ('authorization_code' === $grant) {
            $code = isset($params['code']) ? (string) $params['code'] : '';
            $redirect = isset($params['redirect_uri']) ? (string) $params['redirect_uri'] : '';
            $verifier = isset($params['code_verifier']) ? (string) $params['code_verifier'] : '';
            if ('' === $code || !preg_match('/^[A-Za-z0-9\-._~]{43,128}$/', $verifier)) {
                return $this->json_error('Authorization code and valid PKCE code_verifier are required.', 400);
            }
            $key = 'sr_mcp_code_' . hash('sha256', $code);
            $record = get_transient($key);
            if (!is_array($record)) {
                return $this->json_error('Authorization code is invalid or expired.', 400, 'invalid_grant');
            }
            delete_transient($key);
            $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
            if (!hash_equals((string) $record['client_id'], $client_id)
                || !hash_equals((string) $record['redirect_uri'], $redirect)
                || !hash_equals((string) $record['code_challenge'], $challenge)
                || !hash_equals((string) $record['resource'], isset($params['resource']) ? (string) $params['resource'] : '')) {
                return $this->json_error('Authorization code, redirect URI, PKCE verifier, or resource did not match.', 400, 'invalid_grant');
            }
            return $this->token_response($client_id, (int) $record['user_id'], (array) $record['scope'], (string) $record['resource']);
        }

        if ('refresh_token' === $grant) {
            $refresh = isset($params['refresh_token']) ? (string) $params['refresh_token'] : '';
            $key = 'sr_mcp_refresh_' . hash('sha256', $refresh);
            $record = get_transient($key);
            if (!is_array($record) || !hash_equals((string) $record['client_id'], $client_id)) {
                return $this->json_error('Refresh token is invalid or expired.', 400, 'invalid_grant');
            }
            delete_transient($key);
            return $this->token_response($client_id, (int) $record['user_id'], (array) $record['scope'], (string) $record['resource']);
        }

        return $this->json_error('Unsupported grant_type.', 400, 'unsupported_grant_type');
    }

    public function revoke(WP_REST_Request $request) {
        $params = $request->get_body_params();
        $token = isset($params['token']) ? (string) $params['token'] : '';
        if ('' !== $token) {
            delete_transient('sr_mcp_access_' . hash('sha256', $token));
            delete_transient('sr_mcp_refresh_' . hash('sha256', $token));
        }
        return new WP_REST_Response(null, 200);
    }

    private function bearer_record(WP_REST_Request $request) {
        $header = $request->get_header('authorization');
        if (!is_string($header) || !preg_match('/^Bearer\s+([A-Za-z0-9_-]{40,})$/i', trim($header), $matches)) {
            return new WP_Error('unauthorized', 'A valid bearer access token is required.');
        }
        $record = get_transient('sr_mcp_access_' . hash('sha256', $matches[1]));
        if (!is_array($record) || empty($record['user_id']) || empty($record['resource']) || !hash_equals($this->resource_url(), (string) $record['resource'])) {
            return new WP_Error('unauthorized', 'Bearer access token is invalid or expired.');
        }
        return $record;
    }

    private function tools() {
        return array(
            array(
                'name' => 'get_site_info',
                'description' => 'Read the current WordPress site name, URL, versions, active theme, and active plugin count.',
                'inputSchema' => array('type' => 'object', 'properties' => (object) array(), 'additionalProperties' => false),
            ),
            array(
                'name' => 'list_elementor_widgets',
                'description' => 'List registered Elementor widgets and their public titles.',
                'inputSchema' => array('type' => 'object', 'properties' => array(), 'additionalProperties' => false),
            ),
            array(
                'name' => 'list_elementor_templates',
                'description' => 'List Elementor library templates with IDs, titles, template types, and statuses.',
                'inputSchema' => array('type' => 'object', 'properties' => array(
                    'limit' => array('type' => 'integer', 'minimum' => 1, 'maximum' => 100),
                ), 'additionalProperties' => false),
            ),
            array(
                'name' => 'list_gutenberg_blocks',
                'description' => 'List registered Gutenberg block names.',
                'inputSchema' => array('type' => 'object', 'properties' => array(), 'additionalProperties' => false),
            ),
            array(
                'name' => 'create_draft_page',
                'description' => 'Create a private draft WordPress page. Requires the mcp:write scope and the user capability to edit pages.',
                'inputSchema' => array('type' => 'object', 'properties' => array(
                    'title' => array('type' => 'string', 'minLength' => 1, 'maxLength' => 160),
                    'content' => array('type' => 'string', 'maxLength' => 50000),
                ), 'required' => array('title', 'content'), 'additionalProperties' => false),
            ),
        );
    }

    private function tool_result($data) {
        return array('content' => array(array('type' => 'text', 'text' => wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))));
    }

    private function call_tool($name, $args, $record) {
        if (!is_array($args)) {
            $args = array();
        }
        switch ($name) {
            case 'get_site_info':
                $theme = wp_get_theme();
                return $this->tool_result(array(
                    'name' => get_bloginfo('name'),
                    'url' => home_url('/'),
                    'wordpress_version' => get_bloginfo('version'),
                    'php_version' => PHP_VERSION,
                    'active_theme' => $theme ? $theme->get('Name') : '',
                    'elementor_version' => defined('ELEMENTOR_VERSION') ? ELEMENTOR_VERSION : null,
                    'active_plugins_count' => count((array) get_option('active_plugins', array())),
                ));

            case 'list_elementor_widgets':
                if (!class_exists('\Elementor\Plugin') || !isset(\Elementor\Plugin::$instance->widgets_manager)) {
                    return $this->tool_result(array('available' => false, 'reason' => 'Elementor is not active.'));
                }
                $items = array();
                foreach (\Elementor\Plugin::$instance->widgets_manager->get_widget_types() as $widget) {
                    if (is_object($widget) && method_exists($widget, 'get_name')) {
                        $items[] = array(
                            'name' => sanitize_key($widget->get_name()),
                            'title' => method_exists($widget, 'get_title') ? wp_strip_all_tags($widget->get_title()) : '',
                        );
                    }
                }
                return $this->tool_result($items);

            case 'list_elementor_templates':
                if (!post_type_exists('elementor_library')) {
                    return $this->tool_result(array('available' => false, 'reason' => 'Elementor library post type is unavailable.'));
                }
                $limit = isset($args['limit']) ? max(1, min(100, absint($args['limit']))) : 50;
                $query_args = array(
                    'post_type' => 'elementor_library',
                    'posts_per_page' => $limit,
                    'orderby' => 'title',
                    'order' => 'ASC',
                    'suppress_filters' => false,
                );
                if (current_user_can('edit_others_posts')) {
                    // Editors and administrators may inspect all readable library entries.
                    $query_args['post_status'] = array('publish', 'draft', 'private');
                    $posts = get_posts($query_args);
                } else {
                    // A connected author may see public templates and only their own non-public entries.
                    $query_args['post_status'] = 'publish';
                    $published = get_posts($query_args);
                    $query_args['post_status'] = array('draft', 'private');
                    $query_args['author'] = get_current_user_id();
                    $owned = get_posts($query_args);
                    $by_id = array();
                    foreach (array_merge($published, $owned) as $post) {
                        $by_id[(int) $post->ID] = $post;
                    }
                    $posts = array_slice(array_values($by_id), 0, $limit);
                }
                $items = array();
                foreach ($posts as $post) {
                    $items[] = array(
                        'id' => (int) $post->ID,
                        'title' => get_the_title($post),
                        'status' => $post->post_status,
                        'template_type' => (string) get_post_meta($post->ID, '_elementor_template_type', true),
                    );
                }
                return $this->tool_result($items);

            case 'list_gutenberg_blocks':
                if (!class_exists('WP_Block_Type_Registry')) {
                    return $this->tool_result(array());
                }
                return $this->tool_result(array_values(array_keys(WP_Block_Type_Registry::get_instance()->get_all_registered())));

            case 'create_draft_page':
                if (!in_array('mcp:write', (array) $record['scope'], true) || !current_user_can('manage_options') || !current_user_can('edit_pages')) {
                    return new WP_Error('forbidden', 'The token or WordPress user is not authorized to create draft pages.');
                }
                $title = isset($args['title']) ? sanitize_text_field($args['title']) : '';
                $content = isset($args['content']) ? wp_kses_post($args['content']) : '';
                if ('' === $title || strlen($title) > 160 || strlen($content) > 50000) {
                    return new WP_Error('invalid_params', 'A valid title and content are required.');
                }
                $post_id = wp_insert_post(array(
                    'post_type' => 'page',
                    'post_status' => 'draft',
                    'post_title' => $title,
                    'post_content' => $content,
                    'post_author' => get_current_user_id(),
                ), true);
                if (is_wp_error($post_id)) {
                    return $post_id;
                }
                return $this->tool_result(array('id' => (int) $post_id, 'status' => 'draft', 'edit_url' => get_edit_post_link($post_id, 'raw')));

            default:
                return new WP_Error('method_not_found', 'Unknown MCP tool.');
        }
    }

    private function rpc_response($id, $result = null, $error = null, $version = '2025-11-25') {
        $payload = array('jsonrpc' => '2.0', 'id' => $id);
        if (null !== $error) {
            $payload['error'] = $error;
        } else {
            $payload['result'] = $result;
        }
        $response = new WP_REST_Response($payload, 200);
        $response->header('MCP-Protocol-Version', $version);
        return $response;
    }

    public function handle_mcp(WP_REST_Request $request) {
        $record = $this->bearer_record($request);
        if (is_wp_error($record)) {
            $response = new WP_REST_Response(array('error' => 'unauthorized', 'message' => 'Authentication required.'), 401);
            $response->header('WWW-Authenticate', 'Bearer resource_metadata="' . home_url('/.well-known/oauth-protected-resource/wp-json/sedrazavi-mcp/v1/mcp') . '", scope="mcp:read"');
            return $response;
        }
        wp_set_current_user((int) $record['user_id']);
        if (!current_user_can('edit_posts')) {
            return new WP_REST_Response(array('error' => 'forbidden'), 403);
        }

        $body = $request->get_json_params();
        if (!is_array($body) || '2.0' !== (isset($body['jsonrpc']) ? $body['jsonrpc'] : '') || empty($body['method'])) {
            return $this->rpc_response(isset($body['id']) ? $body['id'] : null, null, array('code' => -32600, 'message' => 'Invalid JSON-RPC request.'));
        }
        $id = array_key_exists('id', $body) ? $body['id'] : null;
        $method = (string) $body['method'];
        $params = isset($body['params']) && is_array($body['params']) ? $body['params'] : array();
        $is_notification = 0 === strpos($method, 'notifications/');
        if ($is_notification && array_key_exists('id', $body)) {
            return new WP_REST_Response(array('jsonrpc' => '2.0', 'id' => null, 'error' => array('code' => -32600, 'message' => 'Notifications must not include an id.')), 400);
        }
        if (!$is_notification && (!is_string($id) && !is_int($id))) {
            return new WP_REST_Response(array('jsonrpc' => '2.0', 'id' => null, 'error' => array('code' => -32600, 'message' => 'Request id must be a string or integer.')), 400);
        }
        $meta = isset($params['_meta']) && is_array($params['_meta']) ? $params['_meta'] : array();
        $meta_version = isset($meta['io.modelcontextprotocol/protocolVersion']) ? (string) $meta['io.modelcontextprotocol/protocolVersion'] : '';
        $header_version = (string) $request->get_header('mcp-protocol-version');

        if ('server/discover' === $method) {
            if ('2026-07-28' !== $header_version || '2026-07-28' !== $meta_version) {
                return new WP_REST_Response(array(
                    'jsonrpc' => '2.0',
                    'id' => $id,
                    'error' => array('code' => -32022, 'message' => 'Unsupported or missing MCP protocol version.'),
                ), 400);
            }
            return $this->rpc_response($id, array(
                'resultType' => 'complete',
                'supportedVersions' => array('2026-07-28', '2025-11-25'),
                'capabilities' => array('tools' => (object) array()),
                '_meta' => array('io.modelcontextprotocol/serverInfo' => array('name' => 'SedRazavi WordPress MCP', 'version' => self::VERSION)),
                'instructions' => 'WordPress tools are scoped to the authenticated user. Page creation always creates drafts.',
            ), null, '2026-07-28');
        }

        if ('initialize' === $method) {
            $requested = isset($params['protocolVersion']) ? (string) $params['protocolVersion'] : '2025-11-25';
            $version = '2025-11-25' === $requested ? '2025-11-25' : '2025-11-25';
            return $this->rpc_response($id, array(
                'protocolVersion' => $version,
                'capabilities' => array('tools' => array('listChanged' => false)),
                'serverInfo' => array('name' => 'SedRazavi WordPress MCP', 'version' => self::VERSION),
                'instructions' => 'WordPress operations are scoped to the authenticated user. Page creation always creates drafts.',
            ), null, $version);
        }

        if (!in_array($header_version, array('2026-07-28', '2025-11-25'), true)) {
            return new WP_REST_Response(array(
                'jsonrpc' => '2.0',
                'id' => $id,
                'error' => array('code' => -32022, 'message' => 'Unsupported or missing MCP-Protocol-Version header.'),
            ), 400);
        }
        if (('2026-07-28' === $header_version && !hash_equals($header_version, $meta_version)) || ('' !== $meta_version && !hash_equals($header_version, $meta_version))) {
            return $this->rpc_response($id, null, array('code' => -32020, 'message' => 'MCP protocol version header does not match request metadata.'), $header_version);
        }
        if ('2026-07-28' === $header_version && (!array_key_exists('io.modelcontextprotocol/clientCapabilities', $meta) || !is_array($meta['io.modelcontextprotocol/clientCapabilities']))) {
            return $this->rpc_response($id, null, array('code' => -32602, 'message' => 'Modern MCP requests must include clientCapabilities metadata.'), $header_version);
        }

        if (0 === strpos($method, 'notifications/')) {
            $response = new WP_REST_Response(null, 202);
            $response->header('MCP-Protocol-Version', $header_version);
            return $response;
        }
        if ('ping' === $method) {
            return $this->rpc_response($id, new stdClass(), null, $header_version);
        }
        if ('tools/list' === $method) {
            return $this->rpc_response($id, array('tools' => $this->tools()), null, $header_version);
        }
        if ('tools/call' === $method) {
            $name = isset($params['name']) ? sanitize_key($params['name']) : '';
            $args = isset($params['arguments']) ? $params['arguments'] : array();
            $result = $this->call_tool($name, $args, $record);
            if (is_wp_error($result)) {
                return $this->rpc_response($id, array(
                    'content' => array(array('type' => 'text', 'text' => $result->get_error_message())),
                    'isError' => true,
                ), null, $header_version);
            }
            return $this->rpc_response($id, $result, null, $header_version);
        }
        return $this->rpc_response($id, null, array('code' => -32601, 'message' => 'Method not found.'), $header_version);
    }
}

SedRazavi_MCP_Bridge::instance();
register_activation_hook(__FILE__, array('SedRazavi_MCP_Bridge', 'activate'));
register_deactivation_hook(__FILE__, array('SedRazavi_MCP_Bridge', 'deactivate'));
, 'index.php?sedrazavi_mcp_well_known=resource', 'top');
        add_rewrite_rule('^\.well-known/oauth-authorization-server/?$', 'index.php?sedrazavi_mcp_well_known=authorization', 'top');
    }

    public function register_query_vars($vars) {
        $vars[] = 'sedrazavi_mcp_well_known';
        return $vars;
    }

    private function issuer() {
        return untrailingslashit(home_url('/'));
    }

    private function resource_url() {
        return home_url(self::RESOURCE_PATH);
    }

    private function oauth_url($endpoint) {
        return rest_url(self::NS . '/oauth/' . ltrim($endpoint, '/'));
    }

    public function serve_well_known() {
        $kind = get_query_var('sedrazavi_mcp_well_known');
        if (!$kind) {
            return;
        }

        nocache_headers();
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');

        if ('resource' === $kind) {
            $payload = array(
                'resource' => $this->resource_url(),
                'authorization_servers' => array($this->issuer()),
                'scopes_supported' => array('mcp:read', 'mcp:write'),
                'bearer_methods_supported' => array('header'),
            );
        } elseif ('authorization' === $kind) {
            $payload = array(
                'issuer' => $this->issuer(),
                'authorization_endpoint' => $this->oauth_url('authorize'),
                'token_endpoint' => $this->oauth_url('token'),
                'registration_endpoint' => $this->oauth_url('register'),
                'revocation_endpoint' => $this->oauth_url('revoke'),
                'response_types_supported' => array('code'),
                'response_modes_supported' => array('query'),
                'grant_types_supported' => array('authorization_code', 'refresh_token'),
                'token_endpoint_auth_methods_supported' => array('none'),
                'code_challenge_methods_supported' => array('S256'),
                'scopes_supported' => array('mcp:read', 'mcp:write'),
                'client_id_metadata_document_supported' => true,
                'authorization_response_iss_parameter_supported' => true,
            );
        } else {
            status_header(404);
            echo wp_json_encode(array('error' => 'not_found'));
            exit;
        }

        echo wp_json_encode($payload);
        exit;
    }

    public function register_admin_page() {
        add_options_page(
            'SedRazavi MCP Bridge',
            'MCP Bridge',
            'manage_options',
            'sedrazavi-mcp-bridge',
            array($this, 'render_admin_page')
        );
    }

    public function render_admin_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        $clients = get_option('sedrazavi_mcp_oauth_clients', array());
        $token_index = get_option('sedrazavi_mcp_token_index', array());
        if (!is_array($clients)) {
            $clients = array();
        }
        if (!is_array($token_index)) {
            $token_index = array();
        }
        $client_ids = array_unique(array_merge(array_keys($clients), array_keys($token_index)));
        echo '<div class="wrap"><h1>SedRazavi MCP Bridge</h1>';
        echo '<p>Registered public OAuth clients and active token families. No plaintext access or refresh tokens are stored or displayed.</p>';
        if (isset($_GET['revoked'])) {
            echo '<div class="notice notice-success is-dismissible"><p>Client registration and all indexed tokens were revoked.</p></div>';
        }
        if (!$client_ids) {
            echo '<p>No OAuth clients have connected yet.</p></div>';
            return;
        }
        echo '<table class="widefat striped"><thead><tr><th>Client</th><th>Client ID</th><th>Redirect URIs</th><th>Last token activity</th><th>Actions</th></tr></thead><tbody>';
        foreach ($client_ids as $client_id) {
            $client = isset($clients[$client_id]) && is_array($clients[$client_id]) ? $clients[$client_id] : array();
            $tokens = isset($token_index[$client_id]) && is_array($token_index[$client_id]) ? $token_index[$client_id] : array();
            $name = isset($client['client_name']) ? $client['client_name'] : $client_id;
            $redirects = isset($client['redirect_uris']) ? implode(', ', (array) $client['redirect_uris']) : 'Client ID Metadata Document';
            $updated = !empty($tokens['updated_at']) ? date_i18n(get_option('date_format') . ' ' . get_option('time_format'), (int) $tokens['updated_at']) : '—';
            echo '<tr><td>' . esc_html($name) . '</td><td><code>' . esc_html($client_id) . '</code></td><td>' . esc_html($redirects) . '</td><td>' . esc_html($updated) . '</td><td>';
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
            echo '<input type="hidden" name="action" value="sedrazavi_mcp_revoke_client">';
            echo '<input type="hidden" name="client_id" value="' . esc_attr($client_id) . '">';
            wp_nonce_field('sedrazavi_mcp_revoke_client_' . $client_id);
            submit_button('Revoke client and tokens', 'delete small', 'submit', false);
            echo '</form></td></tr>';
        }
        echo '</tbody></table></div>';
    }

    public function revoke_client($client_id) {
        if (!is_string($client_id) || '' === $client_id || strlen($client_id) > 2048) {
            return false;
        }
        $clients = get_option('sedrazavi_mcp_oauth_clients', array());
        if (is_array($clients) && isset($clients[$client_id])) {
            unset($clients[$client_id]);
            update_option('sedrazavi_mcp_oauth_clients', $clients, false);
        }
        $token_index = get_option('sedrazavi_mcp_token_index', array());
        if (is_array($token_index) && isset($token_index[$client_id]) && is_array($token_index[$client_id])) {
            foreach (array('access', 'refresh') as $kind) {
                foreach ((array) ($token_index[$client_id][$kind] ?? array()) as $hash) {
                    if (is_string($hash) && preg_match('/^[a-f0-9]{64}$/', $hash)) {
                        delete_transient('sr_mcp_' . $kind . '_' . $hash);
                    }
                }
            }
            unset($token_index[$client_id]);
            update_option('sedrazavi_mcp_token_index', $token_index, false);
        }
        return true;
    }

    public function handle_revoke_client() {
        if (!current_user_can('manage_options')) {
            wp_die('You are not allowed to revoke MCP clients.', '', array('response' => 403));
        }
        $client_id = isset($_POST['client_id']) ? trim((string) wp_unslash($_POST['client_id'])) : '';
        if ('' === $client_id || strlen($client_id) > 2048) {
            wp_die('Invalid client identifier.', '', array('response' => 400));
        }
        check_admin_referer('sedrazavi_mcp_revoke_client_' . $client_id);

        $this->revoke_client($client_id);

        wp_safe_redirect(add_query_arg('revoked', '1', admin_url('options-general.php?page=sedrazavi-mcp-bridge')));
        exit;
    }

    public function register_routes() {
        register_rest_route(self::NS, '/health', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array($this, 'health'),
            'permission_callback' => '__return_true',
        ));
        register_rest_route(self::NS, '/oauth/register', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => array($this, 'register_client'),
            'permission_callback' => '__return_true',
        ));
        register_rest_route(self::NS, '/oauth/authorize', array(
            array('methods' => WP_REST_Server::READABLE, 'callback' => array($this, 'authorize'), 'permission_callback' => '__return_true'),
            array('methods' => WP_REST_Server::CREATABLE, 'callback' => array($this, 'authorize'), 'permission_callback' => '__return_true'),
        ));
        register_rest_route(self::NS, '/oauth/token', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => array($this, 'token'),
            'permission_callback' => '__return_true',
        ));
        register_rest_route(self::NS, '/oauth/revoke', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => array($this, 'revoke'),
            'permission_callback' => '__return_true',
        ));
        register_rest_route(self::NS, '/mcp', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => array($this, 'handle_mcp'),
            'permission_callback' => '__return_true',
        ));
    }

    public function health() {
        return rest_ensure_response(array(
            'status' => 'ok',
            'service' => 'SedRazavi MCP Bridge',
            'version' => self::VERSION,
            'transport' => 'streamable-http-json',
            'authorization' => 'oauth2.1-pkce',
        ));
    }

    private function json_error($message, $status, $code = 'invalid_request') {
        return new WP_REST_Response(array('error' => $code, 'error_description' => $message), $status);
    }

    private function rate_limit($bucket, $limit, $window) {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : 'unknown';
        $key = 'sr_mcp_rl_' . hash('sha256', $bucket . '|' . $ip);
        $count = (int) get_transient($key);
        if ($count >= $limit) {
            return false;
        }
        set_transient($key, $count + 1, $window);
        return true;
    }

    private function valid_redirect_uri($uri) {
        if (!is_string($uri) || '' === $uri || false !== strpos($uri, '#')) {
            return false;
        }
        $parts = wp_parse_url($uri);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }
        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        if ('https' === $scheme) {
            return true;
        }
        return 'http' === $scheme && in_array($host, array('127.0.0.1', 'localhost', '[::1]', '::1'), true);
    }

    private function client_metadata($client_id) {
        if (!is_string($client_id) || '' === $client_id) {
            return new WP_Error('invalid_client', 'A valid client_id is required.');
        }

        if (0 === strpos($client_id, 'https://')) {
            $response = wp_safe_remote_get($client_id, array(
                'timeout' => 6,
                'redirection' => 0,
                'limit_response_size' => 32768,
                'headers' => array('Accept' => 'application/json'),
            ));
            if (is_wp_error($response) || 200 !== (int) wp_remote_retrieve_response_code($response)) {
                return new WP_Error('invalid_client', 'Client metadata could not be retrieved.');
            }
            $metadata = json_decode(wp_remote_retrieve_body($response), true);
            if (!is_array($metadata) || empty($metadata['client_id']) || !hash_equals($client_id, (string) $metadata['client_id'])) {
                return new WP_Error('invalid_client', 'Client metadata document is invalid.');
            }
            if (isset($metadata['token_endpoint_auth_method']) && 'none' !== $metadata['token_endpoint_auth_method']) {
                return new WP_Error('invalid_client', 'Only public clients using token_endpoint_auth_method=none are supported.');
            }
            if (empty($metadata['redirect_uris']) || !is_array($metadata['redirect_uris'])) {
                return new WP_Error('invalid_client', 'Client metadata must include redirect_uris.');
            }
            foreach ($metadata['redirect_uris'] as $uri) {
                if (!$this->valid_redirect_uri($uri)) {
                    return new WP_Error('invalid_client', 'A client redirect URI is not permitted.');
                }
            }
            $metadata['grant_types'] = isset($metadata['grant_types']) ? (array) $metadata['grant_types'] : array('authorization_code');
            $metadata['response_types'] = isset($metadata['response_types']) ? (array) $metadata['response_types'] : array('code');
            if (!in_array('authorization_code', $metadata['grant_types'], true) || !in_array('code', $metadata['response_types'], true)) {
                return new WP_Error('invalid_client', 'Client must support authorization_code and code.');
            }
            return $metadata;
        }

        $clients = get_option('sedrazavi_mcp_oauth_clients', array());
        if (!is_array($clients) || empty($clients[$client_id])) {
            return new WP_Error('invalid_client', 'Unknown OAuth client.');
        }
        return $clients[$client_id];
    }

    public function register_client(WP_REST_Request $request) {
        if (!$this->rate_limit('register', 20, HOUR_IN_SECONDS)) {
            return $this->json_error('Client registration rate limit exceeded.', 429, 'rate_limited');
        }
        $params = $request->get_json_params();
        if (!is_array($params)) {
            $params = $request->get_params();
        }
        $redirects = isset($params['redirect_uris']) ? (array) $params['redirect_uris'] : array();
        if (!$redirects || count($redirects) > 10) {
            return $this->json_error('One to ten redirect_uris are required.', 400);
        }
        foreach ($redirects as $uri) {
            if (!$this->valid_redirect_uri($uri)) {
                return $this->json_error('Redirect URI must use HTTPS or a loopback HTTP address.', 400);
            }
        }
        $grants = isset($params['grant_types']) ? (array) $params['grant_types'] : array('authorization_code', 'refresh_token');
        $responses = isset($params['response_types']) ? (array) $params['response_types'] : array('code');
        if (!in_array('authorization_code', $grants, true) || !in_array('code', $responses, true)) {
            return $this->json_error('Only authorization_code with response_type=code is supported.', 400);
        }
        try {
            $client_id = 'sr_' . bin2hex(random_bytes(20));
        } catch (Exception $e) {
            return $this->json_error('Secure client identifier generation failed.', 503, 'server_error');
        }
        $metadata = array(
            'client_id' => $client_id,
            'client_name' => sanitize_text_field(isset($params['client_name']) ? $params['client_name'] : 'MCP Client'),
            'redirect_uris' => array_values($redirects),
            'grant_types' => array('authorization_code', 'refresh_token'),
            'response_types' => array('code'),
            'token_endpoint_auth_method' => 'none',
            'created_at' => time(),
        );
        $clients = get_option('sedrazavi_mcp_oauth_clients', array());
        if (!is_array($clients)) {
            $clients = array();
        }
        if (count($clients) >= 100) {
            return $this->json_error('OAuth client registry is full; remove unused clients in WordPress settings.', 507, 'server_error');
        }
        $clients[$client_id] = $metadata;
        update_option('sedrazavi_mcp_oauth_clients', $clients, false);

        return new WP_REST_Response(array(
            'client_id' => $client_id,
            'client_id_issued_at' => time(),
            'client_name' => $metadata['client_name'],
            'redirect_uris' => $metadata['redirect_uris'],
            'grant_types' => $metadata['grant_types'],
            'response_types' => $metadata['response_types'],
            'token_endpoint_auth_method' => 'none',
        ), 201);
    }

    private function auth_request_params(WP_REST_Request $request) {
        $params = $request->get_params();
        $client_id = isset($params['client_id']) ? (string) $params['client_id'] : '';
        $client = $this->client_metadata($client_id);
        if (is_wp_error($client)) {
            return $client;
        }
        $redirect = isset($params['redirect_uri']) ? (string) $params['redirect_uri'] : '';
        if (empty($client['redirect_uris']) || !in_array($redirect, (array) $client['redirect_uris'], true)) {
            return new WP_Error('invalid_request', 'redirect_uri does not exactly match the registered client.');
        }
        $state = isset($params['state']) ? (string) $params['state'] : '';
        $challenge = isset($params['code_challenge']) ? (string) $params['code_challenge'] : '';
        $method = isset($params['code_challenge_method']) ? (string) $params['code_challenge_method'] : '';
        $resource = isset($params['resource']) ? (string) $params['resource'] : '';
        $scope = isset($params['scope']) ? preg_split('/\s+/', trim((string) $params['scope'])) : array('mcp:read');
        if ('code' !== (isset($params['response_type']) ? $params['response_type'] : '') || '' === $state || !preg_match('/^[A-Za-z0-9_-]{43,128}$/', $challenge) || 'S256' !== $method) {
            return new WP_Error('invalid_request', 'Authorization Code with PKCE S256, state, and response_type=code are required.');
        }
        if (!hash_equals($this->resource_url(), $resource)) {
            return new WP_Error('invalid_target', 'The resource parameter must exactly match this MCP server URL.');
        }
        $allowed = array('mcp:read', 'mcp:write');
        $scope = array_values(array_unique(array_intersect($scope, $allowed)));
        if (!in_array('mcp:read', $scope, true)) {
            return new WP_Error('invalid_scope', 'The mcp:read scope is required.');
        }
        return array(
            'client_id' => $client_id,
            'client' => $client,
            'redirect_uri' => $redirect,
            'state' => $state,
            'code_challenge' => $challenge,
            'scope' => $scope,
            'resource' => $resource,
        );
    }

    public function authorize(WP_REST_Request $request) {
        $data = $this->auth_request_params($request);
        if (is_wp_error($data)) {
            return $this->json_error($data->get_error_message(), 400, $data->get_error_code());
        }

        if (!is_user_logged_in()) {
            $login_url = wp_login_url(add_query_arg($request->get_query_params(), $this->oauth_url('authorize')));
            wp_safe_redirect($login_url);
            exit;
        }
        if (!current_user_can('edit_posts') || (in_array('mcp:write', $data['scope'], true) && !current_user_can('manage_options'))) {
            return $this->json_error('The signed-in WordPress user is not permitted to authorize the requested scope.', 403, 'access_denied');
        }

        if ('GET' === $request->get_method()) {
            $action = esc_url($this->oauth_url('authorize'));
            $nonce = wp_nonce_field('sedrazavi_mcp_authorize', '_wpnonce', true, false);
            $scopes = esc_html(implode(', ', $data['scope']));
            $site = esc_html(get_bloginfo('name'));
            $client_name = esc_html(isset($data['client']['client_name']) ? $data['client']['client_name'] : $data['client_id']);
            $redirect_label = esc_html($data['redirect_uri']);
            $html = '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Authorize MCP access</title></head><body style="font-family:system-ui;max-width:620px;margin:8vh auto;padding:24px;line-height:1.6"><h1>Allow MCP access?</h1><p><strong>' . $client_name . '</strong> is requesting permission to connect to <strong>' . $site . '</strong>.</p><p>Redirect destination: <code>' . $redirect_label . '</code></p><p>Requested permissions: <strong>' . $scopes . '</strong></p><form method="post" action="' . $action . '">' . $nonce;
            foreach ($request->get_query_params() as $key => $value) {
                if (is_scalar($value) && !in_array($key, array('_wpnonce'), true)) {
                    $html .= '<input type="hidden" name="' . esc_attr($key) . '" value="' . esc_attr((string) $value) . '">';
                }
            }
            $html .= '<button type="submit" name="approve" value="yes" style="padding:12px 20px;background:#14532d;color:#fff;border:0;border-radius:8px;margin-right:8px">Approve</button><button type="submit" name="approve" value="no" style="padding:12px 20px;background:#334155;color:#fff;border:0;border-radius:8px">Deny</button></form></body></html>';
            wp_die($html, 'Authorize MCP access', array('response' => 200));
        }

        $nonce = isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';
        if (!wp_verify_nonce($nonce, 'sedrazavi_mcp_authorize')) {
            return $this->json_error('Authorization form nonce is invalid or expired.', 403, 'access_denied');
        }
        $approved = isset($_POST['approve']) && 'yes' === sanitize_text_field(wp_unslash($_POST['approve']));
        $redirect = $data['redirect_uri'];
        $query = array('state' => $data['state']);
        if (!$approved) {
            $query['error'] = 'access_denied';
            $query['error_description'] = 'The resource owner denied the request.';
        } else {
            try {
                $code = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
            } catch (Exception $e) {
                return $this->json_error('Secure authorization code generation failed.', 503, 'server_error');
            }
            $record = array(
                'client_id' => $data['client_id'],
                'redirect_uri' => $redirect,
                'code_challenge' => $data['code_challenge'],
                'scope' => $data['scope'],
                'resource' => $data['resource'],
                'user_id' => get_current_user_id(),
                'created_at' => time(),
            );
            set_transient('sr_mcp_code_' . hash('sha256', $code), $record, 300);
            $query['code'] = $code;
        }
        $query['iss'] = $this->issuer();
        wp_redirect(add_query_arg($query, $redirect), 302);
        exit;
    }

    private function token_response($client_id, $user_id, $scope, $resource) {
        try {
            $access = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
            $refresh = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
        } catch (Exception $e) {
            return $this->json_error('Secure token generation failed.', 503, 'server_error');
        }
        $now = time();
        $token_record = array(
            'client_id' => $client_id,
            'user_id' => (int) $user_id,
            'scope' => array_values($scope),
            'resource' => $resource,
            'issued_at' => $now,
        );
        set_transient('sr_mcp_access_' . hash('sha256', $access), $token_record, self::ACCESS_TTL);
        set_transient('sr_mcp_refresh_' . hash('sha256', $refresh), $token_record, self::REFRESH_TTL);
        $index = get_option('sedrazavi_mcp_token_index', array());
        if (!is_array($index)) {
            $index = array();
        }
        if (!isset($index[$client_id]) || !is_array($index[$client_id])) {
            $index[$client_id] = array('access' => array(), 'refresh' => array());
        }
        $access_hashes = array_merge((array) ($index[$client_id]['access'] ?? array()), array(hash('sha256', $access)));
        $refresh_hashes = array_merge((array) ($index[$client_id]['refresh'] ?? array()), array(hash('sha256', $refresh)));
        while (count($access_hashes) > 200) {
            $expired_hash = array_shift($access_hashes);
            delete_transient('sr_mcp_access_' . $expired_hash);
        }
        while (count($refresh_hashes) > 200) {
            $expired_hash = array_shift($refresh_hashes);
            delete_transient('sr_mcp_refresh_' . $expired_hash);
        }
        $index[$client_id]['access'] = $access_hashes;
        $index[$client_id]['refresh'] = $refresh_hashes;
        $index[$client_id]['user_id'] = (int) $user_id;
        $index[$client_id]['updated_at'] = $now;
        update_option('sedrazavi_mcp_token_index', $index, false);
        $response = new WP_REST_Response(array(
            'access_token' => $access,
            'token_type' => 'Bearer',
            'expires_in' => self::ACCESS_TTL,
            'refresh_token' => $refresh,
            'scope' => implode(' ', $scope),
        ), 200);
        $response->header('Cache-Control', 'no-store');
        $response->header('Pragma', 'no-cache');
        return $response;
    }

    public function token(WP_REST_Request $request) {
        if (!$this->rate_limit('token', 60, MINUTE_IN_SECONDS)) {
            return $this->json_error('Token endpoint rate limit exceeded.', 429, 'rate_limited');
        }
        $params = $request->get_body_params();
        if (!$params) {
            $params = $request->get_params();
        }
        $grant = isset($params['grant_type']) ? (string) $params['grant_type'] : '';
        $client_id = isset($params['client_id']) ? (string) $params['client_id'] : '';
        $client = $this->client_metadata($client_id);
        if (is_wp_error($client)) {
            return $this->json_error('OAuth client is invalid.', 401, 'invalid_client');
        }

        if ('authorization_code' === $grant) {
            $code = isset($params['code']) ? (string) $params['code'] : '';
            $redirect = isset($params['redirect_uri']) ? (string) $params['redirect_uri'] : '';
            $verifier = isset($params['code_verifier']) ? (string) $params['code_verifier'] : '';
            if ('' === $code || !preg_match('/^[A-Za-z0-9\-._~]{43,128}$/', $verifier)) {
                return $this->json_error('Authorization code and valid PKCE code_verifier are required.', 400);
            }
            $key = 'sr_mcp_code_' . hash('sha256', $code);
            $record = get_transient($key);
            if (!is_array($record)) {
                return $this->json_error('Authorization code is invalid or expired.', 400, 'invalid_grant');
            }
            delete_transient($key);
            $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
            if (!hash_equals((string) $record['client_id'], $client_id)
                || !hash_equals((string) $record['redirect_uri'], $redirect)
                || !hash_equals((string) $record['code_challenge'], $challenge)
                || !hash_equals((string) $record['resource'], isset($params['resource']) ? (string) $params['resource'] : '')) {
                return $this->json_error('Authorization code, redirect URI, PKCE verifier, or resource did not match.', 400, 'invalid_grant');
            }
            return $this->token_response($client_id, (int) $record['user_id'], (array) $record['scope'], (string) $record['resource']);
        }

        if ('refresh_token' === $grant) {
            $refresh = isset($params['refresh_token']) ? (string) $params['refresh_token'] : '';
            $key = 'sr_mcp_refresh_' . hash('sha256', $refresh);
            $record = get_transient($key);
            if (!is_array($record) || !hash_equals((string) $record['client_id'], $client_id)) {
                return $this->json_error('Refresh token is invalid or expired.', 400, 'invalid_grant');
            }
            delete_transient($key);
            return $this->token_response($client_id, (int) $record['user_id'], (array) $record['scope'], (string) $record['resource']);
        }

        return $this->json_error('Unsupported grant_type.', 400, 'unsupported_grant_type');
    }

    public function revoke(WP_REST_Request $request) {
        $params = $request->get_body_params();
        $token = isset($params['token']) ? (string) $params['token'] : '';
        if ('' !== $token) {
            delete_transient('sr_mcp_access_' . hash('sha256', $token));
            delete_transient('sr_mcp_refresh_' . hash('sha256', $token));
        }
        return new WP_REST_Response(null, 200);
    }

    private function bearer_record(WP_REST_Request $request) {
        $header = $request->get_header('authorization');
        if (!is_string($header) || !preg_match('/^Bearer\s+([A-Za-z0-9_-]{40,})$/i', trim($header), $matches)) {
            return new WP_Error('unauthorized', 'A valid bearer access token is required.');
        }
        $record = get_transient('sr_mcp_access_' . hash('sha256', $matches[1]));
        if (!is_array($record) || empty($record['user_id']) || empty($record['resource']) || !hash_equals($this->resource_url(), (string) $record['resource'])) {
            return new WP_Error('unauthorized', 'Bearer access token is invalid or expired.');
        }
        return $record;
    }

    private function tools() {
        return array(
            array(
                'name' => 'get_site_info',
                'description' => 'Read the current WordPress site name, URL, versions, active theme, and active plugin count.',
                'inputSchema' => array('type' => 'object', 'properties' => (object) array(), 'additionalProperties' => false),
            ),
            array(
                'name' => 'list_elementor_widgets',
                'description' => 'List registered Elementor widgets and their public titles.',
                'inputSchema' => array('type' => 'object', 'properties' => array(), 'additionalProperties' => false),
            ),
            array(
                'name' => 'list_elementor_templates',
                'description' => 'List Elementor library templates with IDs, titles, template types, and statuses.',
                'inputSchema' => array('type' => 'object', 'properties' => array(
                    'limit' => array('type' => 'integer', 'minimum' => 1, 'maximum' => 100),
                ), 'additionalProperties' => false),
            ),
            array(
                'name' => 'list_gutenberg_blocks',
                'description' => 'List registered Gutenberg block names.',
                'inputSchema' => array('type' => 'object', 'properties' => array(), 'additionalProperties' => false),
            ),
            array(
                'name' => 'create_draft_page',
                'description' => 'Create a private draft WordPress page. Requires the mcp:write scope and the user capability to edit pages.',
                'inputSchema' => array('type' => 'object', 'properties' => array(
                    'title' => array('type' => 'string', 'minLength' => 1, 'maxLength' => 160),
                    'content' => array('type' => 'string', 'maxLength' => 50000),
                ), 'required' => array('title', 'content'), 'additionalProperties' => false),
            ),
        );
    }

    private function tool_result($data) {
        return array('content' => array(array('type' => 'text', 'text' => wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))));
    }

    private function call_tool($name, $args, $record) {
        if (!is_array($args)) {
            $args = array();
        }
        switch ($name) {
            case 'get_site_info':
                $theme = wp_get_theme();
                return $this->tool_result(array(
                    'name' => get_bloginfo('name'),
                    'url' => home_url('/'),
                    'wordpress_version' => get_bloginfo('version'),
                    'php_version' => PHP_VERSION,
                    'active_theme' => $theme ? $theme->get('Name') : '',
                    'elementor_version' => defined('ELEMENTOR_VERSION') ? ELEMENTOR_VERSION : null,
                    'active_plugins_count' => count((array) get_option('active_plugins', array())),
                ));

            case 'list_elementor_widgets':
                if (!class_exists('\Elementor\Plugin') || !isset(\Elementor\Plugin::$instance->widgets_manager)) {
                    return $this->tool_result(array('available' => false, 'reason' => 'Elementor is not active.'));
                }
                $items = array();
                foreach (\Elementor\Plugin::$instance->widgets_manager->get_widget_types() as $widget) {
                    if (is_object($widget) && method_exists($widget, 'get_name')) {
                        $items[] = array(
                            'name' => sanitize_key($widget->get_name()),
                            'title' => method_exists($widget, 'get_title') ? wp_strip_all_tags($widget->get_title()) : '',
                        );
                    }
                }
                return $this->tool_result($items);

            case 'list_elementor_templates':
                if (!post_type_exists('elementor_library')) {
                    return $this->tool_result(array('available' => false, 'reason' => 'Elementor library post type is unavailable.'));
                }
                $limit = isset($args['limit']) ? max(1, min(100, absint($args['limit']))) : 50;
                $query_args = array(
                    'post_type' => 'elementor_library',
                    'posts_per_page' => $limit,
                    'orderby' => 'title',
                    'order' => 'ASC',
                    'suppress_filters' => false,
                );
                if (current_user_can('edit_others_posts')) {
                    // Editors and administrators may inspect all readable library entries.
                    $query_args['post_status'] = array('publish', 'draft', 'private');
                    $posts = get_posts($query_args);
                } else {
                    // A connected author may see public templates and only their own non-public entries.
                    $query_args['post_status'] = 'publish';
                    $published = get_posts($query_args);
                    $query_args['post_status'] = array('draft', 'private');
                    $query_args['author'] = get_current_user_id();
                    $owned = get_posts($query_args);
                    $by_id = array();
                    foreach (array_merge($published, $owned) as $post) {
                        $by_id[(int) $post->ID] = $post;
                    }
                    $posts = array_slice(array_values($by_id), 0, $limit);
                }
                $items = array();
                foreach ($posts as $post) {
                    $items[] = array(
                        'id' => (int) $post->ID,
                        'title' => get_the_title($post),
                        'status' => $post->post_status,
                        'template_type' => (string) get_post_meta($post->ID, '_elementor_template_type', true),
                    );
                }
                return $this->tool_result($items);

            case 'list_gutenberg_blocks':
                if (!class_exists('WP_Block_Type_Registry')) {
                    return $this->tool_result(array());
                }
                return $this->tool_result(array_values(array_keys(WP_Block_Type_Registry::get_instance()->get_all_registered())));

            case 'create_draft_page':
                if (!in_array('mcp:write', (array) $record['scope'], true) || !current_user_can('manage_options') || !current_user_can('edit_pages')) {
                    return new WP_Error('forbidden', 'The token or WordPress user is not authorized to create draft pages.');
                }
                $title = isset($args['title']) ? sanitize_text_field($args['title']) : '';
                $content = isset($args['content']) ? wp_kses_post($args['content']) : '';
                if ('' === $title || strlen($title) > 160 || strlen($content) > 50000) {
                    return new WP_Error('invalid_params', 'A valid title and content are required.');
                }
                $post_id = wp_insert_post(array(
                    'post_type' => 'page',
                    'post_status' => 'draft',
                    'post_title' => $title,
                    'post_content' => $content,
                    'post_author' => get_current_user_id(),
                ), true);
                if (is_wp_error($post_id)) {
                    return $post_id;
                }
                return $this->tool_result(array('id' => (int) $post_id, 'status' => 'draft', 'edit_url' => get_edit_post_link($post_id, 'raw')));

            default:
                return new WP_Error('method_not_found', 'Unknown MCP tool.');
        }
    }

    private function rpc_response($id, $result = null, $error = null, $version = '2025-11-25') {
        $payload = array('jsonrpc' => '2.0', 'id' => $id);
        if (null !== $error) {
            $payload['error'] = $error;
        } else {
            $payload['result'] = $result;
        }
        $response = new WP_REST_Response($payload, 200);
        $response->header('MCP-Protocol-Version', $version);
        return $response;
    }

    public function handle_mcp(WP_REST_Request $request) {
        $record = $this->bearer_record($request);
        if (is_wp_error($record)) {
            $response = new WP_REST_Response(array('error' => 'unauthorized', 'message' => 'Authentication required.'), 401);
            $response->header('WWW-Authenticate', 'Bearer resource_metadata="' . home_url('/.well-known/oauth-protected-resource/wp-json/sedrazavi-mcp/v1/mcp') . '", scope="mcp:read"');
            return $response;
        }
        wp_set_current_user((int) $record['user_id']);
        if (!current_user_can('edit_posts')) {
            return new WP_REST_Response(array('error' => 'forbidden'), 403);
        }

        $body = $request->get_json_params();
        if (!is_array($body) || '2.0' !== (isset($body['jsonrpc']) ? $body['jsonrpc'] : '') || empty($body['method'])) {
            return $this->rpc_response(isset($body['id']) ? $body['id'] : null, null, array('code' => -32600, 'message' => 'Invalid JSON-RPC request.'));
        }
        $id = array_key_exists('id', $body) ? $body['id'] : null;
        $method = (string) $body['method'];
        $params = isset($body['params']) && is_array($body['params']) ? $body['params'] : array();
        $is_notification = 0 === strpos($method, 'notifications/');
        if ($is_notification && array_key_exists('id', $body)) {
            return new WP_REST_Response(array('jsonrpc' => '2.0', 'id' => null, 'error' => array('code' => -32600, 'message' => 'Notifications must not include an id.')), 400);
        }
        if (!$is_notification && (!is_string($id) && !is_int($id))) {
            return new WP_REST_Response(array('jsonrpc' => '2.0', 'id' => null, 'error' => array('code' => -32600, 'message' => 'Request id must be a string or integer.')), 400);
        }
        $meta = isset($params['_meta']) && is_array($params['_meta']) ? $params['_meta'] : array();
        $meta_version = isset($meta['io.modelcontextprotocol/protocolVersion']) ? (string) $meta['io.modelcontextprotocol/protocolVersion'] : '';
        $header_version = (string) $request->get_header('mcp-protocol-version');

        if ('server/discover' === $method) {
            if ('2026-07-28' !== $header_version || '2026-07-28' !== $meta_version) {
                return new WP_REST_Response(array(
                    'jsonrpc' => '2.0',
                    'id' => $id,
                    'error' => array('code' => -32022, 'message' => 'Unsupported or missing MCP protocol version.'),
                ), 400);
            }
            return $this->rpc_response($id, array(
                'resultType' => 'complete',
                'supportedVersions' => array('2026-07-28', '2025-11-25'),
                'capabilities' => array('tools' => (object) array()),
                '_meta' => array('io.modelcontextprotocol/serverInfo' => array('name' => 'SedRazavi WordPress MCP', 'version' => self::VERSION)),
                'instructions' => 'WordPress tools are scoped to the authenticated user. Page creation always creates drafts.',
            ), null, '2026-07-28');
        }

        if ('initialize' === $method) {
            $requested = isset($params['protocolVersion']) ? (string) $params['protocolVersion'] : '2025-11-25';
            $version = '2025-11-25' === $requested ? '2025-11-25' : '2025-11-25';
            return $this->rpc_response($id, array(
                'protocolVersion' => $version,
                'capabilities' => array('tools' => array('listChanged' => false)),
                'serverInfo' => array('name' => 'SedRazavi WordPress MCP', 'version' => self::VERSION),
                'instructions' => 'WordPress operations are scoped to the authenticated user. Page creation always creates drafts.',
            ), null, $version);
        }

        if (!in_array($header_version, array('2026-07-28', '2025-11-25'), true)) {
            return new WP_REST_Response(array(
                'jsonrpc' => '2.0',
                'id' => $id,
                'error' => array('code' => -32022, 'message' => 'Unsupported or missing MCP-Protocol-Version header.'),
            ), 400);
        }
        if (('2026-07-28' === $header_version && !hash_equals($header_version, $meta_version)) || ('' !== $meta_version && !hash_equals($header_version, $meta_version))) {
            return $this->rpc_response($id, null, array('code' => -32020, 'message' => 'MCP protocol version header does not match request metadata.'), $header_version);
        }
        if ('2026-07-28' === $header_version && (!array_key_exists('io.modelcontextprotocol/clientCapabilities', $meta) || !is_array($meta['io.modelcontextprotocol/clientCapabilities']))) {
            return $this->rpc_response($id, null, array('code' => -32602, 'message' => 'Modern MCP requests must include clientCapabilities metadata.'), $header_version);
        }

        if (0 === strpos($method, 'notifications/')) {
            $response = new WP_REST_Response(null, 202);
            $response->header('MCP-Protocol-Version', $header_version);
            return $response;
        }
        if ('ping' === $method) {
            return $this->rpc_response($id, new stdClass(), null, $header_version);
        }
        if ('tools/list' === $method) {
            return $this->rpc_response($id, array('tools' => $this->tools()), null, $header_version);
        }
        if ('tools/call' === $method) {
            $name = isset($params['name']) ? sanitize_key($params['name']) : '';
            $args = isset($params['arguments']) ? $params['arguments'] : array();
            $result = $this->call_tool($name, $args, $record);
            if (is_wp_error($result)) {
                return $this->rpc_response($id, array(
                    'content' => array(array('type' => 'text', 'text' => $result->get_error_message())),
                    'isError' => true,
                ), null, $header_version);
            }
            return $this->rpc_response($id, $result, null, $header_version);
        }
        return $this->rpc_response($id, null, array('code' => -32601, 'message' => 'Method not found.'), $header_version);
    }
}

SedRazavi_MCP_Bridge::instance();
register_activation_hook(__FILE__, array('SedRazavi_MCP_Bridge', 'activate'));
register_deactivation_hook(__FILE__, array('SedRazavi_MCP_Bridge', 'deactivate'));
