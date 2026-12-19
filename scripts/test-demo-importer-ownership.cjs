const fs = require('node:fs');
const path = require('node:path');
const root = path.join(__dirname, '..');
const themeFunctions = fs.readFileSync(path.join(root, 'wordpress-theme/functions.php'), 'utf8');
const companionBootstrap = fs.readFileSync(path.join(root, 'sedrazavi-companion/sedrazavi-companion.php'), 'utf8');
const checks = [
  ['theme does not load a duplicate demo importer class', !themeFunctions.includes("'inc/class-demo-importer.php'")],
  ['Companion plugin owns the canonical demo importer module', companionBootstrap.includes("'includes/class-demo-importer.php'")],
  ['Companion bootstrap initializes the canonical importer', companionBootstrap.includes("'SedRazavi_Demo_Importer'")],
];
let failed = 0;
for (const [label, passed] of checks) {
  process.stdout.write((passed ? 'PASS ' : 'FAIL ') + label + String.fromCharCode(10));
  if (!passed) failed++;
}
if (failed) process.exit(1);
process.stdout.write(String.fromCharCode(10) + checks.length + '/' + checks.length + ' demo importer ownership checks passed.' + String.fromCharCode(10));
