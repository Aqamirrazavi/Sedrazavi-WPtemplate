const fs = require('node:fs');
const path = require('node:path');

const source = fs.readFileSync(path.join(__dirname, '..', 'sedrazavi-companion/includes/class-github-sync.php'), 'utf8');
const checks = [
  ['updater uses the real WordPress theme slug', source.includes("$theme_slug = 'sedrazavi-theme';")],
  ['updater fetches actual GitHub release metadata', source.includes('wp_remote_get(self::GITHUB_API_URL') && source.includes('json_decode(wp_remote_retrieve_body($response), true)')],
  ['updater validates HTTP and JSON failures', source.includes('is_wp_error($response)') && source.includes("empty($release['assets'])")],
  ['updater requires the dedicated theme ZIP asset', source.includes("'sedrazavi-theme.zip' === $asset['name']")],
  ['updater never falls back to the repository source archive', !source.includes('archive/refs/tags/') && !source.includes('zipball_url')],
  ['updater checks the installed theme version before offering an update', source.includes('version_compare($current_version, $remote_version, \'<\')')],
];
let failed = 0;
for (const [label, passed] of checks) {
  process.stdout.write((passed ? 'PASS ' : 'FAIL ') + label + String.fromCharCode(10));
  if (!passed) failed++;
}
if (failed) process.exit(1);
process.stdout.write(String.fromCharCode(10) + checks.length + '/' + checks.length + ' GitHub updater integrity checks passed.' + String.fromCharCode(10));
