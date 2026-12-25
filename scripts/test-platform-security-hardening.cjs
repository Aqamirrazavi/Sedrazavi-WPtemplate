#!/usr/bin/env node
/**
 * Static regression checks for the SedRazavi platform security remediation.
 * These checks validate source invariants only; they do not replace live WP/E2E tests.
 */
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = process.cwd();
const read = (p) => fs.readFileSync(path.join(root, p), 'utf8');
const checks = [];
const check = (label, fn) => {
  try { fn(); checks.push({ label, ok: true }); }
  catch (error) { checks.push({ label, ok: false, error: error.message }); }
};

const liveWorkflow = read('.github/workflows/build-and-release.yml');
const liveVerifier = read('scripts/wp-e2e-verify.sh');
const otp = read('wordpress-theme/inc/rest-api.php');
const comments = read('sedrazavi-companion/includes/class-modern-comments.php');
const notifications = read('sedrazavi-companion/includes/class-notification-router.php');
const audit = read('sedrazavi-companion/includes/class-audit-logger.php');
const profileApi = read('wordpress-theme/inc/api-handlers.php');
const roleManager = read('sedrazavi-companion/includes/class-role-manager.php');
const clientPortal = read('wordpress-theme/inc/class-sedrazavi-client-portal.php');
const libraryEngine = read('sedrazavi-companion/includes/class-sedrazavi-library-engine.php');
const libraryUi = read('src/components/library/SedRazaviLibraryModal.tsx');
const emailOtpWidget = read('elementor-addon-suite/includes/widgets/class-widget-email-otp.php');
const spotPlayerWidget = read('elementor-addon-suite/includes/widgets/class-widget-spotplayer-course.php');
const clientPortalWidget = read('elementor-addon-suite/includes/widgets/class-widget-client-portal.php');
const dynamicClientDashboard = read('sedrazavi-companion/includes/class-dynamic-client-dashboard.php');
const packageExporter = read('elementor-addon-suite/includes/packaging/class-package-exporter.php');
const templateImporter = read('elementor-addon-suite/includes/class-template-importer.php');
const widgetBase = read('elementor-addon-suite/includes/class-widget-base.php');
const phase2Harness = read('scripts/test-phase2-ecosystem-harness.php');

