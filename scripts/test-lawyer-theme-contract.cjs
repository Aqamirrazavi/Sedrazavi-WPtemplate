import fs from 'node:fs';
import assert from 'node:assert/strict';

const root = new URL('../', import.meta.url);
const read = (path) => fs.readFileSync(new URL(path, root), 'utf8');
const theme = 'standalone-themes/sedrazavi-lawyer-theme/';

const functions = read(theme + 'functions.php');
const index = read(theme + 'index.php');
const frontPage = read(theme + 'front-page.php');
const singleService = read(theme + 'single-service.php');
const workflow = read('.github/workflows/lawyer-productization.yml');

assert.match(functions, /sedrazavi_lawyer_plugin_readiness/);
assert.match(functions, /current_user_can\('activate_plugins'\)/);
assert.match(functions, /wp_nonce_url\(/);
assert.match(functions, /sedrazavi-companion\/sedrazavi-companion\.php/);
assert.match(functions, /sedrazavi-addons\/sedrazavi-addons\.php/);
assert.doesNotMatch(functions, /activate_plugin\(/, 'theme must not activate plugins automatically');

assert.doesNotMatch(index, /template-home-corporate-pro/);
assert.match(frontPage, /post_type_exists\('service'\)/);
assert.match(frontPage, /'post_type'\s*=>\s*'service'/);
assert.doesNotMatch(frontPage, /sedrazavi_case/, 'homepage must never query private case records');
assert.match(singleService, /get_post_type_archive_link\('service'\)/);

for (const file of ['404.php', 'search.php', 'single-service.php', 'front-page.php', 'index.php']) {
  assert.ok(fs.existsSync(new URL(theme + file, root)), `missing legal theme template: ${file}`);
}
for (const file of ['404.php', 'search.php', 'single-service.php']) {
  assert.match(workflow, new RegExp(theme.replaceAll('/', '\\/') + file));
}

console.log('Lawyer theme contract checks passed.');
