const fs = require('node:fs');
const path = require('node:path');

const root = path.join(__dirname, '..');
const companion = fs.readFileSync(path.join(root, 'sedrazavi-companion/includes/class-github-sync.php'), 'utf8');
const theme = fs.readFileSync(path.join(root, 'wordpress-theme/inc/class-github-sync.php'), 'utf8');
const license = fs.readFileSync(path.join(root, 'sedrazavi-companion/includes/class-license-manager.php'), 'utf8');
const demo = fs.readFileSync(path.join(root, 'sedrazavi-companion/includes/class-demo-importer.php'), 'utf8');

const checks = [
  ['Companion owns the portable GitHub status route', companion.includes("register_rest_route('sedrazavi/v1', '/github/status'")],
  ['status route delegates to a real callback', companion.includes("'callback'            => [$this, 'get_github_status']") && companion.includes('public function get_github_status()')],
  ['status route requires administrator capability', companion.includes("'permission_callback' => function() {") && companion.includes("return current_user_can('manage_options');")],
  ['status response exposes only safe configuration metadata', companion.includes("'webhook_secret_configured'") && !companion.includes("'webhook_secret' => get_option") && !companion.includes("'token' => get_option")],
  ['theme no longer owns a duplicate GitHub status route', !theme.includes("register_rest_route('sedrazavi/v1', '/github/status'")],
  ['license status keeps the Companion namespace alias', license.includes("register_rest_route('sedrazavi-companion/v1', '/license/status'")],
  ['demo list keeps the Companion namespace alias', demo.includes("register_rest_route('sedrazavi-companion/v1', '/demo/list'")],
];

let failed = 0;
for (const [label, passed] of checks) {
  process.stdout.write((passed ? 'PASS ' : 'FAIL ') + label + String.fromCharCode(10));
  if (!passed) failed++;
}
if (failed) process.exit(1);
process.stdout.write(String.fromCharCode(10) + checks.length + '/' + checks.length + ' GitHub route portability checks passed.' + String.fromCharCode(10));
