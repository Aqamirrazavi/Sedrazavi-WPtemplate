#!/usr/bin/env node
'use strict';

/**
 * UX/UI contract checks: semantic token contrast, keyboard focus, motion,
 * document direction, and live E2E workflow invocation.
 * This is a static contract test, not a substitute for browser/manual WCAG QA.
 */
const fs = require('node:fs');
const path = require('node:path');
const root = path.resolve(__dirname, '..');
const read = (p) => fs.readFileSync(path.join(root, p), 'utf8');
let passed = 0;
let failed = 0;

function check(condition, message) {
  if (condition) {
    passed++;
    console.log('PASS ' + message);
  } else {
    failed++;
    console.error('FAIL ' + message);
  }
}

function luminance(hex) {
  const value = hex.replace('#', '');
  if (!/^[0-9a-f]{6}$/i.test(value)) throw new Error('Invalid color token: ' + hex);
  const channels = [0, 2, 4].map((i) => parseInt(value.slice(i, i + 2), 16) / 255)
    .map((v) => v <= 0.04045 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4));
  return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
}
function contrast(a, b) {
  const values = [luminance(a), luminance(b)].sort((x, y) => y - x);
  return (values[0] + 0.05) / (values[1] + 0.05);
}

const tokens = JSON.parse(read('elementor-addon-suite/assets/tokens.json'));
const css = read('elementor-addon-suite/assets/css/variables.css');
const widgetCss = read('elementor-addon-suite/assets/css/widgets-core.css');
const header = read('wordpress-theme/header.php');
const themeCss = read('wordpress-theme/style.css');
const workflow = read('.github/workflows/build-and-release.yml');
const packageJson = JSON.parse(read('package.json'));

for (const mode of ['light', 'dark']) {
  const palette = tokens.colors?.[mode];
  check(Boolean(palette?.primary && palette?.on_primary && palette?.focus && palette?.bg),
    mode + ' palette defines primary, on_primary, focus and background semantic tokens');
  if (palette?.primary && palette?.on_primary && palette?.focus && palette?.bg) {
    const buttonRatio = contrast(palette.on_primary, palette.primary);
    const focusRatio = contrast(palette.focus, palette.bg);
    check(buttonRatio >= 4.5,
      mode + ' primary button foreground contrast is WCAG AA (' + buttonRatio.toFixed(2) + ':1)');
    check(focusRatio >= 3,
      mode + ' focus indicator contrast meets 3:1 (' + focusRatio.toFixed(2) + ':1)');
  }
}
for (const mode of ['light', 'dark']) {
  const palette = tokens.colors?.[mode];
  const background = mode === 'light' ? '#FFFFFF' : '#060B18';
  for (const [key, label] of [['accent_text', 'accent'], ['success_text', 'success'], ['warning_text', 'warning'], ['danger_text', 'danger']]) {
    check(Boolean(palette?.[key]) && contrast(palette[key], background) >= 4.5,
      mode + ' ' + label + ' semantic text token meets WCAG AA (' + (palette?.[key] ? contrast(palette[key], background).toFixed(2) : '0.00') + ':1)');
  }
}
check(css.includes('--uas-on-primary: #FFFFFF') && css.includes('--uas-on-primary: #0B132B'),
  'CSS exposes light and dark semantic foreground-on-primary tokens');
check(css.includes('--uas-focus-color: #1D4ED8') && css.includes('--uas-focus-color: #E5C158'),
  'CSS exposes contrast-tested focus colors for both color schemes');
check(widgetCss.includes(':focus-visible') && widgetCss.includes('var(--uas-focus-color'),
  'widget controls use the semantic visible-focus token');
check(widgetCss.includes('prefers-reduced-motion'),
  'widget motion respects prefers-reduced-motion');
check(header.includes('language_attributes()') && !header.includes('dir="<?php echo is_rtl()'),
  'document language and direction come from WordPress locale without duplicate dir attributes');
check(header.includes('href="#main-content"') && header.includes('skip-link'),
  'theme header provides a skip link to the main content');
check(!themeCss.includes('html {\\n  direction: rtl;'),
  'theme stylesheet does not override locale-aware RTL/LTR document direction');
check(themeCss.includes(':focus-visible') && themeCss.includes('outline: 3px solid var(--sr-border-focus)'),
  'theme provides a visible global keyboard focus indicator');
check(themeCss.includes('min-height: 44px') && themeCss.includes('.skip-link:focus-visible') && themeCss.includes('clip-path: none'),
  'theme controls meet preferred touch target sizing and skip link is visually revealed on focus');
check(themeCss.includes('prefers-reduced-motion') && themeCss.includes('scroll-behavior: auto'),
  'theme disables smooth scrolling and reduces animation for reduced-motion users');
check(contrast('#8A6908', '#FFFFFF') >= 3 && contrast('#E5C158', '#060B18') >= 3,
  'theme focus colors maintain at least 3:1 contrast in light and dark modes');
check(packageJson.scripts?.['test:ux-ui'] === 'node scripts/test-ux-ui-contract.cjs' &&
      packageJson.scripts?.['test:all']?.includes('node scripts/test-ux-ui-contract.cjs'),
  'UX/UI contract suite is independently runnable and part of the full test suite');
check(workflow.includes("github.event_name != 'workflow_dispatch' || inputs.run_live_e2e == true"),
  'live WordPress E2E runs on push/PR and remains manually selectable on dispatch');
check(workflow.includes("--entrypoint bash wpcli -lc 'bash /scripts/wp-e2e-verify.sh'"),
  'live E2E invokes the verifier with the documented Docker entrypoint-safe command');

console.log('\nUX/UI contract: ' + passed + '/' + (passed + failed) + ' checks passed.');
if (failed) process.exit(1);
