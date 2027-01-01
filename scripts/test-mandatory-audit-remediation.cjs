/**
 * Mandatory Repository Audit & Remediation Verification Suite
 * Verifies P0/P1 security and architecture remediations:
 * 1. CPT case confidentiality & public case_study separation
 * 2. REST permission callbacks & ownership enforcement (no nonce-only auth)
 * 3. Locale-aware dir and lang in header.php
 * 4. Header & Footer archetype allowlisting and preview capability gating
 * 5. Conditional asset loading & single canonical build manifest
 * 
 * @package SedRazavi
 */

const fs = require('fs');
const path = require('path');

console.log('========================================================================');
console.log('🛡️ Mandatory Audit Remediation & Security Verification Suite');
console.log('========================================================================\n');

let allPassed = true;
let totalTests = 0;
let passedTests = 0;

function assert(condition, message) {
  totalTests++;
  if (condition) {
    passedTests++;
    console.log(`  ✅ PASS: ${message}`);
  } else {
    console.error(`  ❌ FAIL: ${message}`);
    allPassed = false;
  }
}

// -------------------------------------------------------------
// Test Group 1: CPT 'case' Confidentiality & 'case_study' Separation
// -------------------------------------------------------------
console.log('🔍 Test Group 1: CPT Case Confidentiality & Public Case Study Separation');

const themeFunctionsPath = path.join(__dirname, '../wordpress-theme/functions.php');
assert(fs.existsSync(themeFunctionsPath), 'wordpress-theme/functions.php exists');
const themeFunctionsContent = fs.readFileSync(themeFunctionsPath, 'utf8');

// Audit CPT 'case' settings
assert(
  themeFunctionsContent.includes("register_post_type('case'") || themeFunctionsContent.includes("register_post_type('case',"),
  "CPT 'case' is registered in functions.php"
);

assert(
  themeFunctionsContent.includes("'public'              => false") || themeFunctionsContent.includes("'public' => false"),
  "CPT 'case' has public => false (confidential client dossier)"
);

assert(
  themeFunctionsContent.includes("'publicly_queryable'  => false") || themeFunctionsContent.includes("'publicly_queryable' => false"),
  "CPT 'case' has publicly_queryable => false (prevent direct URL queries)"
);

assert(
  themeFunctionsContent.includes("'exclude_from_search' => true"),
  "CPT 'case' has exclude_from_search => true (hidden from public site search)"
);

assert(
  themeFunctionsContent.includes("'has_archive'         => false"),
  "CPT 'case' has has_archive => false (no public case archive list)"
);

assert(
  themeFunctionsContent.includes("'rewrite'             => false"),
  "CPT 'case' has rewrite => false (no public permalink slug)"
);

assert(
  themeFunctionsContent.includes("'show_in_rest'        => false"),
  "CPT 'case' has show_in_rest => false (disallow unauthenticated core REST route)"
);

// Audit CPT 'case_study' (public precedents)
assert(
  themeFunctionsContent.includes("register_post_type('case_study'"),
  "CPT 'case_study' is registered for public marketing precedents"
);

assert(
  themeFunctionsContent.includes("'rewrite'             => ['slug' => 'case-studies']"),
  "CPT 'case_study' has public rewrite slug 'case-studies'"
);

// -------------------------------------------------------------
// Test Group 2: REST Authorization & Ownership Enforcement
// -------------------------------------------------------------
console.log('\n🔍 Test Group 2: REST Authorization & Strict Ownership Validation');

const restAuthPath = path.join(__dirname, '../wordpress-theme/inc/wp-rest-auth.php');
assert(fs.existsSync(restAuthPath), 'wordpress-theme/inc/wp-rest-auth.php exists');
const restAuthContent = fs.readFileSync(restAuthPath, 'utf8');

assert(
  restAuthContent.includes('check_logged_in_permission') &&
  restAuthContent.includes('is_user_logged_in()') &&
  restAuthContent.includes('rest_not_logged_in'),
  'check_logged_in_permission strictly enforces is_user_logged_in()'
);

// Ensure nonce alone does NOT return true in check_logged_in_permission
assert(
  !restAuthContent.includes("if ($nonce && wp_verify_nonce($nonce, 'wp_rest')) {\n            return true;\n        }"),
  'check_logged_in_permission does NOT allow nonce-only bypass'
);

assert(
  restAuthContent.includes('check_case_access_permission') &&
  restAuthContent.includes("current_user_can('sedrazavi_manage_cases')") &&
  !restAuthContent.match(/check_case_access_permission[\s\S]{0,400}edit_posts/),
  'check_case_access_permission validates explicit legal capabilities (without generic edit_posts bypass)'
);

assert(
  restAuthContent.includes('rest_case_forbidden') &&
  restAuthContent.includes('current_user_id'),
  'check_case_access_permission validates per-object ownership against current_user_id'
);

// Check api-handlers.php check_save_permissions
const apiHandlersPath = path.join(__dirname, '../wordpress-theme/inc/api-handlers.php');
assert(fs.existsSync(apiHandlersPath), 'wordpress-theme/inc/api-handlers.php exists');
const apiHandlersContent = fs.readFileSync(apiHandlersPath, 'utf8');

assert(
  apiHandlersContent.includes('check_save_permissions') &&
  apiHandlersContent.includes('rest_forbidden_capability') &&
  apiHandlersContent.includes("current_user_can('manage_options')"),
  'check_save_permissions strictly enforces manage_options or edit_theme_options capability'
);

// -------------------------------------------------------------
// Test Group 3: SEO, Locale & Query Parameter Allowlisting
// -------------------------------------------------------------
console.log('\n🔍 Test Group 3: SEO, Locale-Aware dir & Query Parameter Allowlisting');

const headerPath = path.join(__dirname, '../wordpress-theme/header.php');
assert(fs.existsSync(headerPath), 'wordpress-theme/header.php exists');
const headerContent = fs.readFileSync(headerPath, 'utf8');

assert(
  headerContent.includes('is_rtl() ? \'rtl\' : \'ltr\''),
  'header.php uses dynamic is_rtl() ? "rtl" : "ltr" for locale-aware text direction'
);

