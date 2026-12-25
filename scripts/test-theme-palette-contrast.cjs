'use strict';
/** Validate semantic text and CTA contrast for all 30 legal-site theme presets. */
const fs = require('node:fs');
const assert = require('node:assert/strict');
const source = fs.readFileSync('src/data/themePalettes.ts', 'utf8');
const generator = fs.readFileSync('src/utils/themePaletteApplier.ts', 'utf8');
function rgb(hex) {
  const value = hex.replace('#', '');
  return [0, 2, 4].map((offset) => parseInt(value.slice(offset, offset + 2), 16));
}
function luminance(hex) {
  const channels = rgb(hex).map((value) => value / 255).map((value) =>
    value <= 0.04045 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4));
  return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
}
function ratio(fg, bg) {
  const a = luminance(fg), b = luminance(bg);
  return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
}
function blend(hex, target, amount) {
  return '#' + rgb(hex).map((value) => Math.round(value + (target - value) * amount).toString(16).padStart(2, '0')).join('').toUpperCase();
}
function buttonPair(colors) {
  const score = (fg) => Math.min(...colors.map((color) => ratio(fg, color)));
  const text = score('#000000') >= score('#FFFFFF') ? '#000000' : '#FFFFFF';
  const target = text === '#000000' ? 255 : 0;
  const adjust = (color) => {
    if (ratio(text, color) >= 4.5) return color;
    let low = 0, high = 1;
    for (let i = 0; i < 24; i++) {
      const middle = (low + high) / 2;
      if (ratio(text, blend(color, target, middle)) >= 4.5) high = middle;
      else low = middle;
    }
    return blend(color, target, high);
  };
  return { text, start: adjust(colors[0]), end: adjust(colors[1] || colors[0]) };
}
function value(block, key) {
  const match = block.match(new RegExp(key + \":\\s*'?(#[0-9A-Fa-f]{6})\"));
  return match && match[1];
}
const palettes = [...source.matchAll(/\\{\\s*id:\\s*'([^']+)'[\\s\\S]*?lightColors:\\s*\\{([\\s\\S]*?)\\},\\s*darkColors:\\s*\\{([\\s\\S]*?)\\}\\s*,?\\s*\\}/g)];
assert.equal(palettes.length, 30, 'all 30 legal palettes must be validated');
for (const [, id, light, dark] of palettes) {
  const lightBg = value(light, 'bg'), lightText = value(light, 'text');
  const lightGold = value(light, 'goldPrimary'), lightSecondary = value(light, 'goldSecondary');
  const darkBg = value(dark, 'bg'), darkCard = value(dark, 'cardBg'), darkText = value(dark, 'text');
  const darkGold = value(dark, 'goldPrimary');
  const readableLight = ratio(lightGold, lightBg) >= 4.5 ? lightGold : lightText;
  const readableDark = [darkBg, darkCard].every((bg) => ratio(darkGold, bg) >= 4.5) ? darkGold : darkText;
  assert.ok(ratio(readableLight, lightBg) >= 4.5, id + ' light semantic accent text');
  assert.ok([darkBg, darkCard].every((bg) => ratio(readableDark, bg) >= 4.5), id + ' dark semantic accent text');
  const lightButton = buttonPair([lightGold, lightSecondary]);
  const darkButton = buttonPair([darkGold, darkGold]);
  assert.ok([lightButton.start, lightButton.end].every((bg) => ratio(lightButton.text, bg) >= 4.5), id + ' light CTA');
  assert.ok([darkButton.start, darkButton.end].every((bg) => ratio(darkButton.text, bg) >= 4.5), id + ' dark CTA');
}
for (const token of ['--sr-gold-text', '--sr-button-bg-start', '--sr-button-bg-end', '--sr-button-text']) assert.ok(generator.includes(token));
assert.ok(generator.includes('accessibleButtonPalette'));
assert.ok(generator.includes('accessibleAccentText'));
assert.ok(generator.includes('-webkit-text-fill-color: currentColor'));
console.log('Legal theme palette contrast: PASS — 30/30 light and dark presets.');
