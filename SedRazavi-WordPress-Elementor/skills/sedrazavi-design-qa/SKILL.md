---
name: sedrazavi-design-qa
description: Audit SedRazavi screens and WordPress output for visual consistency, responsiveness, accessibility and interaction quality.
---
# SedRazavi Design QA

## Mission
Catch visual and functional regressions before a design or build is handed off.

## Review matrix
- Viewports: 360, 390, 768, 1024, 1280, 1440, 1920 px.
- Directions: RTL and LTR.
- Themes: light and dark.
- States: default, hover, focus, active, disabled, loading, empty, error and success.
- Inputs: mouse, keyboard and touch.
- Motion: normal and prefers-reduced-motion; JS-disabled fallback.
- Content: short/long Persian and English strings, missing imagery and variable card counts.

## Accessibility
Check semantic headings, keyboard order, visible focus, labels, contrast, target sizes, menu focus management, alt text and reduced motion. Aim for WCAG 2.2 AA.

## Visual checks
Look for clipping, overlap, inconsistent spacing, broken grid, incorrect icon scale, excessive glow, weak hierarchy and inconsistent card behavior.

## Reporting
Classify findings as Blocker, High, Medium or Low. Include exact screen/component, reproduction steps, expected vs actual, evidence and suggested fix. Never claim a test passed unless it was actually run.

## Quality gate
No unresolved blocker/high issue in core journeys; test evidence is recorded; exceptions are explicit.
