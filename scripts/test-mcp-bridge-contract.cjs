const fs = require('fs');
const path = require('path');
const assert = require('assert');

const root = path.resolve(__dirname, '..');
const pluginPath = path.join(root, 'sedrazavi-mcp-bridge', 'sedrazavi-mcp-bridge.php');
assert.ok(fs.existsSync(pluginPath), 'MCP bridge plugin entrypoint must exist');
const source = fs.readFileSync(pluginPath, 'utf8');

const required = [
  'Plugin Name: SedRazavi MCP Bridge',
  'register_well_known_rewrites',
  'oauth-protected-resource',
  "add_rewrite_rule('^\\.well-known/oauth-protected-resource/.+/?$'",
  'oauth-authorization-server',
  'client_id_metadata_document_supported',
  'code_challenge_methods_supported',
  "'S256'",
  'random_bytes(32)',
  "hash('sha256', $code)",
  'hash_equals((string) $record[\'code_challenge\'], $challenge)',
  'wp_safe_remote_get($client_id',
  'valid_redirect_uri',
  'wp_verify_nonce',
  'Cache-Control',
  'WWW-Authenticate',
  "'server/discover' === $method",
  'MCP-Protocol-Version',
  "'initialize' === $method",
  "'tools/list' === $method",
  "'tools/call' === $method",
  "'create_draft_page'",
  "current_user_can('edit_others_posts')",
  "'post_status' => 'publish'",
  "'author' => get_current_user_id()",
  "wp_insert_post(array(",
  "'post_status' => 'draft'",
  'wp_kses_post($args[\'content\'])',
  "current_user_can('manage_options')",
  'REFRESH_TTL',
  'register_admin_page',
  'handle_revoke_client',
  'revoke_client',
  'sedrazavi_mcp_token_index',
  'delete_transient(\'sr_mcp_\' . $kind . \'_\' . $hash)',
];
for (const fragment of required) {
  assert.ok(source.includes(fragment), `MCP bridge security/protocol contract missing: ${fragment}`);
}

assert.ok(!/code_challenge_method.{0,30}plain/i.test(source), 'Plain PKCE must not be accepted');
assert.ok(!/error_log\([^\n]*(?:access_token|refresh_token|authorization code)/i.test(source), 'Tokens and authorization codes must never be logged');

const packer = fs.readFileSync(path.join(root, 'scripts', 'pack-theme-zips.cjs'), 'utf8');
assert.ok(packer.includes("../sedrazavi-mcp-bridge"), 'MCP bridge must be included in canonical ZIP packaging');
assert.ok(packer.includes("'sedrazavi-mcp-bridge.zip'"), 'MCP bridge ZIP must have a stable installable name');

console.log('PASS: MCP bridge OAuth 2.1/PKCE, metadata discovery, scoped tools, safe draft creation and ZIP packaging contracts.');
",
  'oauth-authorization-server',
  'client_id_metadata_document_supported',
  'code_challenge_methods_supported',
  "'S256'",
  'random_bytes(32)',
  "hash('sha256', $code)",
  'hash_equals((string) $record[\'code_challenge\'], $challenge)',
  'wp_safe_remote_get($client_id',
  'valid_redirect_uri',
  'wp_verify_nonce',
  'Cache-Control',
  'WWW-Authenticate',
  "'server/discover' === $method",
  'MCP-Protocol-Version',
  "'initialize' === $method",
  "'tools/list' === $method",
  "'tools/call' === $method",
  "'create_draft_page'",
  "current_user_can('edit_others_posts')",
  "'post_status' => 'publish'",
  "'author' => get_current_user_id()",
  "wp_insert_post(array(",
  "'post_status' => 'draft'",
  'wp_kses_post($args[\'content\'])',
  "current_user_can('manage_options')",
  'REFRESH_TTL',
  'register_admin_page',
  'handle_revoke_client',
  'revoke_client',
  'sedrazavi_mcp_token_index',
  'delete_transient(\'sr_mcp_\' . $kind . \'_\' . $hash)',
];
for (const fragment of required) {
  assert.ok(source.includes(fragment), `MCP bridge security/protocol contract missing: ${fragment}`);
}

assert.ok(!/code_challenge_method.{0,30}plain/i.test(source), 'Plain PKCE must not be accepted');
assert.ok(!/error_log\([^\n]*(?:access_token|refresh_token|authorization code)/i.test(source), 'Tokens and authorization codes must never be logged');

const packer = fs.readFileSync(path.join(root, 'scripts', 'pack-theme-zips.cjs'), 'utf8');
assert.ok(packer.includes("../sedrazavi-mcp-bridge"), 'MCP bridge must be included in canonical ZIP packaging');
assert.ok(packer.includes("'sedrazavi-mcp-bridge.zip'"), 'MCP bridge ZIP must have a stable installable name');

console.log('PASS: MCP bridge OAuth 2.1/PKCE, metadata discovery, scoped tools, safe draft creation and ZIP packaging contracts.');