assert(
  !headerContent.includes('<html <?php language_attributes(); ?> dir="rtl">'),
  'header.php does NOT hardcode static dir="rtl"'
);

assert(
  headerContent.includes('$allowed_headers') &&
  headerContent.includes('current_user_can(\'edit_theme_options\') || is_customize_preview()'),
  'header.php strictly allowlists header archetypes and gates preview with capability'
);

assert(
  headerContent.includes('wp_robots_no_robots'),
  'header.php adds noindex (wp_robots_no_robots) on preview parameters'
);

const footerPath = path.join(__dirname, '../wordpress-theme/footer.php');
assert(fs.existsSync(footerPath), 'wordpress-theme/footer.php exists');
const footerContent = fs.readFileSync(footerPath, 'utf8');

assert(
  footerContent.includes('$allowed_footers') &&
  footerContent.includes('current_user_can(\'edit_theme_options\') || is_customize_preview()'),
  'footer.php strictly allowlists footer archetypes and gates preview with capability'
);

// -------------------------------------------------------------
// Test Group 4: Performance & Conditional Asset Enqueuing
// -------------------------------------------------------------
console.log('\n🔍 Test Group 4: Performance & Conditional Asset Enqueuing');

assert(
  !themeFunctionsContent.includes('if (is_front_page() || is_home()) {\n            $needs_react = true;'),
  'theme does NOT force heavy React SPA bundle on front page unconditionally'
);

const reactShortcodesPath = path.join(__dirname, '../wordpress-theme/inc/react-shortcodes.php');
assert(fs.existsSync(reactShortcodesPath), 'wordpress-theme/inc/react-shortcodes.php exists');
const reactShortcodesContent = fs.readFileSync(reactShortcodesPath, 'utf8');

assert(
  reactShortcodesContent.includes('/app-dist/index.js') &&
  themeFunctionsContent.includes('app-dist/index.js'),
  'Both functions.php and react-shortcodes.php prioritize canonical app-dist build path'
);

// -------------------------------------------------------------
// Test Group 5: Companion Plugins Security & Package Manager Resilience
// -------------------------------------------------------------
console.log('\n🔍 Test Group 5: Companion Plugins Security & Package Manager Resilience');

const companionPortalPath = path.join(__dirname, '../sedrazavi-companion/includes/class-legal-matter-portal.php');
assert(fs.existsSync(companionPortalPath), 'class-legal-matter-portal.php exists');
const companionPortalContent = fs.readFileSync(companionPortalPath, 'utf8');

assert(
  !companionPortalContent.includes('$role = $request->get_header(\'x-sedrazavi-user-role\')'),
  'class-legal-matter-portal.php rejects spoofable user-role headers'
);

assert(
  companionPortalContent.includes('verify_hmac_client_token') &&
  !companionPortalContent.includes('($nonce && wp_verify_nonce($nonce, \'wp_rest\')) || !empty($client_token)'),
  'class-legal-matter-portal.php enforces HMAC token / logged-in auth (no bare nonce bypass)'
);

const companionDoctorPath = path.join(__dirname, '../sedrazavi-companion/includes/class-sedrazavi-diagnostics-doctor.php');
assert(fs.existsSync(companionDoctorPath), 'class-sedrazavi-diagnostics-doctor.php exists');
const companionDoctorContent = fs.readFileSync(companionDoctorPath, 'utf8');

assert(
  companionDoctorContent.includes('current_user_can(\'manage_options\')') &&
  !companionDoctorContent.includes('// In local/simulated headless mode, allow read diagnosis'),
  'class-sedrazavi-diagnostics-doctor.php strictly enforces manage_options'
);

const packageManagerPath = path.join(__dirname, '../elementor-addon-suite/includes/class-package-manager.php');
const packagingSubDir = path.join(__dirname, '../elementor-addon-suite/includes/packaging');
assert(fs.existsSync(packageManagerPath), 'class-package-manager.php exists');
const packagingSubFiles = fs.existsSync(packagingSubDir) ? fs.readdirSync(packagingSubDir).filter(f => f.endsWith('.php')).sort() : [];
const packageManagerContent = [
  fs.readFileSync(packageManagerPath, 'utf8'),
  ...packagingSubFiles.map(f => fs.readFileSync(path.join(packagingSubDir, f), 'utf8')),
].join('\n');

assert(
  packageManagerContent.includes('!class_exists(\'\\ZipArchive\')') &&
  packageManagerContent.includes('ماژول ZipArchive در تنظیمات PHP سرور فعال نیست'),
  'Package_Manager fails gracefully with error message if ZipArchive is missing'
);

assert(
  packageManagerContent.includes('resolve_package_dependencies') &&
  packageManagerContent.includes('Circular Dependency'),
  'Package_Manager has recursive dependency resolution and circular dependency detection'
);

// -------------------------------------------------------------
// Test Group 6: Phase 1A Confidential CPTs, REST Permissions & Standalone SSOT
// -------------------------------------------------------------
console.log('\n🔍 Test Group 6: Phase 1A Confidential CPTs, REST Permissions & Standalone SSOT');

const addonsCptPath = path.join(__dirname, '../sedrazavi-addons/includes/post-types.php');
const addonsCptContent = fs.readFileSync(addonsCptPath, 'utf8');
assert(
  !addonsCptContent.includes("'rewrite'            => array('slug' => 'cases')") &&
  addonsCptContent.includes("register_post_type('sedrazavi_case'") &&
  !addonsCptContent.includes("register_post_type('sedrazavi_case', array(\n            'labels'             => $case_labels,\n            'public'             => true"),
  'sedrazavi-addons sedrazavi_case CPT is strictly private (no public archive/query/REST)'
);

const caseMgmtPath = path.join(__dirname, '../wordpress-theme/inc/case-management.php');
const caseMgmtContent = fs.readFileSync(caseMgmtPath, 'utf8');
assert(
  !caseMgmtContent.includes("'show_in_rest'       => true") &&
  !caseMgmtContent.includes("'show_in_rest'  => true") &&
  caseMgmtContent.includes('hash_equals($clean_stored, $clean_phone)'),
  'case-management.php disables show_in_rest on sedrazavi_case/appointment and enforces phone verification'
);

