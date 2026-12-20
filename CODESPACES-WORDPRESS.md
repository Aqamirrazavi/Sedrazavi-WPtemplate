# SedRazavi WordPress on GitHub Codespaces

This creates a disposable WordPress + MariaDB environment from the repository itself.
It does not deploy production and does not change the live InfinityFree site.

## Start

1. Open the repository on GitHub.
2. Select **Code → Codespaces → Create codespace on main** (or choose the feature branch).
3. Wait for the post-create setup to finish.
4. Open forwarded port **8088**. The devcontainer marks it private.
5. Sign in with `staging_admin` and the staging password configured by the setup script.

For a shared Codespace, add a repository/user Codespaces secret named
`WP_STAGING_ADMIN_PASSWORD` before creating the Codespace. The fallback password
is for disposable local staging only and must never be reused on production.

## Stack

- WordPress 6.8 / PHP 8.2 Apache
- MariaDB 10.11
- WP-CLI 2.11
- Elementor Free installed by the E2E verifier
- Repository source mounted for the SedRazavi theme and three primary plugins

## Run the existing live E2E verifier

From the Codespaces terminal:

```bash
docker compose -f docker-compose.test.yml run --rm wpcli bash /scripts/wp-e2e-verify.sh
```

The script is an integration test, not a complete customer acceptance test. It currently
contains assumptions about the package manager API, template identifiers, REST route
responses, and the standalone theme directory. Fix any failing assertion against actual
runtime evidence; do not mark a component VERIFIED merely because the container boots.

## Stop / reset

```bash
docker compose -f docker-compose.test.yml down
# Destructive: removes the disposable WordPress and database volumes.
docker compose -f docker-compose.test.yml down -v
```

## Security notes

- The forwarded port is configured as **private**. Do not change it to public unless a
  temporary external OAuth/MCP test specifically requires it.
- This staging site contains test data only. Never import real legal/client records.
- Use a unique staging password and rotate/delete the Codespace after testing.
- Do not store production credentials, API keys, or OAuth client secrets in the repository.
- Codespaces is a development environment; it is not a durable production host.
