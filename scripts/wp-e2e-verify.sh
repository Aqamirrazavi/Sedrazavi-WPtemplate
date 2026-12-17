#!/usr/bin/env bash
# ==============================================================================
# SedRazavi WordPress Ecosystem — Live WordPress + WP-CLI End-to-End Verifier
#
# Executes real runtime verification inside a Docker / WordPress + WP-CLI stack:
#   1. Full PHP syntax sweep (php -l) across all themes, plugins, and scripts
#   2. Offline PHP mock harnesses (Phase 1, Phase 6, Phase 2)
#   3. Site A WordPress core bootstrap + Elementor + SedRazavi Ecosystem install
#   4. Custom Project Kit ZIP export (widgets + templates + Gutenberg blocks + CPTs)
#   5. SHA-256 per-file & archive verification + simulated clean-target install/hydration
#      (same disposable WordPress instance/database; not an independent Site B server)
#   6. Confidential CPT & REST API HTTP status checks (401/403/404)
#   7. Clean atomic rollback verification
# ==============================================================================
set -euo pipefail

WP_PATH="${WP_PATH:-/var/www/html}"
WP_URL="${WP_SITE_URL:-http://wordpress}"
PLUGIN_ROOT="/var/www/html/wp-content/plugins"
THEME_ROOT="/var/www/html/wp-content/themes"
STANDALONE_POOL="${THEME_ROOT}/sedrazavi-standalone-pool"
# The WP-CLI service runs as www-data (UID 33), while the host bind-mounted
# artifacts directory may be owned by the CI runner. Keep ephemeral E2E
# evidence in the container's writable /tmp instead of requiring broad
# permissions on a host-mounted directory.
REPORT_DIR="${REPORT_DIR:-/tmp/sedrazavi-live-e2e}"
mkdir -p "${REPORT_DIR}"

echo "========================================================================"
echo "  SEDRAZAVI ECOSYSTEM — LIVE WP + WP-CLI E2E VERIFICATION SUITE"
echo "========================================================================"

echo "[STEP 1/7] Running php -l syntax check across all PHP files..."
PHP_COUNT=0
while IFS= read -r -d '' phpfile; do
  php -l "${phpfile}" >/dev/null
  PHP_COUNT=$((PHP_COUNT + 1))
done < <(find \
  "${PLUGIN_ROOT}/elementor-addon-suite" \
  "${PLUGIN_ROOT}/sedrazavi-companion" \
  "${PLUGIN_ROOT}/sedrazavi-addons" \
  "${THEME_ROOT}/sedrazavi-theme" \
  /scripts \
  -type f -name '*.php' -print0)
echo "  PASS: php -l passed on ${PHP_COUNT} PHP files with zero syntax errors."

echo "[STEP 2/7] Executing PHP offline integration harnesses..."
php /scripts/test-phase1-elementor-harness.php
php /scripts/test-phase6-independence-harness.php
php /scripts/test-phase2-ecosystem-harness.php

echo "[STEP 3/7] Bootstrapping WordPress Site A & installing Elementor..."
cd "${WP_PATH}"
if ! wp core is-installed --allow-root; then
  wp core install \
    --url="${WP_URL}" \
    --title="SedRazavi Site A E2E" \
    --admin_user="e2eadmin" \
    --admin_password="E2eStrongPassword!2026" \
    --admin_email="e2e@sedrazavi.local" \
    --skip-email \
    --allow-root
fi

# Install Elementor (free) cleanly if not yet present
if ! wp plugin is-installed elementor --allow-root; then
  wp plugin install elementor --activate --allow-root
else
  wp plugin activate elementor --allow-root
fi

# Activate SedRazavi theme & core plugins on Site A
wp theme activate sedrazavi-theme --allow-root
wp plugin activate elementor-addon-suite sedrazavi-companion sedrazavi-addons --allow-root

echo "  Running live email and phone OTP authentication checks..."
wp eval-file /scripts/test-email-otp-live.php --allow-root
wp eval-file /scripts/test-phone-otp-live.php --allow-root

echo "[STEP 4/7] Compiling Custom Project Kit ZIP on Site A (Widgets + Templates + Gutenberg + CPTs)..."
KIT_ZIP_PATH=$(wp eval-file /scripts/build-e2e-custom-kit.php --allow-root)

echo "  Site A Kit Built: ${KIT_ZIP_PATH}"
sha256sum "${KIT_ZIP_PATH}" > "${REPORT_DIR}/e2e-kit.sha256"

echo "[STEP 5/7] Simulating a clean-target switch in the disposable WP instance (not a separate Site B database)..."
wp plugin deactivate elementor-addon-suite sedrazavi-companion sedrazavi-addons --allow-root

# Copy & activate the actual standalone lawyer theme to prove its independent
# install path (the old sedrazavi-legal-theme directory name no longer exists).
if [ -d "${STANDALONE_POOL}/sedrazavi-lawyer-theme" ]; then
  rm -rf "${THEME_ROOT}/sedrazavi-lawyer-theme"
  cp -r "${STANDALONE_POOL}/sedrazavi-lawyer-theme" "${THEME_ROOT}/sedrazavi-lawyer-theme"
  wp theme activate sedrazavi-lawyer-theme --allow-root
  ACTIVE_THEME=$(wp option get stylesheet --allow-root)
  if [ "${ACTIVE_THEME}" != "sedrazavi-lawyer-theme" ]; then
    echo "FAIL: Standalone lawyer theme did not become active (active: ${ACTIVE_THEME})"
    exit 1
  fi
  FRONT_STATUS=$(curl -s -o /dev/null -w "%{http_code}" "${WP_URL}/")
  if [ "${FRONT_STATUS}" != "200" ]; then
    echo "FAIL: Standalone lawyer theme front page returned HTTP ${FRONT_STATUS}"
    exit 1
  fi
  echo "  PASS: Standalone lawyer theme activated and front page returned HTTP 200."