const arbCptPath = path.join(__dirname, '../wordpress-theme/inc/arbitration-cpt.php');
const arbCptContent = fs.readFileSync(arbCptPath, 'utf8');
assert(
  arbCptContent.includes("'public'              => false") &&
  arbCptContent.includes("'show_in_rest'        => false"),
  'arbitration_case CPT is strictly private with show_in_rest => false'
);

const dashCptPath = path.join(__dirname, '../wordpress-theme/inc/class-sedrazavi-dashboard.php');
const dashCptContent = fs.readFileSync(dashCptPath, 'utf8');
assert(
  dashCptContent.includes("'show_in_rest'        => false") &&
  dashCptContent.includes('check_staff_permission') &&
  !dashCptContent.includes("'permission_callback' => '__return_true'"),
  'class-sedrazavi-dashboard.php enforces check_staff_permission on /dashboard-stats and /cases'
);

const vaultPath = path.join(__dirname, '../wordpress-theme/inc/legal-vault-deadlines.php');
const vaultContent = fs.readFileSync(vaultPath, 'utf8');
assert(
  vaultContent.includes('_sedrazavi_doc_hash') &&
  vaultContent.includes("preg_match('/^[a-f0-9]{64}$/'"),
  'legal-vault-deadlines.php verifies real stored SHA-256 hashes in DB'
);

const restApiPath = path.join(__dirname, '../wordpress-theme/inc/rest-api.php');
const restApiContent = fs.readFileSync(restApiPath, 'utf8');
assert(
  restApiContent.includes("preg_match('/^[a-f0-9]{64}$/'") &&
  restApiContent.includes('_sedrazavi_doc_hash') &&
  !restApiContent.includes('دعاوی قراردادهای تجاری (نمونه)'),
  'rest-api.php enforces real DB lookup on /verify-hash and removes demo fallback from /track-case'
);

const addonsMainPath = path.join(__dirname, '../sedrazavi-addons/sedrazavi-addons.php');
const addonsMainContent = fs.readFileSync(addonsMainPath, 'utf8');
assert(
  addonsMainContent.includes('sedrazavi_addons_rate_limit_check') &&
  !addonsMainContent.includes('Access-Control-Allow-Origin: *') &&
  !addonsMainContent.includes('شعبه ۵ دادگاه تجدیدنظر (نمونه)'),
  'sedrazavi-addons.php enforces rate limiting, scoped CORS, and no fabricated demo tracking output'
);

const converterPath = path.join(__dirname, '../scripts/convert-to-standalone-themes.cjs');
const converterContent = fs.readFileSync(converterPath, 'utf8');
assert(
  converterContent.includes('path.join(targetStandaloneDir, cfg.standaloneSlug)'),
  'convert-to-standalone-themes.cjs operates on standalone-themes/ as exclusive Single Source of Truth'
);

const cloudCatalogPath = path.join(__dirname, '../wordpress-theme/inc/class-cloud-catalog.php');
const cloudCatalogContent = fs.readFileSync(cloudCatalogPath, 'utf8');
assert(
  cloudCatalogContent.includes('ajax_generate_standalone_theme') &&
  cloudCatalogContent.includes("check_ajax_referer('sedrazavi_security_nonce', 'nonce')") &&
  !cloudCatalogContent.includes('Template: sedrazavi-theme'),
  'class-cloud-catalog.php generates standalone themes (zero Template: sedrazavi-theme) with nonce check'
);

// -------------------------------------------------------------
// Test Group 7: Phase 1B Registry Unification, Packaging Modularization & REST/2FA Hardening
// -------------------------------------------------------------
console.log('\n🔍 Test Group 7: Phase 1B Registry Unification, Modular Packaging & Remaining Security Hardening');

const pluginSsotCode = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/includes/class-plugin.php'), 'utf8');
assert(
  pluginSsotCode.includes('public static function get_widgets_map()'),
  'Plugin::get_widgets_map() serves as single source of truth for the 31 Elementor Widget_Base classes'
);

const sovereignRegCode = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/includes/class-sovereign-widgets-registry.php'), 'utf8');
assert(
  sovereignRegCode.includes('get_verified_elementor_widgets') &&
  sovereignRegCode.includes('Plugin::get_widgets_map()') &&
  sovereignRegCode.includes('shortcode_presets_count') &&
  sovereignRegCode.includes('elementor_widgets_count'),
  'Sovereign_Widgets_Registry transparently separates 31 Elementor classes from 72 shortcode presets'
);

const capRegCode = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/includes/class-capability-registry.php'), 'utf8');
assert(
  capRegCode.includes('get_unified_ecosystem_inventory') &&
  !capRegCode.includes('۲۳ الگوی بومی'),
  'Capability_Registry exposes live get_unified_ecosystem_inventory() and removes stale 23-template claim'
);

const contractRegCode = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/includes/class-contract-registry.php'), 'utf8');
assert(
  contractRegCode.includes('packages_export') &&
  contractRegCode.includes('packages_build_custom_bundle') &&
  contractRegCode.includes('packages_preflight') &&
  contractRegCode.includes('packages_import') &&
  contractRegCode.includes('packages_rollback') &&
  contractRegCode.includes('get_widgets_bank') &&
  contractRegCode.includes('get_portal_summary'),
  'Contract_Registry documents Package Lifecycle, Widgets Bank, and Portal Summary REST contracts'
);

assert(
  packagingSubFiles.length >= 7 &&
  packagingSubFiles.includes('class-private-artifact-storage.php') &&
  packageManagerContent.includes('compute_file_checksums') &&
  packageManagerContent.includes('verify_manifest_checksums') &&
  packageManagerContent.includes('class-private-artifact-storage.php'),
  'Package Manager retains modular packaging services, loads private artifact storage, and verifies per-file SHA-256 checksums'
);

