import { LightPaletteColors, DarkPaletteColors, ThemePalettePreset, THEME_PALETTES } from '../data/themePalettes';

type AccessibleButtonPalette = { start: string; end: string; text: string };

function hexRgb(hex: string): [number, number, number] {
  const value = hex.replace('#', '');
  return [0, 2, 4].map((offset) => parseInt(value.slice(offset, offset + 2), 16)) as [number, number, number];
}

function relativeLuminance(hex: string): number {
  const channels = hexRgb(hex).map((value) => value / 255).map((value) =>
    value <= 0.04045 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4)
  );
  return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
}

function contrastRatio(foreground: string, background: string): number {
  const a = relativeLuminance(foreground);
  const b = relativeLuminance(background);
  return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
}

function blendHex(hex: string, target: number, amount: number): string {
  const channels = hexRgb(hex).map((value) => Math.round(value + (target - value) * amount));
  return '#' + channels.map((value) => value.toString(16).padStart(2, '0')).join('').toUpperCase();
}

function accessibleButtonPalette(colors: string[]): AccessibleButtonPalette {
  const candidates = ['#000000', '#FFFFFF'];
  const score = (foreground: string) => Math.min(...colors.map((color) => contrastRatio(foreground, color)));
  const text = score('#000000') >= score('#FFFFFF') ? '#000000' : '#FFFFFF';
  const target = text === '#000000' ? 0 : 255;

  const adjust = (color: string) => {
    if (contrastRatio(text, color) >= 4.5) return color;
    let low = 0;
    let high = 1;
    for (let i = 0; i < 24; i++) {
      const middle = (low + high) / 2;
      const candidate = blendHex(color, target, middle);
      if (contrastRatio(text, candidate) >= 4.5) high = middle;
      else low = middle;
    }
    return blendHex(color, target, high);
  };

  const start = adjust(colors[0]);
  const end = adjust(colors[1] || colors[0]);
  return { start, end, text };
}

function accessibleAccentText(accent: string, backgrounds: string[], fallback: string): string {
  return backgrounds.every((background) => contrastRatio(accent, background) >= 4.5)
    ? accent
    : fallback;
}

