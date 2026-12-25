const fs = require('node:fs');
const assert = require('node:assert/strict');

const tokens = JSON.parse(fs.readFileSync('elementor-addon-suite/assets/tokens.json', 'utf8'));
const pluginCss = fs.readFileSync('elementor-addon-suite/assets/css/variables.css', 'utf8');
const themeCss = fs.readFileSync('sedrazavi-designer-theme/style.css', 'utf8');
const header = fs.readFileSync('sedrazavi-designer-theme/header.php', 'utf8');

const checks = [
  ['design tokens define WCAG contrast and target-size baselines', tokens.accessibility?.contrast?.normal_text === '4.5:1' && tokens.accessibility?.preferred_target_size_css_px === 44],
  ['design tokens define semantic focus, motion and layer scales', tokens.motion?.respect_reduced_motion === true && tokens.layers?.modal === 900],
  ['Elementor suite provides visible keyboard focus styles', pluginCss.includes(':focus-visible') && pluginCss.includes('--uas-focus-color')],
  ['Elementor suite respects reduced motion', pluginCss.includes('prefers-reduced-motion: reduce')],
  ['Elementor suite provides 44px primary control targets', pluginCss.includes('min-height: 44px')],
  ['designer theme no longer hardcodes RTL on body', !/body\s*\{[^}]*direction:\s*rtl/s.test(themeCss)],
  ['designer theme uses logical text alignment', /body\s*\{[^}]*text-align:\s*start/s.test(themeCss)],
  ['designer theme provides keyboard focus and skip-link visibility', themeCss.includes('.skip-link:focus') && themeCss.includes(':focus-visible')],
  ['designer theme supports reduced motion', themeCss.includes('prefers-reduced-motion: reduce')],
  ['designer theme enlarges icon and form control targets', themeCss.includes('.sr-icon-btn') && themeCss.includes('min-height: 44px')],
  ['HTML direction comes from WordPress locale attributes only once', header.includes('<html <?php language_attributes(); ?>') && !header.includes('?> dir="<?php echo is_rtl()')],
  ['responsive small-screen layout rules are present', themeCss.includes('@media (max-width: 480px)') && themeCss.includes('overflow-wrap: anywhere')],
];

for (const [label, passed] of checks) {
  process.stdout.write((passed ? 'PASS ' : 'FAIL ') + label + '\n');
  assert.ok(passed, label);
}
process.stdout.write('\n' + checks.length + '/' + checks.length + ' accessibility contract checks passed.\n');
