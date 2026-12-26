# Elementor-first compatibility hardening

## Scope
This change strengthens the standalone Universal Elementor Addon Suite (UAS) integration without making Elementor a dependency of the theme or WordPress content.

## Included
- A centralized compatibility layer with a stable environment report for PHP, WordPress, Elementor, Elementor Pro, widget registration API, and Theme Builder availability.
- Actionable admin-only version notices.
- A scoped frontend compatibility stylesheet registered as an Elementor style dependency.
- Editor-only stylesheet loaded through Elementor's editor style hook.
- No global Elementor application-chrome overrides and no frontend CDN dependencies.

## Compatibility contract
- Elementor is optional. The suite's independent WordPress/Gutenberg functionality remains available without it.
- Widgets are registered through Elementor's `elementor/widgets/register` hook.
- Elementor Pro is detected separately; Pro-only features must be hidden or gracefully unavailable when Pro is not active.
- Theme Builder locations and Pro template features must never be assumed to exist in core Elementor.
- Widget styles must remain scoped to their widget wrapper and support RTL, LTR, responsive breakpoints, keyboard focus, and reduced motion.

## Required release checks
1. Run PHP syntax checks on every changed PHP file.
2. Test current supported WordPress + Elementor core with Elementor Pro absent.
3. Test Elementor Pro enabled, including Theme Builder locations and WooCommerce templates.
4. Test editor preview and frontend rendering at desktop/tablet/mobile widths.
5. Test RTL and LTR, Flexbox Containers and legacy Sections/Columns.
6. Verify no PHP notices, duplicate widget IDs, console errors, or missing asset handles.
7. Test a page using only Gutenberg and a page using only the theme with Elementor deactivated.

The connector environment permits repository edits and source inspection but does not provide a running WordPress/Elementor installation; runtime checks are not claimed as passed.