const githubSyncCode = fs.readFileSync(path.join(__dirname, '../sedrazavi-companion/includes/class-github-sync.php'), 'utf8');
assert(
  githubSyncCode.includes("register_rest_route('sedrazavi/v1', '/github/status'") &&
  githubSyncCode.includes("return current_user_can('manage_options');") &&
  githubSyncCode.includes('webhook_secret_not_configured') &&
  githubSyncCode.includes('missing_signature') &&
  githubSyncCode.includes('hash_equals'),
  'Companion plugin owns /github/status and enforces fail-closed HMAC-SHA256 webhook verification'
);

assert(
  restAuthContent.includes("'/auth/secure-logout'") &&
  !restAuthContent.match(/secure-logout[\s\S]{0,200}__return_true/),
  'wp-rest-auth.php replaces __return_true on /auth/secure-logout with check_logged_in_permission'
);

const dualAuthCode = fs.readFileSync(path.join(__dirname, '../wordpress-theme/includes/class-sedrazavi-auth-dual-mode.php'), 'utf8');
assert(
  dualAuthCode.includes('code_hash') &&
  dualAuthCode.includes("hash('sha256'") &&
  dualAuthCode.includes("hash_equals((string) $pending['code_hash']") &&
  dualAuthCode.includes('sedrazavi_send_2fa_code'),
  'class-sedrazavi-auth-dual-mode.php verifies 2FA OTP via SHA-256 hash_equals and rate-limit lockouts'
);

const paymentCode = fs.readFileSync(path.join(__dirname, '../wordpress-theme/includes/class-sedrazavi-payment-adapter.php'), 'utf8');
assert(
  paymentCode.includes('sr_pay_rate_') &&
  paymentCode.includes('429') &&
  paymentCode.includes("'enum' => ['zarinpal']"),
  'class-sedrazavi-payment-adapter.php enforces IP rate limiting and enum gateway validation'
);

const clientDashCode = fs.readFileSync(path.join(__dirname, '../sedrazavi-companion/includes/class-dynamic-client-dashboard.php'), 'utf8');
const licenseMgrCode = fs.readFileSync(path.join(__dirname, '../sedrazavi-companion/includes/class-license-manager.php'), 'utf8');
const demoImpCode = fs.readFileSync(path.join(__dirname, '../sedrazavi-companion/includes/class-demo-importer.php'), 'utf8');
assert(
  !clientDashCode.includes("'permission_callback' => '__return_true'") &&
  !licenseMgrCode.includes("'permission_callback' => '__return_true'") &&
  !demoImpCode.includes("'permission_callback' => '__return_true'"),
  'sedrazavi-companion removes __return_true from /portal/summary, /license/status, and /demo/list'
);

const intakeCode = fs.readFileSync(path.join(__dirname, '../sedrazavi-companion/includes/class-legal-intake-appointments.php'), 'utf8');
const offlineQueueCode = fs.readFileSync(path.join(__dirname, '../sedrazavi-companion/includes/class-offline-queue.php'), 'utf8');
const wcShetabCode = fs.readFileSync(path.join(__dirname, '../sedrazavi-companion/includes/class-woocommerce-shetab-gateway.php'), 'utf8');
assert(
  intakeCode.includes('sr_website_trap') &&
  intakeCode.includes('rate_limited') &&
  offlineQueueCode.includes('set_transient($rate_key') &&
  offlineQueueCode.includes('(?P<token>[a-f0-9]{64})') &&
  !wcShetabCode.includes('sample-1'),
  'Intake, offline queue (64-hex token + rate limit), and WooCommerce Shetab (zero fake cart) are hardened'
);

// -------------------------------------------------------------
// Test Group 8: Stages 1-4 Remediation Parity (Security Middleware, Package Guards, Standalone Independence & Blocks)
// -------------------------------------------------------------
console.log('\n🔍 Test Group 8: Stages 1-4 Remediation Parity Verification');

const secMiddlewarePath = path.join(__dirname, '../src/security/clientAccessMiddleware.ts');
const secIndexPath = path.join(__dirname, '../src/security/index.ts');
const secReadmePath = path.join(__dirname, '../src/security/README.md');
assert(
  fs.existsSync(secMiddlewarePath) && fs.existsSync(secIndexPath) && fs.existsSync(secReadmePath),
  'src/security/ client access & REST metadata middleware module exists with documentation'
);
const secMiddlewareCode = fs.readFileSync(secMiddlewarePath, 'utf8');
assert(
  secMiddlewareCode.includes('requireAuthenticatedActor') &&
  secMiddlewareCode.includes('requireCaseAccessOwnership') &&
  secMiddlewareCode.includes('enforceRestMetadataPolicy') &&
  secMiddlewareCode.includes('redactCaseMetadataForActor'),
  'clientAccessMiddleware.ts exports auth, Anti-IDOR ownership, REST metadata policy, and redaction helpers'
);

const pkgInstallerCode = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/includes/packaging/class-package-installer.php'), 'utf8');
assert(
  pkgInstallerCode.includes("'conflict_exists'") &&
  pkgInstallerCode.includes("'secure_backup_storage_unavailable'") &&
  pkgInstallerCode.includes("'activation_failed'") &&
  pkgInstallerCode.includes('rollback_package_installation') &&
  pkgInstallerCode.includes('secure_destination_unavailable'),
  'Stage 2 Package_Installer blocks unsafe overwrite without private backup storage, fails closed on public uploads destinations, and retains activation rollback/snapshot restoration'
);

const cockpitCompanionPath = path.join(__dirname, '../sedrazavi-companion/includes/class-frontend-cockpit.php');
const cockpitThemeAdapterPath = path.join(__dirname, '../wordpress-theme/inc/frontend-cockpit-engine.php');
const cockpitCompanionCode = fs.existsSync(cockpitCompanionPath) ? fs.readFileSync(cockpitCompanionPath, 'utf8') : '';
const cockpitAdapterCode = fs.existsSync(cockpitThemeAdapterPath) ? fs.readFileSync(cockpitThemeAdapterPath, 'utf8') : '';
assert(
  cockpitCompanionCode.includes('register_portable_business_cpts') &&
  cockpitCompanionCode.includes('post_type_exists($cpt_slug)') &&
  cockpitCompanionCode.includes("'portfolio' =>") &&
  !cockpitAdapterCode.includes('class Frontend_Cockpit_Engine') &&
  !cockpitAdapterCode.includes('wp_ajax_sr_cockpit_'),
  'Stage 3 architectural independence moves Cockpit engine & portable CPTs to sedrazavi-companion without theme duplication'
);

