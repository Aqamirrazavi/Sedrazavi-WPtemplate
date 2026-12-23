const fs = require('node:fs');
const source = fs.readFileSync('sedrazavi-companion/includes/class-design-tokens.php', 'utf8');
const checks = [
  ['Elementor kit sync is not bound to public elementor/init', !source.includes("add_action('elementor/init', [$this, 'sync_elementor_global_kit'])")],
  ['kit sync runs only on palette option changes', source.includes("add_action('update_option_sedrazavi_active_palette'") && source.includes("add_action('add_option_sedrazavi_active_palette'")],
  ['kit writes require admin context and manage_options', source.includes("!is_admin() || !current_user_can('manage_options')")],
  ['Elementor kit update remains implemented', source.includes("$kit->update_settings(['system_colors' => $system_colors])")],
];
let failed = 0;
for (const [label, passed] of checks) {
  process.stdout.write((passed ? 'PASS ' : 'FAIL ') + label + String.fromCharCode(10));
  if (!passed) failed++;
}
if (failed) process.exit(1);
process.stdout.write(String.fromCharCode(10) + checks.length + '/'+checks.length+' design token sync guard checks passed.' + String.fromCharCode(10));