else
  echo "FAIL: Standalone lawyer theme package is missing from standalone-themes pool."
  exit 1
fi

# Install custom kit ZIP onto clean Site B plugins folder and activate
unzip -oq "${KIT_ZIP_PATH}" -d "${PLUGIN_ROOT}/"
wp plugin activate e2e-legal-sovereign-kit --allow-root

# Verify self-checksum verification option + hydrated Elementor template + public CPT registration on Site B
wp eval '
  $integrity = get_option("uas_bundle_integrity_e2e-legal-sovereign-kit");
  if (empty($integrity) || empty($integrity["verified"])) {
    fwrite(STDERR, "Site B runtime bundle self-checksum verification failed: " . json_encode($integrity) . "\\n");
    exit(1);
  }
  $tpls = get_posts(["post_type" => "elementor_library", "post_status" => "any", "meta_key" => "_uas_package_id", "meta_value" => "e2e-legal-sovereign-kit"]);
  if (empty($tpls)) {
    fwrite(STDERR, "Site B failed to hydrate elementor_library template from custom kit!\\n");
    exit(1);
  }
  if (!post_type_exists("portfolio") || !post_type_exists("services")) {
    fwrite(STDERR, "Site B failed to register portable CPT schemas!\\n");
    exit(1);
  }
  echo "  PASS: Site B verified " . $integrity["checked_files"] . " checksums, hydrated " . count($tpls) . " Elementor template(s), and registered portfolio/services CPTs.\\n";
' --allow-root

# The standalone kit owns UAS_PATH while active; deactivate it before reloading
# the parent suite so its bootstrap can define its own canonical plugin path.
wp plugin deactivate e2e-legal-sovereign-kit --allow-root

echo "[STEP 6/7] Running Live HTTP Security & Confidentiality Assertions..."
# Unauthenticated confidential CPT endpoints must return 404 (show_in_rest => false)
for cpt in sedrazavi_case sedrazavi_appointment sedrazavi_booking arbitration_case; do
  STATUS=$(curl -s -o /dev/null -w "%{http_code}" "${WP_URL}/wp-json/wp/v2/${cpt}")
  if [ "${STATUS}" != "404" ]; then
    echo "FAIL: Confidential CPT /wp-json/wp/v2/${cpt} returned HTTP ${STATUS}, expected 404"
    exit 1
  fi
done
echo "  PASS: Confidential CPTs return HTTP 404 on REST API."

# Unauthenticated protected staff/admin routes must return 401/403
wp plugin activate elementor-addon-suite sedrazavi-companion sedrazavi-addons --allow-root

# Confirm Companion's legal presentation adapters are available in Elementor.
wp eval '
  if (!class_exists("Elementor\\Plugin")) {
    fwrite(STDERR, "FAIL: Elementor runtime is not available.\n");
    exit(1);
  }
  $manager = \Elementor\Plugin::$instance->widgets_manager;
  $registered = $manager->get_widget_types();
  foreach (["sedrazavi_legal_services", "sedrazavi_case_portal"] as $slug) {
    if (!isset($registered[$slug])) {
      fwrite(STDERR, "FAIL: Missing native legal Elementor widget: " . $slug . "\n");
      exit(1);
    }
  }
  echo "  PASS: Native legal services and case portal widgets are registered in Elementor.\n";
' --allow-root

for route in \
  "/wp-json/sedrazavi/v1/portal/summary" \
  "/wp-json/sedrazavi/v1/github/status" \
  "/wp-json/sedrazavi-companion/v1/license/status" \
  "/wp-json/sedrazavi-companion/v1/demo/list"; do
  RESPONSE_FILE=$(mktemp)
  STATUS=$(curl -sS -o "${RESPONSE_FILE}" -w "%{http_code}" "${WP_URL}${route}")
  if [ "${STATUS}" != "401" ] && [ "${STATUS}" != "403" ]; then
    echo "FAIL: Protected route ${route} returned HTTP ${STATUS}, expected 401 or 403"
    echo "Response body (first 1200 bytes):"
    head -c 1200 "${RESPONSE_FILE}" || true
    echo
    echo "Response body (last 5000 bytes):"
    tail -c 5000 "${RESPONSE_FILE}" || true
    echo
    echo "PHP/Apache error logs:"
    for logfile in /var/log/apache2/error.log /var/log/php_errors.log /tmp/php-error.log; do
      if [ -f "${logfile}" ]; then echo "--- ${logfile}"; tail -n 100 "${logfile}" || true; fi
    done
    echo
    echo "WordPress debug log tail (last 120 lines):"
    if [ -f "${WP_PATH}/wp-content/debug.log" ]; then
      tail -n 120 "${WP_PATH}/wp-content/debug.log" || true
    else
      echo "No wp-content/debug.log found."
    fi
    rm -f "${RESPONSE_FILE}"
    exit 1
  fi
  rm -f "${RESPONSE_FILE}"
done
echo "  PASS: Protected REST routes reject anonymous access with 401/403."

echo "[STEP 7/7] Verifying Clean Kit Deactivation & Rollback..."
if wp plugin is-active e2e-legal-sovereign-kit --allow-root >/dev/null 2>&1; then
  echo "FAIL: Custom kit remained active after rollback verification."
  exit 1
fi
rm -rf "${PLUGIN_ROOT}/e2e-legal-sovereign-kit"

echo "========================================================================"
echo "  >>> ALL CONFIGURED WP + WP-CLI E2E ASSERTIONS PASSED <<<"
echo "========================================================================"