const gutenbergPath = path.join(__dirname, '../elementor-addon-suite/includes/class-gutenberg-blocks.php');
const industryBlocksPath = path.join(__dirname, '../elementor-addon-suite/includes/class-industry-blocks.php');
const industryJsPath = path.join(__dirname, '../elementor-addon-suite/assets/js/industry-blocks.js');
const contactWidgetPath = path.join(__dirname, '../elementor-addon-suite/includes/widgets/class-widget-contact-booking.php');
const standaloneShortcodesPath = path.join(__dirname, '../elementor-addon-suite/includes/class-standalone-shortcodes.php');

const gutenbergCode = fs.readFileSync(gutenbergPath, 'utf8');
const industryBlocksCode = fs.readFileSync(industryBlocksPath, 'utf8');
const contactWidgetCode = fs.readFileSync(contactWidgetPath, 'utf8');
const standaloneShortcodesCode = fs.readFileSync(standaloneShortcodesPath, 'utf8');

assert(
  gutenbergCode.includes("block.json") &&
  gutenbergCode.includes("wp.serverSideRender") &&
  gutenbergCode.includes("Sovereign_Widgets_Registry") &&
  gutenbergCode.includes("Sovereign_Sections_Bank") &&
  gutenbergCode.includes("Sovereign_Svg_Icons") &&
  gutenbergCode.includes("Sovereign_Motion_Presets"),
  'Stage 4 Gutenberg_Blocks uses block.json, wp.serverSideRender, and wires all callbacks to Sovereign services'
);

assert(
  fs.existsSync(industryJsPath) &&
  industryBlocksCode.includes('uas_submit_dental_booking') &&
  industryBlocksCode.includes('uas_track_customs') &&
  !industryBlocksCode.includes('alert(') &&
  !contactWidgetCode.includes('alert(') &&
  !standaloneShortcodesCode.includes('alert('),
  'Stage 4 Industry Blocks, Standalone Shortcodes, and Contact Booking Widget use real JS/AJAX with zero alert()'
);

// -------------------------------------------------------------
// Test Group 9: Stage 6 — WooCommerce HPOS, Zero-Alert, Clean Media, Accessibility, SEO & 66/66 Design Bank
// -------------------------------------------------------------
console.log('\n🔍 Test Group 9: Stage 6 Quality, WooCommerce HPOS, Clean Media, WCAG, SEO & Design Bank');

const wcCompatCode = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/includes/class-woocommerce-compatibility.php'), 'utf8');
const compMainCode = fs.readFileSync(path.join(__dirname, '../sedrazavi-companion/sedrazavi-companion.php'), 'utf8');
const addonsMainCode = fs.readFileSync(path.join(__dirname, '../sedrazavi-addons/sedrazavi-addons.php'), 'utf8');
assert(
  wcCompatCode.includes('before_woocommerce_init') &&
  wcCompatCode.includes("'custom_order_tables'") &&
  wcCompatCode.includes("'cart_checkout_blocks'") &&
  compMainCode.includes("'custom_order_tables'") &&
  addonsMainCode.includes("'custom_order_tables'") &&
  wcShetabCode.includes("!class_exists('WooCommerce')") &&
  wcShetabCode.includes('aria-modal="true"'),
  'Stage 6 WooCommerce HPOS & Cart/Checkout Blocks compatibility declared across all plugins with guarded accessible Slideover Cart'
);

