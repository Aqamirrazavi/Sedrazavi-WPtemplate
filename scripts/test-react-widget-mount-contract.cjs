const fs = require('node:fs');
const assert = require('node:assert/strict');

const mount = fs.readFileSync('assets/js/sedrazavi-react-mount.js', 'utf8');
const theme = fs.readFileSync('wordpress-theme/functions.php', 'utf8');
const widgetFiles = [
  'elementor-addon-suite/includes/widgets/class-widget-case-timeline.php',
  'elementor-addon-suite/includes/widgets/class-widget-email-otp.php',
  'elementor-addon-suite/includes/widgets/class-widget-firm-milestones.php',
  'elementor-addon-suite/includes/widgets/class-widget-radar-chart.php',
  'elementor-addon-suite/includes/widgets/class-widget-spotplayer-course.php',
];

for (const selector of ['.sedrazavi-react-root', '.uas-react-root', '.uas-widget-root']) {
  assert.ok(mount.includes(selector), `React mount engine must support ${selector}`);
}

assert.ok(theme.includes("get_post_meta($post->ID, '_elementor_data', true)"), 'Theme must inspect Elementor document data');
for (const widgetType of ['uas_case_timeline', 'uas_email_otp', 'uas_firm_milestones', 'uas_radar_chart', 'uas_spotplayer_course']) {
  assert.ok(theme.includes(widgetType), `Theme must conditionally enqueue React assets for ${widgetType}`);
}

for (const file of widgetFiles) {
  const source = fs.readFileSync(file, 'utf8');
  assert.ok(/class="(?:uas-react-root|uas-widget-root)\b/.test(source), `${file} must emit a supported React mount root`);
  assert.ok(source.includes('data-component='), `${file} must identify its registered React component`);
}

console.log('PASS: React widget roots, Elementor metadata detection, and mount runtime stay in sync.');
