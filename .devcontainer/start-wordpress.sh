#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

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
  docker compose -f docker-compose.test.yml run --rm wpcli wp core install \
    --url="http://localhost:8088" \
    --title="SedRazavi Codespaces Staging" \
    --admin_user="staging_admin" \
    --admin_password="${WP_STAGING_ADMIN_PASSWORD:-ChangeThis-OnlyFor-Local-Staging-2026!}" \
    --admin_email="staging@example.invalid" \
    --skip-email \
    --allow-root
fi

docker compose -f docker-compose.test.yml run --rm wpcli wp option update blogdescription "Disposable development and QA environment" --allow-root

echo
echo "WordPress staging is ready: forwarded port 8088"
echo "Login user: staging_admin"
echo "For any shared/public Codespace, set WP_STAGING_ADMIN_PASSWORD as a Codespaces secret before starting."
echo "Do not reuse this staging password on production."
