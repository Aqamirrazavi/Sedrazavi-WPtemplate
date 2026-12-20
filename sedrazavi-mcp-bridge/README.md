# SedRazavi MCP Bridge

A standalone WordPress plugin that exposes a small, permission-aware MCP tool server over Streamable HTTP.

## Current capability surface

- MCP endpoint: `/wp-json/sedrazavi-mcp/v1/mcp`
- Health endpoint: `/wp-json/sedrazavi-mcp/v1/health`
- OAuth protected-resource metadata: `/.well-known/oauth-protected-resource`
- OAuth authorization-server metadata: `/.well-known/oauth-authorization-server`
- OAuth 2.1 authorization-code flow with PKCE S256, short-lived access tokens, rotating refresh tokens, exact redirect URI matching, and token revocation.
- Client ID Metadata Documents (CIMD) and a rate-limited Dynamic Client Registration compatibility endpoint.
- WordPress Settings → MCP Bridge screen to inspect connected client IDs and revoke a client plus its indexed access/refresh tokens.
- Tools: `get_site_info`, `list_elementor_widgets`, `list_elementor_templates`, `list_gutenberg_blocks`, and `create_draft_page`.
- Page creation is draft-only and requires the `mcp:write` scope plus WordPress administrator and page-edit capabilities.

## Install

1. Upload and activate `sedrazavi-mcp-bridge.zip` from WordPress Plugins → Add New → Upload Plugin.
2. Ensure the site has a valid public HTTPS certificate.
3. Ensure WordPress pretty permalinks and the normal WordPress rewrite rules are active.
4. Confirm the two discovery URLs below return JSON.

## Configure a remote MCP client

Use this server URL:

```
https://YOUR-DOMAIN.example/wp-json/sedrazavi-mcp/v1/mcp
```

The client should discover OAuth automatically from the protected-resource and authorization-server metadata. Do not paste WordPress passwords, application passwords, bearer tokens, or OAuth secrets into the server URL.

## Discovery smoke checks

- `https://YOUR-DOMAIN.example/.well-known/oauth-protected-resource`
- `https://YOUR-DOMAIN.example/.well-known/oauth-protected-resource/wp-json/sedrazavi-mcp/v1/mcp`
- `https://YOUR-DOMAIN.example/.well-known/oauth-authorization-server`
- `https://YOUR-DOMAIN.example/wp-json/sedrazavi-mcp/v1/health`

A POST to the MCP endpoint without a bearer token should return HTTP 401 with a `WWW-Authenticate: Bearer` challenge that points to the protected-resource metadata.

## Security notes and current limitations

- The authorization UI requires an authenticated WordPress user with `edit_posts`; requesting `mcp:write` additionally requires `manage_options`.
- Tokens are stored as hashed transient keys; plaintext tokens are returned only to the OAuth client and are not written to logs.
- The initial tool set is intentionally small. It does not expose arbitrary SQL, filesystem access, plugin/theme installation, publishing, deletion, user administration, or arbitrary PHP execution.
- The runtime test exercises DCR, PKCE token exchange, refresh rotation, MCP discovery, scoped tool calls, draft-only page creation, and revocation. A live connection handshake with the target ChatGPT connector still needs to be performed against the deployed HTTPS site before advertising the integration as production-accepted.
- Dynamic Client Registration is retained for client compatibility; Client ID Metadata Documents are advertised and supported for modern MCP clients.