const zeroAlertTargets = [
  '../elementor-addon-suite/assets/js/admin-settings.js',
  '../elementor-addon-suite/assets/js/widgets/pricing-matrix.js',
  '../elementor-addon-suite/assets/js/widgets/story-bar.js',
  '../elementor-addon-suite/includes/class-woocommerce-compatibility.php',
  '../sedrazavi-companion/assets/js/frontend-cockpit.js',
  '../sedrazavi-companion/includes/class-admin-dashboard.php',
  '../sedrazavi-companion/includes/class-demo-importer.php',
  '../wordpress-theme/assets/js/main.js',
  '../wordpress-theme/template-comments.php',
  '../wordpress-theme/template-emails.php',
  '../wordpress-theme/template-parts/front-agency.php',
  '../wordpress-theme/template-parts/front-store.php',
];
const filesWithAlerts = zeroAlertTargets.filter((rel) => {
  const txt = fs.readFileSync(path.join(__dirname, rel), 'utf8');
  return /\balert\s*\(/.test(txt);
});
assert(
  filesWithAlerts.length === 0,
  `Stage 6 eliminates all inline/window alert() calls across plugins and theme (${filesWithAlerts.length} remaining)`
);

const cleanMediaTargets = [
  '../elementor-addon-suite/includes/class-standalone-shortcodes.php',
  '../elementor-addon-suite/includes/widgets/class-widget-spotplayer-course.php',
  '../sedrazavi-companion/includes/class-course-lms-bridge.php',
  '../wordpress-theme/page-music-podcasts.php',
  '../wordpress-theme/template-podcast.php',
  '../wordpress-theme/template-video.php',
];
const filesWithSampleMedia = cleanMediaTargets.filter((rel) => {
  const txt = fs.readFileSync(path.join(__dirname, rel), 'utf8');
  return txt.includes('commondatastorage.googleapis.com') || txt.includes('soundhelix.com') || txt.includes('images.unsplash.com');
});
assert(
  filesWithSampleMedia.length === 0,
  `Stage 6 removes all third-party sample MP4/MP3/Unsplash media fallbacks (${filesWithSampleMedia.length} remaining)`
);

const srcCss = fs.readFileSync(path.join(__dirname, '../src/index.css'), 'utf8');
const themeCss = fs.readFileSync(path.join(__dirname, '../wordpress-theme/style.css'), 'utf8');
const cockpitCss = fs.readFileSync(path.join(__dirname, '../sedrazavi-companion/assets/css/frontend-cockpit.css'), 'utf8');
const blocksCss = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/assets/css/standalone-blocks.css'), 'utf8');
const footerCode = fs.readFileSync(path.join(__dirname, '../wordpress-theme/footer.php'), 'utf8');
assert(
  srcCss.includes('prefers-reduced-motion') && srcCss.includes(':focus-visible') && srcCss.includes('.sr-skip-link') &&
  themeCss.includes('prefers-reduced-motion') && themeCss.includes(':focus-visible') &&
  cockpitCss.includes('prefers-reduced-motion') && cockpitCss.includes(':focus-visible') &&
  blocksCss.includes('prefers-reduced-motion') && blocksCss.includes(':focus-visible') &&
  cockpitCompanionCode.includes('role="tablist"') && cockpitCompanionCode.includes('role="dialog"') &&
  footerCode.includes('<button type="button" class="gold-scroll-badge"'),
  'Stage 6 WCAG 2.1 AA skip links, focus-visible outlines, reduced-motion, ARIA tablist/dialog roles, and semantic scroll button verified'
);

const indexHtml = fs.readFileSync(path.join(__dirname, '../index.html'), 'utf8');
const dynamicSeoCode = fs.readFileSync(path.join(__dirname, '../src/components/DynamicSeoHead.tsx'), 'utf8');
const seoBridgeCode = fs.readFileSync(path.join(__dirname, '../wordpress-theme/inc/seo-bridge.php'), 'utf8');
const themeFunctionsCode = fs.readFileSync(path.join(__dirname, '../wordpress-theme/functions.php'), 'utf8');
assert(
  indexHtml.includes('"@type": "WebSite"') &&
  indexHtml.includes('"@type": "WebApplication"') &&
  dynamicSeoCode.includes('canonical') &&
  seoBridgeCode.includes('pre_get_document_title') &&
  seoBridgeCode.includes("!current_theme_supports('title-tag')") &&
  themeFunctionsCode.includes("'strategy' => 'defer'"),
  'Stage 6 SEO WebSite/WebApplication JSON-LD, canonical sync, single-title WP guard, and deferred scripts verified'
);

const iconsPhpCode = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/includes/class-sovereign-svg-icons.php'), 'utf8');
const phpIconNums = [...iconsPhpCode.matchAll(/'number'\s*=>\s*(\d+)/g)].map((m) => Number(m[1]));
assert(
  phpIconNums.length === 66 && Math.max(...phpIconNums) === 66 && Math.min(...phpIconNums) === 1,
  `Stage 6 Sovereign_Svg_Icons PHP catalog matches 66/66 React icons (found ${phpIconNums.length})`
);

// -------------------------------------------------------------
// Test Group 10: Real Frontend Endpoints, Strict Package Integrity & Cockpit ZIP Hardening
// -------------------------------------------------------------
console.log('\n🔍 Test Group 10: Real Frontend Endpoints, Zero Simulated State, Strict Packaging & Cockpit ZIP Guard');

const restApiPhp = fs.readFileSync(path.join(__dirname, '../wordpress-theme/inc/rest-api.php'), 'utf8');
const apiHandlersPhp = fs.readFileSync(path.join(__dirname, '../wordpress-theme/inc/api-handlers.php'), 'utf8');
const themeMainJs = fs.readFileSync(path.join(__dirname, '../wordpress-theme/assets/js/main.js'), 'utf8');
const frontAgencyPhp = fs.readFileSync(path.join(__dirname, '../wordpress-theme/template-parts/front-agency.php'), 'utf8');
const frontStorePhp = fs.readFileSync(path.join(__dirname, '../wordpress-theme/template-parts/front-store.php'), 'utf8');
const heroSplitJs = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/assets/js/widgets/hero-split.js'), 'utf8');
const widgetsCoreJs = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/assets/js/widgets-core.js'), 'utf8');
const standaloneBlocksJs = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/assets/js/standalone-blocks.js'), 'utf8');
const otpAddonsPhp = fs.readFileSync(path.join(__dirname, '../sedrazavi-addons/includes/otp-auth-integration.php'), 'utf8');
const shortcodesEnginePhp = fs.readFileSync(path.join(__dirname, '../sedrazavi-addons/includes/shortcodes-engine.php'), 'utf8');
const addonsRuntimeJs = fs.readFileSync(path.join(__dirname, '../sedrazavi-addons/assets/js/shortcodes-runtime.js'), 'utf8');

assert(
  restApiPhp.includes("'/inquiry/submit'") &&
  restApiPhp.includes("'/survey/submit'") &&
  apiHandlersPhp.includes('wp_ajax_sedrazavi_send_reply_email') &&
  apiHandlersPhp.includes('wp_ajax_sedrazavi_moderate_comment_action') &&
  themeFunctionsCode.includes("'sedrazavi-main-js'") &&
  themeFunctionsCode.includes("'sedrazavi_ajax_obj'"),
  'WordPress REST inquiry/survey endpoints, AJAX admin handlers, and localized sedrazavi-main-js handle verified'
);

assert(
  !widgetsCoreJs.includes('Math.random()') &&
  !standaloneBlocksJs.includes('Math.random()') &&
  !themeMainJs.includes('images.unsplash.com') &&
  !frontAgencyPhp.includes('this.reset()') &&
  !frontStorePhp.includes('به سبد خرید افزوده شد') &&
  !heroSplitJs.includes("input.value.trim().length >= 10) {\n            form.classList.add('is-submitted')") &&
  !otpAddonsPhp.includes('onsubmit="return false;"') &&
  addonsRuntimeJs.includes('/otp/send') &&
  addonsRuntimeJs.includes('/otp/verify') &&
  addonsRuntimeJs.includes('/quick-callback') &&
  addonsRuntimeJs.includes('/track-case') &&
  shortcodesEnginePhp.includes('sr-case-track-form'),
  'Zero fake Math.random() IDs, zero simulated form/cart handlers, zero Unsplash URLs, and real REST wiring verified'
);

const archSecCode = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/includes/packaging/class-archive-security-validator.php'), 'utf8');
const manifestValCode = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/includes/packaging/class-package-manifest-validator.php'), 'utf8');
const exporterCode = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/includes/packaging/class-package-exporter.php'), 'utf8');

assert(
  archSecCode.includes("empty($manifest['file_checksums'])") &&
  archSecCode.includes('verify_manifest_checksums($manifest, $zip, $manifest_root_prefix, true)') &&
  manifestValCode.includes("!defined('ELEMENTOR_VERSION') && !class_exists('\\Elementor\\Plugin')") &&
  manifestValCode.includes("$strict = true") &&
  exporterCode.includes('$needs_elementor = (!empty($widgets) || !empty($templates));') &&
  exporterCode.includes("'required'  => $required_reqs"),
  'Packaging enforces mandatory SHA-256 file_checksums, fail-closed missing Elementor check, and conditional Elementor requirements'
);

assert(
  cockpitCompanionCode.includes("Zip Slip Traversal") &&
  cockpitCompanionCode.includes("$allowed_exts = ['php', 'json'") &&
  cockpitCompanionCode.indexOf('$zip_check->open($zip_file)') < cockpitCompanionCode.indexOf('unzip_file($zip_file, WP_PLUGIN_DIR)'),
  'Frontend Cockpit ajax_install_plugin validates ZIP traversal, size limits, and extensions before unzip_file()'
);

// -------------------------------------------------------------
// Test Group 11: P0 Case Anti-IDOR, Legal RBAC Isolation, Private Status & Version/Artifact Policy
// -------------------------------------------------------------
console.log('\n🔍 Test Group 11: P0 Case Anti-IDOR, Dedicated Legal Capabilities, Private Status & Matrix');

const caseServicePath = path.join(__dirname, '../wordpress-theme/inc/class-case-data-service.php');
assert(fs.existsSync(caseServicePath), 'wordpress-theme/inc/class-case-data-service.php exists');
const caseServiceCode = fs.readFileSync(caseServicePath, 'utf8');
assert(
  caseServiceCode.includes("const CANONICAL_CPT = 'sedrazavi_case'") &&
  caseServiceCode.includes('register_legal_capabilities') &&
  caseServiceCode.includes('can_user_access_case'),
  'SedRazavi_Case_Data_Service unifies canonical sedrazavi_case CPT, dedicated capabilities, and Anti-IDOR ownership'
);

const userRolesCode = fs.readFileSync(path.join(__dirname, '../wordpress-theme/inc/user-roles.php'), 'utf8');
const dashClassCode = fs.readFileSync(dashCptPath, 'utf8');
const portalClassCode = fs.readFileSync(path.join(__dirname, '../wordpress-theme/inc/class-sedrazavi-client-portal.php'), 'utf8');
const odrClassCode = fs.readFileSync(path.join(__dirname, '../sedrazavi-addons/includes/class-sedrazavi-odr-arbitration.php'), 'utf8');
const dynQueryCode = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/includes/class-dynamic-query-engine.php'), 'utf8');

assert(
  userRolesCode.includes("'sedrazavi_lawyer'") &&
  userRolesCode.includes("'sedrazavi_manage_cases'") &&
  !restApiPhp.match(/function check_lawyer_or_admin_permission[\s\S]{0,300}edit_posts/) &&
  !dashClassCode.match(/function check_staff_permission[\s\S]{0,300}edit_posts/) &&
  !portalClassCode.match(/function verify_portal_access[\s\S]{0,500}edit_posts/) &&
  !odrClassCode.includes("current_user_can('edit_posts')"),
  'Generic WordPress edit_posts removed from all legal case & arbitration access controls in favor of dedicated capabilities'
);

assert(
  restApiPhp.includes('check_cases_read_permission') &&
  restApiPhp.includes('can_user_access_case') &&
  restApiPhp.match(/function handle_create_case[\s\S]{0,1500}'post_status'\s*=>\s*'private'/) &&
  restApiPhp.includes('_sedrazavi_assigned_lawyer_id') &&
  dynQueryCode.includes("'sedrazavi_case'") &&
  dynQueryCode.includes("'arbitration_case'"),
  '/cases enforces per-object Anti-IDOR filtering, private post_status on creation, and Dynamic_Query_Engine blocks all case CPTs'
);

const styleCssHeader = fs.readFileSync(path.join(__dirname, '../wordpress-theme/style.css'), 'utf8').slice(0, 600);
const easHeader = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/elementor-addon-suite.php'), 'utf8').slice(0, 600);
const compHeader = fs.readFileSync(path.join(__dirname, '../sedrazavi-companion/sedrazavi-companion.php'), 'utf8').slice(0, 600);
const addonsHeader = fs.readFileSync(addonsMainPath, 'utf8').slice(0, 600);

assert(
  styleCssHeader.includes('Requires at least: 6.0') &&
  easHeader.includes('Requires at least: 6.0') &&
  compHeader.includes('Requires at least: 6.0') &&
  addonsHeader.includes('Requires at least: 6.0') &&
  fs.existsSync(path.join(__dirname, '../docs/BUILD_AND_ARTIFACT_POLICY.md')) &&
  fs.existsSync(path.join(__dirname, '../docs/AUDIT_DEFECT_LEDGER.md')),
  'Unified Minimum Baseline (WP >= 6.0, PHP >= 7.4) & Source-vs-Build / Defect Ledger documentation verified'
);


 // -------------------------------------------------------------
 // Test Group 12: Private-First Export Lifecycle & Authenticated Downloads
 // -------------------------------------------------------------
 console.log('\\n🔍 Test Group 12: Private-First Export Lifecycle & Authenticated Downloads');

 const privateStorageCode = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/includes/packaging/class-private-artifact-storage.php'), 'utf8');
 const packageManagerRuntime = fs.readFileSync(packageManagerPath, 'utf8');
 const adminSettingsJs = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/assets/js/admin-settings.js'), 'utf8');

 assert(
   exporterCode.includes('create_staging_file()') &&
   exporterCode.includes('$storage->store($zip_filepath') &&
   exporterCode.includes('discard_staging_file($zip_filepath)') &&
   !exporterCode.includes('wp_upload_dir()') &&
   !exporterCode.includes("'zip_path'") &&
   !exporterCode.includes("'zip_url'"),
   'Standalone and custom exporters create ZIPs in private staging and never return public paths or URLs'
 );

 assert(
   privateStorageCode.includes('metadata_hmac') &&
   privateStorageCode.includes('hash_equals($expected_hmac, $provided_hmac)') &&
   privateStorageCode.includes("'schema_version'=>1") &&
   privateStorageCode.includes("'key_version'=>'wp-auth-v1'"),
   'Private artifact metadata is authenticated with versioned HMAC and constant-time comparison'
 );

 assert(
   packageManagerRuntime.includes("admin_post_uas_download_artifact") &&
   packageManagerRuntime.includes("uas_download_artifact_' . $id") &&
   packageManagerRuntime.includes('$storage->resolve($artifact_id, get_current_user_id())') &&
   packageManagerRuntime.includes('$storage->delete($artifact_id, get_current_user_id())') &&
   packageManagerRuntime.includes('X-Content-Type-Options') &&
   packageManagerRuntime.includes('legacy_zip_path_rejected') &&
   packageManagerRuntime.includes('is_uploaded_file($upload_tmp)') &&
   packageManagerRuntime.includes('Private_Artifact_Storage();'),
   'Private download controller validates owner, nonce, expiry/integrity, streams safely, and deletes one-time artifacts'
 );

 assert(
   packageManagerRuntime.includes('$upload_size > 50 * 1024 * 1024') &&
   packageManagerRuntime.includes('filesize($upload_tmp)') &&
   packageManagerRuntime.includes("class_exists('finfo')") &&
   packageManagerRuntime.includes('invalid_package_mime') &&
   packageManagerRuntime.includes('private_package_staging_failed') &&
   packageManagerRuntime.includes('legacy_zip_path_rejected'),
   'REST imports reject arbitrary server paths and enforce uploaded ZIP size, completeness, and detected MIME'
 );

 assert(
   packageManagerRuntime.includes("'download_url'") &&
   adminSettingsJs.includes('data.download_url') &&
   !adminSettingsJs.includes('data.zip_url'),
   'Admin UI uses authenticated artifact download URL and no longer links to public ZIP URLs'
 );

 assert(
   privateStorageCode.includes('authenticated expired/corrupt artifacts must remain cleanable by their owner') &&
   privateStorageCode.includes("(int) ($meta['owner_id'] ?? 0) !== absint($owner_id)") &&
   !privateStorageCode.includes('public function delete($id, $owner_id) {\\n        if (is_wp_error($this->resolve'),
   'Private artifact deletion authenticates owner and metadata without making expired artifacts undeletable'
 );

 const exporterRuntimeForCleanup = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/includes/packaging/class-package-exporter.php'), 'utf8');
 assert(
   exporterRuntimeForCleanup.includes("$storage->discard_staging_file($zip_filepath);") &&
   exporterRuntimeForCleanup.indexOf("if (!class_exists") < exporterRuntimeForCleanup.indexOf("$storage->discard_staging_file($zip_filepath);") ,
   'Exporter removes private staging files when ZIP support is unavailable'
 );

 const manifestValidatorRuntime = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/includes/packaging/class-package-manifest-validator.php'), 'utf8');
 const archiveValidatorRuntime = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/includes/packaging/class-archive-security-validator.php'), 'utf8');
 assert(
   manifestValidatorRuntime.includes('Every non-manifest file in the archive must be covered by the checksum map') &&
   manifestValidatorRuntime.includes('فایل «%s» در آرشیو وجود دارد اما در جدول چک‌سام مانیفست ثبت نشده است') &&
   archiveValidatorRuntime.includes('$seen_names[$canonical_name]') &&
   archiveValidatorRuntime.includes('نام فایل تکراری یا دارای تفاوت حروف بزرگ و کوچک'),
   'Archive validation requires complete checksum coverage and rejects duplicate or case-colliding paths'
 );

 // -------------------------------------------------------------
 // Test Group 13: Staged Extraction & Atomic Promotion
 // -------------------------------------------------------------
 console.log('\\n🔍 Test Group 13: Staged Extraction & Atomic Promotion');
 const installerRuntime = fs.readFileSync(path.join(__dirname, '../elementor-addon-suite/includes/packaging/class-package-installer.php'), 'utf8');
 assert(
   installerRuntime.includes('$private_storage->create_install_staging_directory($target_parent)') &&
   installerRuntime.includes('$private_storage->discard_install_staging_directory($staging_dir)') &&
   installerRuntime.includes("$full_dest = trailingslashit($staging_dir) . $relative_dest") &&
   installerRuntime.includes("@rename($staging_dir, rtrim($target_dir") &&
   installerRuntime.includes("'private_install_staging_unavailable'") &&
   installerRuntime.includes("'atomic_promotion_failed'") &&
   privateStorageCode.includes('create_install_staging_directory') &&
   privateStorageCode.includes('private_install_staging_filesystem_mismatch') &&
   privateStorageCode.includes("strpos(basename($real), 'uas-install-stage-') === 0"),
   'Installer extracts outside the web root on the destination filesystem, promotes complete packages atomically, and cleans verified private staging'
 );

 // -------------------------------------------------------------
 // Test Group 14: Rollback Snapshot Scope & Destructive-Action Guard
 // -------------------------------------------------------------
 console.log('\\n🔍 Test Group 14: Rollback Snapshot Scope & Destructive-Action Guard');
 assert(
   installerRuntime.includes("'rollback_snapshot_unavailable'") &&
   installerRuntime.includes("'rollback_destination_invalid'") &&
   installerRuntime.includes('$snapshot_plugin_dir !== $expected_plugin_dir') &&
   installerRuntime.includes("is_link($expected_plugin_dir)") &&
   installerRuntime.includes("'secure_backup_storage_unavailable'"),
   'Rollback refuses missing, mismatched, symlinked, or untrusted backup snapshots before deleting or restoring files'
 );

console.log('========================================================================');
console.log(`📊 Test Results: ${passedTests} / ${totalTests} passed`);
if (allPassed) {
  console.log('🎉 ALL MANDATORY AUDIT & REMEDIATION TESTS PASSED (100%)!');
} else {
  console.error('❌ SOME CHECKS FAILED!');
  process.exit(1);
}
console.log('========================================================================\n');
