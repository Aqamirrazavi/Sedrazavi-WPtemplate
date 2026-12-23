const fs = require('node:fs');
const source = fs.readFileSync('wordpress-theme/inc/class-cloud-catalog.php', 'utf8');
const checks = [
  ['catalog AJAX is authenticated', !source.includes("wp_ajax_nopriv_sedrazavi_fetch_catalog") && source.includes("current_user_can('install_themes')")],
  ['theme generation requires a valid nonce', source.includes("check_ajax_referer('sedrazavi_security_nonce', 'nonce')")],
  ['theme generation only accepts built-in catalog keys', source.includes("!isset($catalog[$preset_key])")],
  ['existing theme directories are never overwritten', source.includes("if (file_exists($theme_dir))") && source.includes("409")],
  ['generated theme templates guard direct access', source.includes("if (!defined('ABSPATH')) { exit; }")],
  ['generated theme includes responsive baseline styles', source.includes("@media(max-width:600px)") && source.includes("img{max-width:100%;height:auto}")],
  ['failed writes trigger cleanup', source.includes("wp_delete_file($created_file)") && source.includes("نوشتن فایل‌های پوسته ناموفق بود")],
  ['starter output is not misrepresented as a finished customer theme', source.includes("'is_starter' => true") && source.includes("پیش از تحویل مشتری باید")],
];
let failed = 0;
for (const [label, passed] of checks) {
  process.stdout.write((passed ? 'PASS ' : 'FAIL ') + label + String.fromCharCode(10));
  if (!passed) failed++;
}
if (failed) process.exit(1);
process.stdout.write(String.fromCharCode(10) + checks.length + '/' + checks.length + ' cloud catalog security checks passed.' + String.fromCharCode(10));
