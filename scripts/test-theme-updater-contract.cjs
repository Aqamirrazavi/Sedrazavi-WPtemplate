const fs = require('node:fs');
const path = require('node:path');
const sourcePath = path.join(__dirname, '..', 'wordpress-theme', 'inc', 'class-sedrazavi-updater.php');
const source = fs.readFileSync(sourcePath, 'utf8');

const checks = [
  ['theme popup callback is implemented', source.includes('public function theme_popup_information(')],
  ['theme popup callback is registered', source.includes("add_filter('themes_api', array($this, 'theme_popup_information'), 10, 3);")],
  ['theme slug matches packaged theme directory', source.includes("private $theme_slug = 'sedrazavi-theme';")],
  ['updater targets the canonical repository', source.includes("private $github_username = 'Aqamirrazavi';") && source.includes("private $github_repo = 'Sedrazavi-WPtemplate';")],
  ['theme-information action is scoped to this slug', source.includes("'theme_information' !== $action") && source.includes('$this->theme_slug !== $args->slug')],
  ['release metadata is validated before use', source.includes('is_wp_error($response)') && source.includes('json_decode(wp_remote_retrieve_body($response))')],
  ['only the dedicated theme ZIP may be offered as an update', source.includes("'sedrazavi-theme.zip' === $asset->name") && !source.includes('$remote_data->zipball_url') && !source.includes('$release->zipball_url')],
  ['unsafe custom post-install hook is absent', !source.includes("add_filter('upgrader_post_install'")],
];

let failed = 0;
for (const [label, passed] of checks) {
  process.stdout.write((passed ? 'PASS' : 'FAIL') + ' ' + label + String.fromCharCode(10));
  if (!passed) failed++;
}
if (failed) process.exit(1);
process.stdout.write(String.fromCharCode(10) + `${checks.length}/${checks.length} updater contract checks passed.` + String.fromCharCode(10));