check('Custom project kit defers shared UAS constants until all active plugins have loaded', () => {
  const bundle = packageExporter.slice(packageExporter.indexOf('public function generate_custom_bundle_plugin_file'));
  assert.ok(bundle.includes("add_action('plugins_loaded', function() {"));
  assert.ok(bundle.includes("}, 1);"));
  assert.ok(bundle.includes("define('UAS_PATH', plugin_dir_path(__FILE__))"));
  assert.ok(bundle.includes("define('UAS_URL', plugin_dir_url(__FILE__))"));
  assert.ok(bundle.includes("define('UAS_FILE', __FILE__)"));
  assert.doesNotMatch(bundle.slice(0, bundle.indexOf('add_action(\'plugins_loaded\'')), /define\('UAS_PATH'/);
});

check('Standalone and custom kits do not alias or redeclare the canonical UAS Plugin class', () => {
  assert.ok(widgetBase.includes("class_exists(__NAMESPACE__ . '\\\\Plugin')"));
  assert.ok(widgetBase.includes("'universal-addon-suite'"));
  assert.doesNotMatch(packageExporter, /class_alias\('UniversalElementorSuite_Plugin_Fallback'/);
  assert.match(packageExporter, /if \(class_exists\(.+UniversalElementorSuite.+Plugin/);
  assert.ok(packageExporter.includes('return;'));
});

check('Custom kit defers optional shared modules and loads them only when the core has not', () => {
  assert.ok(packageExporter.includes("add_action('plugins_loaded', function() {\n    // 2. Optional Theme Builder Bridge"));
  assert.ok(packageExporter.includes('}, 30);'));
  assert.match(packageExporter, /!class_exists\(.+Gutenberg_Blocks/);
  assert.match(packageExporter, /!class_exists\(.+Dynamic_Query_Engine/);
  assert.match(packageExporter, /!class_exists\(.+Theme_Builder_Bridge/);
});

check('Standalone addon provides shared UAS path constants only after plugin loading', () => {
  const standalone = packageExporter.slice(
    packageExporter.indexOf('public function generate_standalone_plugin_header'),
    packageExporter.indexOf('public function generate_custom_bundle_plugin_file')
  );
  assert.ok(standalone.includes("add_action('plugins_loaded', function() {"));
  assert.ok(standalone.includes("define('UAS_PATH', plugin_dir_path(__FILE__))"));
  assert.ok(standalone.includes("define('UAS_URL', plugin_dir_url(__FILE__))"));
  assert.match(standalone, /if \(class_exists\(.+UniversalElementorSuite.+Plugin/);
});

check('Client portal REST summary explicitly rejects anonymous requests with a structured 401', () => {
  assert.ok(dynamicClientDashboard.includes("'permission_callback' => static function ($request)"));
  assert.ok(dynamicClientDashboard.includes("new WP_Error("));
  assert.ok(dynamicClientDashboard.includes("['status' => 401]"));
});

check('Custom kit hydration strips the UAS widget prefix before converting underscores to filename dashes', () => {
  assert.ok(packageExporter.includes("$widget_filename = 'class-widget-' . str_replace('_', '-', substr($widget_name, 4)) . '.php';"));
  assert.ok(packageExporter.includes("strpos(\\$w_type, 'uas_') === 0 ? substr(\\$w_type, 4) : \\$w_type"));
  assert.ok(packageExporter.includes("str_replace('_', '-', \\$widget_suffix)"));
  assert.ok(!packageExporter.includes("str_replace('uas_', '', str_replace('_', '-', \\$w_type))"));
  assert.ok(packageExporter.includes("$base_name = str_replace('_', '-', str_replace('uas_', '', $w_raw));"));
  assert.ok(!packageExporter.includes("$base_name = str_replace('uas_', '', str_replace('_', '-', $w_raw));"));
  assert.ok(templateImporter.includes("str_replace('_', '-', substr($w_type, 4))"));
  assert.ok(!templateImporter.includes("str_replace('uas_', '', str_replace('_', '-', $w_type))"));
});

check('Release ZIP filenames classify the legal theme alias and complete-suite bundle correctly', () => {
  assert.ok(liveWorkflow.includes('sedrazavi-law-firm-wordpress-theme) kind="THEME"'));
  assert.ok(liveWorkflow.includes('sedrazavi-complete-suite) kind="PACKAGE"'));
});

check('Phase 2 smoke harness stubs escaped attribute translation used by the Before/After widget', () => {
  assert.ok(phase2Harness.includes("function_exists('esc_attr__')"));
  assert.ok(phase2Harness.includes("function esc_attr__($s, $d = '')"));
  assert.ok(phase2Harness.includes('return esc_attr(__($s, $d));'));
});

check('Client Portal widget safely renders logged-out when WordPress user APIs are unavailable', () => {
  assert.ok(clientPortalWidget.includes("function_exists('is_user_logged_in') && is_user_logged_in()"));
  assert.ok(clientPortalWidget.includes('is_user_logged_in()'));
  assert.ok(clientPortalWidget.includes("? wp_get_current_user()"));
  assert.ok(clientPortalWidget.includes('wp_get_current_user()'));
  assert.ok(clientPortalWidget.includes("function_exists('shortcode_exists')"));
});

check('Elementor client portal invokes registered live shortcodes and never shows fabricated KPI values', () => {
  assert.ok(clientPortalWidget.includes("shortcode_exists('sedrazavi_dynamic_portal')"));
  assert.ok(clientPortalWidget.includes("do_shortcode('[sedrazavi_dynamic_portal]')"));
  assert.ok(clientPortalWidget.includes("shortcode_exists('sedrazavi_client_portal')"));
  assert.ok(!clientPortalWidget.includes("shortcode_exists('sedrazavi_client_dashboard')"));
  assert.ok(!clientPortalWidget.includes('SR-9820'));
  assert.ok(!clientPortalWidget.includes('۱۰۰٪'));
  assert.ok(clientPortalWidget.includes('aria-labelledby='));
});

check('Customer dashboard uses real WooCommerce downloads and an honest empty state', () => {
  assert.ok(dynamicClientDashboard.includes('wc_get_customer_available_downloads'));
  assert.ok(dynamicClientDashboard.includes('download_url'));
  assert.ok(dynamicClientDashboard.includes('download_name'));
  assert.ok(dynamicClientDashboard.includes('role="status"'));
  assert.ok(!dynamicClientDashboard.includes('پکیج تمپلت‌های المنتور Pro (نسخه ۵.۰)'));
  assert.ok(!dynamicClientDashboard.includes('کتابچه راهنمای جامع معماری وردپرس مدرن'));
});

check('Custom project kit generator emits syntactically valid single-leading-slash namespace calls', () => {
  assert.ok(packageExporter.includes('\\\\UniversalElementorSuite\\\\Theme_Builder_Bridge::instance();'));
  assert.ok(packageExporter.includes('\\\\UniversalElementorSuite\\\\Dynamic_Query_Engine::instance();'));
  assert.ok(packageExporter.includes('\\\\UniversalElementorSuite\\\\Gutenberg_Blocks::instance();'));
  assert.ok(packageExporter.includes('isset(\\\\Elementor\\\\Plugin::\\$instance->files_manager)'));
  assert.ok(packageExporter.includes('\\\\Elementor\\\\Plugin::\\$instance->files_manager->clear_cache();'));
  assert.ok(!packageExporter.includes('\\\\\\\\Elementor\\\\\\\\Plugin::\\$instance->files_manager->clear_cache();'));
  assert.ok(!packageExporter.includes('\\\\\\\\UniversalElementorSuite\\\\\\\\Theme_Builder_Bridge::instance();'));
  assert.ok(!packageExporter.includes('isset(\\\\\\\\Elementor\\\\\\\\Plugin::\\$instance->files_manager)'));
});

check('Offline phase-two harness supplies WordPress taxonomy APIs used by the package installer', () => {
  assert.ok(phase2Harness.includes("function taxonomy_exists($taxonomy)"));
  assert.ok(phase2Harness.includes("function register_taxonomy($taxonomy"));
  assert.ok(phase2Harness.includes("function wp_set_object_terms($object_id"));
});

check('Generated kit defers Elementor template hydration until the library post type is registered', () => {
  assert.ok(packageExporter.includes("uas_bundle_templates_pending_{$slug}"));
  assert.ok(packageExporter.includes("add_action('wp_loaded', function()"));
  assert.ok(packageExporter.includes("post_type_exists('elementor_library')"));
  assert.ok(packageExporter.includes("}, 99);"));
});

check('Custom kit packaging rejects missing or invalid templates and E2E selects a real template', () => {
  assert.ok(packageExporter.includes("if (!file_exists($t_file))"));
  assert.ok(packageExporter.includes("$template_data = json_decode"));
  assert.ok(packageExporter.includes("empty($template_data['title'])"));
  assert.ok(packageExporter.includes("empty($template_data['content'])"));
  assert.ok(liveVerifier.includes('"template-hero-section"'));
  assert.ok(phase2Harness.includes("'selected_templates' => ['template-hero-section']"));
  assert.ok(!phase2Harness.includes('hero-legal-luxury'));
  assert.ok(fs.existsSync(path.join(root, 'elementor-addon-suite/templates/template-hero-section.json')));
});

check('SpotPlayer widget safely defaults to protected identity when WordPress user context is unavailable', () => {
  assert.ok(spotPlayerWidget.includes("function_exists('is_user_logged_in')"));
  assert.ok(spotPlayerWidget.includes("\\is_user_logged_in()"));
  assert.ok(spotPlayerWidget.includes("function_exists('wp_get_current_user')"));
  assert.ok(spotPlayerWidget.includes("'Protected-Stream'"));
});

check('Email OTP widget uses REST URL when available and a safe relative fallback in isolated render contexts', () => {
  assert.ok(emailOtpWidget.includes("function_exists('rest_url')"));
  assert.ok(emailOtpWidget.includes("\\rest_url('sedrazavi/v1/auth/email-otp-send')"));
  assert.ok(emailOtpWidget.includes("'/wp-json/sedrazavi/v1/auth/email-otp-send'"));
  assert.ok(emailOtpWidget.includes('esc_url($otp_endpoint)'));
});

check('Live WP-CLI E2E prepares a writable evidence directory for container UID 33', () => {
  const job = liveWorkflow.slice(liveWorkflow.indexOf('wp-live-e2e:'));
  assert.ok(job.includes('sudo mkdir -p artifacts/evidence/live-e2e'));
  assert.ok(job.includes('sudo chown -R 33:33 artifacts/evidence/live-e2e'));
  assert.ok(job.includes("test -w /artifacts/evidence/live-e2e"));
  assert.ok(liveVerifier.includes('REPORT_DIR="/artifacts/evidence/live-e2e"'));
});

check('OTP generation uses cryptographically secure random_int', () =>
  assert.match(otp, /random_int\(100000,\s*999999\)/));
check('OTP HMAC is purpose-bound and uses AUTH_SALT', () =>
  assert.match(otp, /hash_hmac\('sha256',\s*'email-login\|'/));
check('OTP has no hard-coded salt fallback', () =>
  assert.doesNotMatch(otp, /sedrazavi_salt/));
check('OTP mail transport result is checked', () =>
  assert.match(otp, /if\s*\(!wp_mail\(/));
check('OTP login rejects accounts that do not exist', () =>
  assert.match(otp, /if\s*\(!\$user\s*\|\|\s*empty\(\$user->ID\)\)/));
check('OTP mock header is gated by development environment and WP_DEBUG', () => {
  assert.match(otp, /WP_ENVIRONMENT_TYPE/);
  assert.match(otp, /WP_DEBUG/);
});
check('Public comment creation delegates approval to WordPress discussion settings', () =>
  assert.match(comments, /wp_new_comment\(/));
check('Public comments are rate-limited', () =>
  assert.match(comments, /allow_public_action\('submit'/));
check('Public comment target must be published and comments open', () => {
  assert.match(comments, /get_post_status\(\$post_id\)\s*!==\s*'publish'/);
  assert.match(comments, /comments_open\(\$post_id\)/);
});
check('Helpful votes require nonce and duplicate-vote protection', () => {
  assert.match(comments, /check_ajax_referer\('sedrazavi_nonce',\s*'nonce'\)/);
  assert.match(comments, /sr_helpful_vote_/);
});
check('Notification REST routes require authenticated user', () =>
  assert.match(notifications, /is_user_logged_in\(\)\s*&&\s*current_user_can\('read'\)/));
check('Non-admin notification reads are scoped to current user', () =>
  assert.match(notifications, /WHERE user_id = %d ORDER BY id DESC LIMIT %d/));
check('Non-admin notification mark-read is owner-scoped', () =>
  assert.match(notifications, /\['id' => \$id, 'user_id' => \$user_id\]/));
check('Webhook requires HTTPS and configured secret', () => {
  assert.match(notifications, /\$scheme !== 'https'/);
  assert.match(notifications, /strlen\(\(string\) \$secret_key\) < 32/);
  assert.doesNotMatch(notifications, /sr_default_secret/);
});
check('Webhook uses WordPress safe HTTP API', () =>
  assert.match(notifications, /wp_safe_remote_post\(/));
check('Library UI reads real Elementor JSON files and does not simulate installation', () => {
  assert.doesNotMatch(libraryUi, /handleSimulateInstall|handleSimulateRollback|first_party_signed|امضای رسمی|ناشر رسمی/);
  assert.match(libraryUi, /import\.meta\.glob/);
  assert.match(libraryUi, /downloadTemplate/);
  assert.match(libraryUi, /درون‌ریزی مستقیم از این پنجره هنوز/);
  assert.doesNotMatch(libraryUi, /installable:\s*true|با موفقیت نصب شد/);
});
check('Public library catalog labels current entries as unverified metadata', () => {
  const catalog = libraryEngine.slice(
    libraryEngine.indexOf('public function rest_get_catalog'),
    libraryEngine.indexOf('public function rest_preview_package')
  );
  assert.match(catalog, /\$item\['trust_level'\]\s*=\s*'unverified_metadata'/);
  assert.match(catalog, /\$item\['installable'\]\s*=\s*false/);
  assert.match(catalog, /\$item\['artifact_status'\]\s*=\s*'metadata_only'/);
});
check('Library never reports metadata-only packages as installed or checksum-verified', () => {
  assert.match(libraryEngine, /'status'\s*=>\s*'metadata_preview_only'/);
  assert.match(libraryEngine, /'ready_to_install'\s*=>\s*false/);
  assert.match(libraryEngine, /'artifact_checksum_tested'\s*=>\s*false/);
  const installer = libraryEngine.slice(
    libraryEngine.indexOf('public function rest_install_package'),
    libraryEngine.indexOf('public function rest_rollback_package')
  );
  assert.match(installer, /new WP_Error\(/);
  assert.match(installer, /'status'\s*=>\s*501/);
  assert.doesNotMatch(installer, /'status'\s*=>\s*'active'/);
});
check('Library does not claim rollback for metadata-only package records', () => {
  const rollback = libraryEngine.slice(
    libraryEngine.indexOf('public function rest_rollback_package'),
    libraryEngine.indexOf('public function rest_get_installed')
  );
  assert.match(rollback, /new WP_Error\(/);
  assert.match(rollback, /'status'\s*=>\s*501/);
  assert.match(libraryEngine, /\$record\['installation_verified'\]\s*=\s*false/);
});
check('Client portal refuses to issue sessions to unrelated authenticated users', () => {
  const auth = clientPortal.slice(
    clientPortal.indexOf('public static function ajax_authenticate'),
    clientPortal.indexOf('public static function ajax_get_timeline')
  );
  assert.match(auth, /\$authorized_user\s*=\s*is_user_logged_in\(\)\s*&&\s*\(bool\) self::verify_portal_access\(\$case_id\)/);
  assert.match(auth, /if\s*\(is_user_logged_in\(\)\s*&&\s*!\$authorized_user\)/);
  assert.ok(auth.indexOf('$authorized_user') < auth.indexOf('self::issue_portal_token($case_id)'));
  assert.match(auth, /if\s*\(!\$authorized_user\)/);
});
check('Evidence uploads require configured storage outside the public WordPress root', () => {
  assert.ok(clientPortal.includes("defined('SEDRAZAVI_PRIVATE_UPLOAD_DIR')"));
  assert.ok(clientPortal.includes('realpath(ABSPATH)'));
  assert.ok(clientPortal.includes('private_evidence_dir()'));
});
check('Evidence uploads validate actual MIME, extension and 10 MiB size before private storage', () => {
  assert.ok(clientPortal.includes('finfo_file('));
  assert.ok(clientPortal.includes('wp_check_filetype_and_ext('));
  assert.ok(clientPortal.includes('10 * 1024 * 1024'));
  assert.ok(clientPortal.includes('move_uploaded_file('));
  assert.ok(!clientPortal.includes('wp_handle_upload('));
});
check('Evidence downloads recheck case authorization and use opaque storage keys', () => {
  assert.ok(clientPortal.includes('ajax_download_evidence'));
  assert.ok(clientPortal.includes('wp_ajax_nopriv_sedrazavi_client_download_evidence'));
  assert.ok(clientPortal.includes("$_POST['document_key']"));
  assert.ok(clientPortal.includes('self::verify_portal_access($case_id, $token)'));
  assert.ok(clientPortal.includes('dirname($real_path) !== $directory'));
  assert.ok(clientPortal.includes("'storage_key' => $storage_key"));
});
check('Existing custom roles synchronize granted and revoked capabilities', () => {
  assert.match(roleManager, /add_role\(\$role_slug/);
  assert.match(roleManager, /\$role->add_cap\(\$capability\)/);
  assert.match(roleManager, /\$role->remove_cap\(\$capability\)/);
});
check('Public profile REST response uses an explicit allowlist and excludes private fields', () => {
  assert.match(profileApi, /\$public_fields\s*=\s*\[/);
  assert.match(profileApi, /array_intersect_key\(\$profile,\s*array_fill_keys\(\$public_fields,\s*true\)\)/);
  assert.doesNotMatch(profileApi.slice(profileApi.indexOf('$public_fields'), profileApi.indexOf("return new WP_REST_Response([", profileApi.indexOf('$public_fields'))), /emergencyPhone|updated_by|mobile/);
});
check('Audit details are recursively redacted', () =>
  assert.match(audit, /sanitize_audit_details/));
check('Audit no longer persists raw REMOTE_ADDR', () =>
  assert.doesNotMatch(audit, /\$_SERVER\['REMOTE_ADDR'\]/));

for (const item of checks) {
  process.stdout.write(`${item.ok ? 'PASS' : 'FAIL'}: ${item.label}${item.error ? ' — ' + item.error : ''}\n`);
}
const failed = checks.filter(x => !x.ok).length;
process.stdout.write(`\nPlatform security static checks: ${checks.length - failed}/${checks.length} passed\n`);
if (failed) process.exit(1);
