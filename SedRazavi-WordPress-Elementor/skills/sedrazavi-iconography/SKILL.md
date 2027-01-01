---
name: sedrazavi-iconography
description: Create and maintain SedRazavi icon families, logo marks, SVG assets and animated icon behavior.
---
# SedRazavi Iconography

## Mission
Keep icons and marks consistent, legible and expressive across the WordPress site, Elementor widgets and admin Command Center.

## Visual rules
- Use one coherent outline/duotone family with consistent stroke, corner and optical weight.
- Core palette follows Cyber Navy/Cyan/Teal; no purple.
- Icons must remain legible at 16, 20, 24 and 32 px.
- Provide static and animated variants where motion adds feedback.
- Decorative icons must not compete with text or reduce contrast.

## Logo deliverables
- Replaceable logo slot supporting SVG/PNG and light/dark variants.
- Custom SedRazavi motion mark, static fallback, favicon and compact mark.
- Keep logo geometry and animation independent from site navigation.

## SVG safety
Sanitize SVG before WordPress use; reject scripts, event handlers, external references and unsafe embedded content. Prefer currentColor or controlled CSS variables for theme adaptation.

## Workflow
Inventory existing icons, define grid/stroke rules, create reusable assets, document names and usage, then test at actual UI sizes and on dark/light backgrounds.

## Quality gate
Consistent stroke and alignment, no blurry raster substitute for core icons, safe SVG, legible small sizes and reduced-motion fallback.
