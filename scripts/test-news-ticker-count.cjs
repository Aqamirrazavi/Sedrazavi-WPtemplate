const fs = require('node:fs');
const source = fs.readFileSync('elementor-addon-suite/includes/widgets/class-widget-news-ticker.php', 'utf8');
if (!source.includes('max(1, min(15, (int) $settings[\'posts_count\']))')) {
  process.stderr.write('FAIL: news ticker count must be integer-cast and clamped to the supported range.\\n');
  process.exit(1);
}
if (source.includes('absint(')) {
  process.stderr.write('FAIL: namespaced widget must not depend on absint() availability.\\n');
  process.exit(1);
}
process.stdout.write('PASS: news ticker count is clamped without a global WordPress helper dependency.\\n');
