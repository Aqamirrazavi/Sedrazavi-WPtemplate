'use strict';
/** UX/UI and accessibility quality contract. Static checks do not replace browser, assistive-technology or usability testing. */
const fs = require('node:fs');
const assert = require('node:assert/strict');
const read = (file) => fs.readFileSync(file, 'utf8');
const tokens = JSON.parse(read('elementor-addon-suite/assets/tokens.json'));
const blockTheme = JSON.parse(read('wordpress-theme/theme.json'));
const variables = read('elementor-addon-suite/assets/css/variables.css');
const coreCss = read('elementor-addon-suite/assets/css/widgets-core.css');
const lawThemeCss = read('wordpress-theme/style.css');
const designerCss = read('sedrazavi-designer-theme/assets/css/main.css');
const designerJs = read('sedrazavi-designer-theme/assets/js/main.js');
const designerHeader = read('sedrazavi-designer-theme/header.php');
const designerFooter = read('sedrazavi-designer-theme/footer.php');
const dashboard = read('sedrazavi-designer-theme/page-client-dashboard.php');
const frontPage = read('sedrazavi-designer-theme/front-page.php');
const footer = read('sedrazavi-designer-theme/footer.php');
const portfolio = read('sedrazavi-designer-theme/page-portfolio.php');
const services = read('sedrazavi-designer-theme/page-services.php');
const clientPortal = read('sedrazavi-companion/includes/class-dynamic-client-dashboard.php');
const clientPortalCss = read('sedrazavi-companion/assets/css/dynamic-client-dashboard.css');
function luminance(hex) {
  const value = hex.replace('#', '');
  const channels = [0, 2, 4].map((offset) => parseInt(value.slice(offset, offset + 2), 16) / 255);
  const linear = channels.map((channel) => channel <= 0.04045 ? channel / 12.92 : Math.pow((channel + 0.055) / 1.055, 2.4));
  return 0.2126 * linear[0] + 0.7152 * linear[1] + 0.0722 * linear[2];
}
function contrastRatio(foreground, background) {
  const a = luminance(foreground); const b = luminance(background);
  return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
}
assert.equal(tokens.accessibility.standard, 'WCAG 2.2 AA baseline');
assert.equal(tokens.accessibility.pointer_targets.minimum_px, 24);
assert.equal(tokens.accessibility.touch_target_comfort_px, 44);
assert.equal(tokens.components.control_min_height_px, 44);
assert.equal(tokens.accessibility.reflow_min_viewport_px, 320);
assert.equal(tokens.accessibility.error_summary_required, true);
assert.equal(tokens.accessibility.status_announcements, true);
for (const [mode, background] of [['light', '#FFFFFF'], ['dark', '#0F172A']]) {
  for (const [name, color] of Object.entries(tokens.accessibility.contrast_text_tokens[mode])) {
    const ratio = contrastRatio(color, background);
    assert.ok(ratio >= 4.5, mode + ' ' + name + ' text contrast is ' + ratio.toFixed(2) + ':1');
  }
}
for (const token of ['--uas-accent-text', '--uas-success-text', '--uas-warning-text', '--uas-danger-text']) assert.ok(variables.includes(token));
assert.ok(variables.includes('prefers-reduced-motion: reduce'));
assert.ok(variables.includes('forced-colors: active'));
assert.ok(variables.includes(':focus-visible'));
assert.ok(variables.includes('min-block-size: var(--uas-target-comfort)'));
assert.ok(coreCss.includes('min-block-size: 44px'));
assert.ok(lawThemeCss.includes('--sr-gold-text: #8A6908'));
assert.ok(lawThemeCss.includes('color: var(--sr-gold-text, var(--sr-gold-accent))'));
assert.ok(lawThemeCss.includes('prefers-reduced-motion: reduce'));
assert.ok(lawThemeCss.includes('forced-colors: active'));
assert.ok(lawThemeCss.includes('min-block-size: 44px'));
const blockPalette = blockTheme.settings.color.palette;
for (const slug of ['gold-text-accessible', 'success-text-accessible', 'warning-text-accessible', 'danger-text-accessible', 'muted-text-accessible']) {
  assert.ok(blockPalette.some((item) => item.slug === slug), 'Gutenberg exposes accessible semantic color: ' + slug);
}
for (const id of ['sr-theme-toggle', 'sr-palette-trigger', 'sr-palette-menu', 'sr-mobile-menu-btn', 'sr-mobile-drawer', 'sr-drawer-backdrop']) assert.ok(designerHeader.includes('id="' + id + '"'));
assert.ok(!designerHeader.includes('aria-controls="document"'));
assert.ok(designerFooter.includes('aria-labelledby="sr-consultation-title"'));
assert.ok(designerFooter.includes('aria-modal="true"'));
for (const selector of ["document.getElementById('sr-theme-toggle')", "document.getElementById('sr-palette-trigger')", "document.getElementById('sr-mobile-menu-btn')", "document.getElementById('sr-drawer-backdrop')"]) assert.ok(designerJs.includes(selector));
assert.ok(designerJs.includes('function storageGet(key, fallback)'));
assert.ok(designerJs.includes('function storageSet(key, value)'));
assert.equal(designerJs.split('localStorage.').length - 1, 2, 'storage is accessed only inside guarded helpers');
assert.ok(designerJs.includes("storageGet('sr_sound_enabled', '0') === '1'"));
assert.ok(designerJs.includes("mobileDrawer.addEventListener('keydown'"));
assert.ok(designerJs.includes("consultationModal.addEventListener('keydown'"));
assert.ok(designerJs.includes("event.key === 'Escape'"));
assert.ok(designerJs.includes("prefers-reduced-motion: reduce"));
assert.ok(designerJs.includes("modeToggleBtn.setAttribute('aria-pressed'"));
assert.ok(designerCss.includes('.sr-empty-state'));
assert.ok(designerCss.includes('sr-preloader-failsafe'));
assert.ok(designerCss.includes('prefers-reduced-motion: reduce'));
assert.ok(designerCss.includes('--sr-text-accent: #8A6908'));
assert.ok(designerCss.includes('min-block-size: 44px'));
assert.ok(dashboard.includes("shortcode_exists('sedrazavi_dynamic_portal')"));
assert.ok(dashboard.includes('[sedrazavi_dynamic_portal]'));
assert.ok(dashboard.includes('sr-empty-state'));
for (const fabricated of ['SR-92410', '۲ روز کاری دیگر', 'width: 75%', '۱۲۰ پروژه موفق']) assert.ok(!dashboard.includes(fabricated), 'dashboard excludes fabricated sample value: ' + fabricated);
for (const fabricated of ['+۱۲۰', '۹۹.۸٪', '۲ اسلات خالی', 'تحویل ۳ الی ۵ روزه', 'سرعت لود زیر ۱ ثانیه']) {
  assert.ok(!frontPage.includes(fabricated) && !footer.includes(fabricated), 'marketing pages exclude unverified claim: ' + fabricated);
}
assert.ok(portfolio.includes('نمونه‌های نمایشی'));
assert.ok(!portfolio.includes('نرخ تبدیل ۲۴٪') && !portfolio.includes('فروش ۱۲۰۰ نسخه'));
assert.ok(!services.includes('تحویل ۳ روز کاری') && !services.includes('تحویل ۵ الی ۷ روز کاری'));
assert.ok(clientPortal.includes("add_action('wp_enqueue_scripts', [$this, 'enqueue_assets'])"));
assert.ok(clientPortal.includes("assets/css/dynamic-client-dashboard.css"));
assert.ok(clientPortal.includes('sr-dynamic-portal-card'));
assert.ok(!clientPortal.includes('bg-slate-900'), 'client portal does not depend on Tailwind utilities from the active theme');
assert.ok(clientPortalCss.includes('.sr-dynamic-portal-grid'));
assert.ok(clientPortalCss.includes('min-height: 44px'));
assert.ok(clientPortalCss.includes('prefers-reduced-motion: reduce'));
assert.ok(clientPortalCss.includes('forced-colors: active'));
console.log('UX/UI quality contract: PASS');
console.log('Verified semantic contrast tokens, WCAG-oriented CSS, control wiring, guarded storage, keyboard interaction and real-data dashboard shell.');
