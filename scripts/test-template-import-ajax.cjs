const fs = require('node:fs');
const plugin = fs.readFileSync('elementor-addon-suite/includes/class-plugin.php', 'utf8');
const admin = fs.readFileSync('elementor-addon-suite/includes/class-admin-settings.php', 'utf8');
const checks = [
  ['bulk template import is registered only for authenticated wp-admin AJAX', plugin.includes("add_action('wp_ajax_uas_import_templates'") && !plugin.includes("wp_ajax_nopriv_uas_import_templates")],
  ['single template import is registered only for authenticated wp-admin AJAX', plugin.includes("add_action('wp_ajax_uas_import_single_template'") && !plugin.includes("wp_ajax_nopriv_uas_import_single_template")],
  ['bulk import validates the WordPress nonce and administrator capability', /function ajax_import_templates\(\)[\s\S]{0,500}check_ajax_referer\('uas_admin_nonce', 'nonce'\)[\s\S]{0,500}current_user_can\('manage_options'\)/.test(plugin)],
  ['single import validates nonce, administrator capability and sanitized slug', /function ajax_import_single_template\(\)[\s\S]{0,600}check_ajax_referer\('uas_admin_nonce', 'nonce'\)[\s\S]{0,600}current_user_can\('manage_options'\)[\s\S]{0,600}sanitize_key/.test(plugin)],
  ['admin library exposes bulk and per-template import controls', admin.includes('uas-btn-reimport-templates') && admin.includes('uas-import-single-btn') && admin.includes('data-slug=')],
];
let failed = 0;
for (const [label, passed] of checks) {
  process.stdout.write((passed ? 'PASS ' : 'FAIL ') + label + String.fromCharCode(10));
  if (!passed) failed++;
}
if (failed) process.exit(1);
process.stdout.write(String.fromCharCode(10) + checks.length + '/' + checks.length + ' template import security checks passed.' + String.fromCharCode(10));