export function generatePaletteCss(light: LightPaletteColors, dark: DarkPaletteColors): string {
  const lightButton = accessibleButtonPalette([light.goldPrimary, light.goldSecondary]);
  const darkButton = accessibleButtonPalette([dark.goldPrimary, dark.goldPrimary]);
  const lightGoldText = accessibleAccentText(light.goldPrimary, [light.bg], light.text);
  const darkGoldText = accessibleAccentText(dark.goldPrimary, [dark.bg, dark.cardBg], dark.text);

  return `
:root {
  --color-gold: ${light.goldPrimary};
  --color-gold-light: ${light.goldSecondary};
  --color-gold-dark: ${light.goldSecondary};
  --color-navy: ${light.text};
  --color-gray-bg: ${light.bg};

  --sr-bg-light: ${light.bg};
  --sr-text-light: ${light.text};
  --sr-gold-primary: ${light.goldPrimary};
  --sr-gold-secondary: ${light.goldSecondary};
  --sr-border-light: ${light.border};
  --sr-primary-accent: ${light.goldPrimary};
  --sr-gold-text: ${lightGoldText};
  --sr-button-bg-start: ${lightButton.start};
  --sr-button-bg-end: ${lightButton.end};
  --sr-button-text: ${lightButton.text};

  /* Elementor Global Colors Synchronization (Elementor 3.x System Colors) */
  --e-global-color-primary: ${light.goldPrimary};
  --e-global-color-secondary: ${light.goldSecondary};
  --e-global-color-text: ${light.text};
  --e-global-color-accent: ${light.goldPrimary};
  --e-global-color-sr_gold_main: ${light.goldPrimary};
  --e-global-color-sr_gold_secondary: ${light.goldSecondary};
  --e-global-color-sr_court_navy: ${light.text};
  --e-global-color-sr_canvas_bg: ${light.bg};
}

[data-theme="dark"], .dark {
  --color-gold: ${dark.goldPrimary};
  --color-gold-light: ${dark.goldGlow};
  --color-navy: ${dark.bg};
  --color-navy-light: ${dark.cardBg};
  --color-gray-bg: ${dark.bg};

  --sr-bg-dark: ${dark.bg};
  --sr-text-dark: ${dark.text};
  --sr-card-bg: ${dark.cardBg};
  --sr-gold-primary: ${dark.goldPrimary};
  --sr-gold-glow: ${dark.goldGlow};
  --sr-primary-accent: ${dark.goldPrimary};
  --sr-gold-text: ${darkGoldText};
  --sr-gold-secondary: ${dark.goldPrimary};
  --sr-button-bg-start: ${darkButton.start};
  --sr-button-bg-end: ${darkButton.end};
  --sr-button-text: ${darkButton.text};

  /* Elementor Dark Mode Global Colors Synchronization */
  --e-global-color-primary: ${dark.goldPrimary};
  --e-global-color-secondary: ${dark.goldGlow};
  --e-global-color-text: ${dark.text};
  --e-global-color-accent: ${dark.goldGlow};
  --e-global-color-sr_gold_main: ${dark.goldPrimary};
  --e-global-color-sr_gold_secondary: ${dark.goldGlow};
  --e-global-color-sr_court_navy: ${dark.cardBg};
  --e-global-color-sr_canvas_bg: ${dark.bg};
}

/* Dynamic Live Override: Icons, Badges, Borders and Accents inherit the active backend palette */
.text-\\[\\#D4AF37\\],
.text-gold,
[data-theme-icon="accent"] {
  color: var(--sr-gold-text, var(--sr-gold-primary, #D4AF37)) !important;
}

.border-\\[\\#D4AF37\\],
.border-gold {
  border-color: var(--sr-gold-primary, #D4AF37) !important;
}

.bg-\\[\\#D4AF37\\],
.bg-gold {
  background-color: var(--sr-gold-primary, #D4AF37) !important;
}

.border-\\[\\#D4AF37\\]\\/20 {
  border-color: color-mix(in srgb, var(--sr-gold-primary, #D4AF37) 20%, transparent) !important;
}

.border-\\[\\#D4AF37\\]\\/30 {
  border-color: color-mix(in srgb, var(--sr-gold-primary, #D4AF37) 30%, transparent) !important;
}

.border-\\[\\#D4AF37\\]\\/40 {
  border-color: color-mix(in srgb, var(--sr-gold-primary, #D4AF37) 40%, transparent) !important;
}

.border-\\[\\#D4AF37\\]\\/60 {
  border-color: color-mix(in srgb, var(--sr-gold-primary, #D4AF37) 60%, transparent) !important;
}

.bg-\\[\\#D4AF37\\]\\/10 {
  background-color: color-mix(in srgb, var(--sr-gold-primary, #D4AF37) 10%, transparent) !important;
}

.bg-\\[\\#D4AF37\\]\\/20 {
  background-color: color-mix(in srgb, var(--sr-gold-primary, #D4AF37) 20%, transparent) !important;
}

.btn-gold {
  background: linear-gradient(135deg, var(--sr-button-bg-start, var(--sr-gold-primary, #D4AF37)) 0%, var(--sr-button-bg-end, var(--sr-gold-secondary, #B8960F)) 100%) !important;
  color: var(--sr-button-text, #FFFFFF) !important;
}

.gold-gradient-text,
[data-theme="dark"] .gold-gradient-text,
.dark .gold-gradient-text {
  background: none !important;
  color: var(--sr-gold-text, var(--sr-gold-primary, #D4AF37)) !important;
  -webkit-text-fill-color: currentColor !important;
  filter: none !important;
}

/* High Contrast Touch Ergonomics (WCAG 2.1 AA) */
button, select, input, a {
  touch-action: manipulation;
}

/* Elementor Direct Widget Selectors Synchronization */
.elementor-element .elementor-icon,
.elementor-widget-icon .elementor-icon,
.elementor-icon-box-icon .elementor-icon,
.elementor-view-stacked .elementor-icon {
  fill: var(--sr-gold-primary, #D4AF37) !important;
  color: var(--sr-gold-primary, #D4AF37) !important;
}

.elementor-button,
.elementor-button.elementor-size-md {
  background: linear-gradient(135deg, var(--sr-button-bg-start, var(--sr-gold-primary, #D4AF37)) 0%, var(--sr-button-bg-end, var(--sr-gold-secondary, #B8960F)) 100%) !important;
  border-color: var(--sr-gold-primary, #D4AF37) !important;
  color: var(--sr-button-text, #FFFFFF) !important;
}

.elementor-divider-separator {
  border-color: var(--sr-gold-primary, #D4AF37) !important;
}
`;
}

