---
name: sedrazavi-performance
description: Keep SedRazavi WordPress, Elementor widgets, assets and motion fast on modest devices and constrained hosting.
---
# SedRazavi Performance

## Mission
Keep the Bold Cyber Motion experience smooth without heavy dependencies or expensive infrastructure.

## Rules
- Prefer CSS transforms/opacity and lightweight SVG over large animation libraries.
- Avoid autoplay video, excessive blur/backdrop-filter, large particle fields and continuous scroll animation.
- Load scripts/styles only on pages and widgets that need them.
- Use responsive images, modern formats where supported, explicit dimensions and lazy loading below the fold.
- Avoid duplicate libraries and unnecessary frontend dependencies.
- Keep fonts limited and use local/self-hosted assets where licensing permits.
- Make all core content usable if animation scripts fail.

## Measurement
Record baseline and after-change measurements on the same environment. Check page weight, request count, image sizes, layout shift, interaction responsiveness and real-device behavior where available. Do not invent Lighthouse scores or performance results.

## Workflow
Inspect current plugin/theme assets, define budgets, optimize the heaviest bottleneck first, then regression-test all key templates and responsive states.

## Quality gate
No unnecessary global scripts, no large decorative assets without justification, no hidden content dependency on JS, and measurable improvement or documented trade-off.
