#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

# Codespaces exposes forwarded ports on a stable HTTPS hostname. Fall back to
# localhost only for local Docker-based development outside Codespaces.
if [ -n "${CODESPACE_NAME:-}" ] && [ -n "${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN:-}" ]; then
  WP_PUBLIC_URL="https://${CODESPACE_NAME}-8088.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN}"
else
  WP_PUBLIC_URL="${WP_STAGING_PUBLIC_URL:-http://localhost:8088}"
fi

echo "Starting isolated SedRazavi WordPress staging stack..."
docker compose -f docker-compose.test.yml up -d db wordpress

echo "Waiting for WordPress HTTP endpoint..."
for attempt in $(seq 1 60); do
  if curl -fsS http://localhost:8088/wp-login.php >/dev/null 2>&1; then
    break
  fi
  if [ "$attempt" -eq 60 ]; then
    docker compose -f docker-compose.test.yml logs --no-color wordpress db
    echo "WordPress did not become ready in time." >&2
    exit 1
  fi
  sleep 5
done

if ! docker compose -f docker-compose.test.yml run --rm wpcli wp core is-installed --allow-root >/dev/null 2>&1; then
  if [ -n "${WP_STAGING_ADMIN_PASSWORD:-}" ]; then
    ADMIN_PASSWORD="$WP_STAGING_ADMIN_PASSWORD"
  else
    ADMIN_PASSWORD="$(openssl rand -hex 24)"
    printf '%s' "$ADMIN_PASSWORD" > "$HOME/.sedrazavi-staging-password"
    chmod 600 "$HOME/.sedrazavi-staging-password"
  fi

  docker compose -f docker-compose.test.yml run --rm wpcli wp core install \
    --url="$WP_PUBLIC_URL" \
    --title="SedRazavi Codespaces Staging" \
    --admin_user="staging_admin" \
    --admin_password="$ADMIN_PASSWORD" \
    --admin_email="staging@example.invalid" \
    --skip-email \
    --allow-root

  unset ADMIN_PASSWORD
fi

# Keep WordPress canonical URLs aligned with the externally forwarded HTTPS URL.
docker compose -f docker-compose.test.yml run --rm wpcli wp option update home "$WP_PUBLIC_URL" --allow-root
docker compose -f docker-compose.test.yml run --rm wpcli wp option update siteurl "$WP_PUBLIC_URL" --allow-root
docker compose -f docker-compose.test.yml run --rm wpcli wp option update blogdescription "Disposable development and QA environment" --allow-root

echo
echo "WordPress staging is ready: $WP_PUBLIC_URL"
echo "Login user: staging_admin"
if [ -f "$HOME/.sedrazavi-staging-password" ]; then
  echo "Generated password saved in $HOME/.sedrazavi-staging-password (mode 600); it is not printed to logs."
fi
echo "Do not reuse staging credentials on production."