export function applyPaletteToDom(light: LightPaletteColors, dark: DarkPaletteColors) {
  if (typeof document === 'undefined') return;

  let styleTag = document.getElementById('sr-active-theme-palette') as HTMLStyleElement | null;
  if (!styleTag) {
    styleTag = document.createElement('style');
    styleTag.id = 'sr-active-theme-palette';
    document.head.appendChild(styleTag);
  }

  styleTag.textContent = generatePaletteCss(light, dark);
}

export function getPaletteById(id: string): ThemePalettePreset | undefined {
  return THEME_PALETTES.find((p) => p.id === id);
}

/**
 * Generates Elementor Kit JSON schema for direct import into Elementor Global Settings
 */
export function generateElementorKitSettings(light: LightPaletteColors, dark: DarkPaletteColors) {
  return {
    system_colors: [
      { _id: 'primary', title: 'رنگ اصلی تم (Primary)', color: light.goldPrimary },
      { _id: 'secondary', title: 'رنگ ثانویه لوکس (Secondary)', color: light.goldSecondary },
      { _id: 'text', title: 'رنگ متون و عناوین (Text)', color: light.text },
      { _id: 'accent', title: 'رنگ آکسان و نشانه‌ها (Accent)', color: light.goldPrimary },
    ],
    custom_colors: [
      { _id: 'sr_canvas_bg', title: 'پس‌زمینه بوم حقوقی', color: light.bg },
      { _id: 'sr_border_subtle', title: 'کادر و خطوط جداکننده', color: light.border },
      { _id: 'sr_dark_primary', title: 'رنگ طلایی حالت شب', color: dark.goldPrimary },
      { _id: 'sr_dark_bg', title: 'پس‌زمینه شب دیوان عالی', color: dark.bg },
    ],
  };
}

/**
 * Generates WordPress PHP code snippet to hook into Elementor Kit update automatically
 */
export function generateElementorPhpSyncSnippet(palette: ThemePalettePreset): string {
  return `<?php
/**
 * SedRazavi Law Firm - Auto-Sync Theme Palette to Elementor Global Colors
 * Triggered automatically on backend theme palette switch.
 */
add_action('sedrazavi_after_palette_update', function($palette_id) {
    if (!did_action('elementor/loaded')) return;

    $kit_id = get_option('elementor_active_kit');
    if (!$kit_id) return;

    $page_settings = get_post_meta($kit_id, '_elementor_page_settings', true);
    if (!is_array($page_settings)) $page_settings = [];

    // Map theme palette to Elementor System Colors
    $page_settings['system_colors'] = [
        ['_id' => 'primary',   'title' => 'رنگ اصلی حقوقی', 'color' => '${palette.lightColors.goldPrimary}'],
        ['_id' => 'secondary', 'title' => 'رنگ ثانویه لوکس', 'color' => '${palette.lightColors.goldSecondary}'],
        ['_id' => 'text',      'title' => 'متون حقوقی',      'color' => '${palette.lightColors.text}'],
        ['_id' => 'accent',    'title' => 'آکسان و نشانه‌ها', 'color' => '${palette.lightColors.goldPrimary}'],
    ];

    // Update Elementor Kit Meta
    update_post_meta($kit_id, '_elementor_page_settings', $page_settings);

    // Regenerate Elementor CSS cache files
    \\Elementor\\Plugin::$instance->files_manager->clear_cache();
});
`;
}
