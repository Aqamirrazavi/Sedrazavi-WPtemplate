'use strict';

const fs = require('fs');
const path = require('path');

const sourcePath = path.join(__dirname, '../sedrazavi-companion/includes/class-dynamic-client-dashboard.php');
const source = fs.readFileSync(sourcePath, 'utf8');

const checks = [
  ['portal summary route is registered as read-only GET', source.includes("'methods'             => WP_REST_Server::READABLE")],
  ['portal summary uses an explicit permission callback', source.includes("'permission_callback' => [$this, 'check_portal_summary_permission']")],
  ['anonymous portal access returns WordPress authorization status', source.includes("rest_authorization_required_code()") && source.includes("__('برای مشاهده اطلاعات پنل کاربری ابتدا وارد حساب خود شوید.'")],
  ['portal summary refuses missing user IDs before reading private metadata', (() => {
    const handler = source.slice(source.indexOf('public function rest_get_portal_summary'));
    return handler.indexOf('if (!$user_id)') >= 0 &&
      handler.indexOf('if (!$user_id)') < handler.indexOf("get_user_meta($user_id, '_sedrazavi_spotplayer_licenses'");
  })()],
  ['license metadata is normalized to an array', source.includes("if (!is_array($licenses))") && source.includes("$licenses = [];")],
  ['VIP dependency is optional and has a safe default', source.includes("class_exists('SedRazavi_VIP_Paywall')") && source.includes("['isVip' => false, 'daysRemaining' => 0]")],
  ['unexpected portal failures are logged server-side and returned without exception details', source.includes("error_log('[SedRazavi Portal] Summary request failed: '") && source.includes("'portal_summary_unavailable'")],
];

let failures = 0;
for (const [label, pass] of checks) {
  console.log(`${pass ? 'PASS' : 'FAIL'}: ${label}`);
  if (!pass) failures++;
}
console.log(`Portal security contract: ${checks.length - failures}/${checks.length} passed`);
if (failures) process.exit(1);
