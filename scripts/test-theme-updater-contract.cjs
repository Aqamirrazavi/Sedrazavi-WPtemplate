const fs = require('node:fs');
const path = require('node:path');
const sourcePath = path.join(__dirname, '..', 'wordpress-theme', 'inc', 'class-sedrazavi-updater.php');
const source = fs.readFileSync(sourcePath, 'utf8');

const checks = [
  ['theme popup callback is implemented', /public function theme_popup_information\\s*\\(/.test(source)],
  ['theme popup callback is registered', /add_filter\\(['"]themes_api['"],\\s*array\\(\\$this,\\s*['"]theme_popup_information['"]\\)/.test(source)],
  ['theme slug matches packaged theme directory', /private \\$theme_slug = ['"]sedrazavi-theme['"]/.test(source)],
  ['updater targets the canonical repository', /private \\$github_username = ['"]Aqamirrazavi['"]/.test(source) && /private \\$github_repo = ['"]Sedrazavi-WPtemplate['"]/.test(source)],
  ['theme-information action is scoped to this slug', /'theme_information' !== \\$action/.test(source) && /\\$this->theme_slug !== \\$args->slug/.test(source)],
  ['release metadata is validated before use', /is_wp_error\\(\\$response\\)/.test(source) && /json_decode\\(wp_remote_retrieve_body\\(\\$response\\)\\)/.test(source)],
  ['unsafe custom post-install hook is absent', !/add_filter\\(['"]upgrader_post_install['"]/.test(source)],
];

let failed = 0;
for (const [label, passed] of checks) {
  process.stdout.write((passed ? 'PASS' : 'FAIL') + ' ' + label + '\\n');
  if (!passed) failed++;
}
if (failed) process.exit(1);
process.stdout.write(\\`\\n\\${checks.length}/\\${checks.length} updater contract checks passed.\\n\\`);
