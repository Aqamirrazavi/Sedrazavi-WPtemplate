'use strict';
/** Validate all 66 designer palettes against semantic text and button-label contrast. */
const fs = require('node:fs');
const assert = require('node:assert/strict');
const css = fs.readFileSync('sedrazavi-designer-theme/assets/css/palettes.css', 'utf8');
function luminance(hex) {
  const value = hex.replace('#', '');
  const channels = [0, 2, 4].map((offset) => parseInt(value.slice(offset, offset + 2), 16) / 255);
  const linear = channels.map((channel) => channel <= 0.04045 ? channel / 12.92 : Math.pow((channel + 0.055) / 1.055, 2.4));
  return 0.2126 * linear[0] + 0.7152 * linear[1] + 0.0722 * linear[2];
}
function ratio(a, b) {
  const x = luminance(a), y = luminance(b);
  return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05);
}
const rules = [...css.matchAll(/\[data-palette="([^"]+)"\][^{]*\{([^}]+)\}/g)];
assert.equal(rules.length, 66, 'all 66 named palettes must be present');
const failures = [];
for (const [, id, body] of rules) {
  const values = {};
  for (const [, key, value] of body.matchAll(/--sr-([\w-]+):\s*(#[0-9a-f]{6})/gi)) values[key] = value;
  const surfaces = [values.bg, values.surface, values['surface-2']].filter(Boolean);
  for (const [token, label] of [['primary-text', 'primary'], ['accent-text', 'accent'], ['muted-text', 'muted']]) {
    const color = values[token];
    if (!color || surfaces.some((surface) => ratio(color, surface) < 4.5)) failures.push(id + ': ' + label + ' text contrast');
  }
  if (!values['primary-contrast'] || ratio(values['primary-contrast'], values.primary) < 4.5) failures.push(id + ': primary button label contrast');
}
assert.deepEqual(failures, [], failures.join('\n'));
console.log('Designer palette contrast: PASS — 66/66 palettes have AA semantic text and button-label pairs.');
