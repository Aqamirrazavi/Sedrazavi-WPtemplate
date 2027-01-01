---
name: sedrazavi-elementor
description: Translate SedRazavi design tokens and page patterns into editable WordPress and Elementor templates, widgets and theme integration.
---
# SedRazavi Elementor

## Mission
Turn approved designs into native, editable WordPress/Elementor structures without locking content into images or proprietary data formats.

## Architecture rules
- Keep SedRazavi Core plugin separate from the lightweight SedRazavi Starter theme.
- Content types and durable data belong in the plugin, not the theme.
- Elementor templates and widgets must expose meaningful controls and sensible defaults.
- Preserve compatibility with Elementor Free where practical; mark Pro-only features clearly and provide a fallback.
- Do not assume the installed Elementor, WordPress or PHP versions—inspect and record them first.

## Widget contract
For every custom widget document: purpose, controls, defaults, responsive controls, style controls, dynamic data, accessibility, dependencies, output markup and fallback.
Use semantic HTML, escaped output, sanitized input, capability checks and nonces where applicable.

## Motion implementation
Use CSS-first interactions where possible. Enqueue scripts only when needed. Respect prefers-reduced-motion and ensure content is visible without JS. Keep animation code scoped to the widget/component.

## Workflow
Inspect LocalWP and backup/clone; map Figma components to Elementor sections/widgets; implement one vertical slice; test editing, responsive, RTL/LTR, theme modes and front-end output before expanding.

## Quality gate
All important content remains editable; no unsafe output; no mandatory paid API; Elementor Free/Pro requirements are explicit; plugin/theme separation is respected.
