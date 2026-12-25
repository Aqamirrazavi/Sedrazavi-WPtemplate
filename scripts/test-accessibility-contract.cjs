const fs = require('node:fs');
const assert = require('node:assert/strict');

const tokens = JSON.parse(fs.readFileSync('elementor-addon-suite/assets/tokens.json', 'utf8'));
const pluginCss = fs.readFileSync('elementor-addon-suite/assets/css/variables.css', 'utf8');
const themeCss = fs.readFileSync('sedrazavi-designer-theme/style.css', 'utf8');
const header = fs.readFileSync('sedrazavi-designer-theme/header.php', 'utf8');
const footer = fs.readFileSync('sedrazavi-designer-theme/footer.php', 'utf8');
const interactions = fs.readFileSync('sedrazavi-designer-theme/assets/js/main.js', 'utf8');
const landing = fs.readFileSync('sedrazavi-designer-theme/front-page.php', 'utf8');
const verticalGenerator = fs.readFileSync('scripts/convert-to-standalone-themes.cjs', 'utf8');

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
  ['header controls are wired to the actual interaction IDs', interactions.includes("getElementById('sr-theme-toggle')") && interactions.includes("getElementById('sr-palette-trigger')") && interactions.includes("getElementById('sr-mobile-menu-btn')")],
  ['mobile drawer exposes expanded state, inert state, Escape and focus wrapping', header.includes('aria-controls="sr-mobile-drawer"') && interactions.includes("setAttribute('inert', '')") && interactions.includes("e.key === 'Escape'") && interactions.includes('focusable[focusable.length - 1].focus()')],
  ['palette popover supports hidden state and accessible expanded state', header.includes('aria-controls="sr-palette-menu"') && interactions.includes("setAttribute('aria-expanded', 'true')")],
  ['consultation dialog has modal naming and focus management', footer.includes('aria-modal="true"') && footer.includes('aria-labelledby="sr-consultation-title"') && interactions.includes('const closeModal = () =>')],
  ['lead form feedback is announced and does not fabricate tracking codes', footer.includes('role="status" aria-live="polite"') && !interactions.includes("'SR-' + Math.floor(10000") && interactions.includes('response.ok')],
  ['theme respects reduced motion and opt-in audio only', interactions.includes("prefers-reduced-motion: reduce") && interactions.includes('let soundEnabled = false')],
  ['landing page no longer publishes placeholder conversion or Lighthouse claims', !landing.includes('+۱۲۰') && !landing.includes('۹۹.۸٪') && !landing.includes('۹۸') && !landing.includes('۲ اسلات خالی')],
  ['vertical theme generator emits locale direction, skip-link focus, reduced-motion and control target rules', verticalGenerator.includes('<html <?php language_attributes(); ?>>') && verticalGenerator.includes('.sr-skip-link:focus') && verticalGenerator.includes('prefers-reduced-motion: reduce') && verticalGenerator.includes('min-height: 44px')],
];

for (const [label, passed] of checks) {
  process.stdout.write((passed ? 'PASS ' : 'FAIL ') + label + '\n');
  assert.ok(passed, label);
}
process.stdout.write('\n' + checks.length + '/' + checks.length + ' accessibility contract checks passed.\n');
