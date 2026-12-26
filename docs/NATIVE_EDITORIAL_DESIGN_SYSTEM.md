# Native Editorial Design System

This change adds a theme-owned design layer and reusable Gutenberg patterns without introducing shortcode dependencies.

## What is included

- `inc/native-design-system.php`: conditionally enqueues the theme stylesheet on the frontend and in the block editor.
- `assets/css/native-design-system.css`: responsive layout primitives, editorial hero, bento service cards, trust metrics, FAQ and CTA styling. Uses logical CSS properties, visible keyboard focus, mobile breakpoints and reduced-motion handling.
- `patterns/pattern-native-hero.php`: native Group, Heading, Paragraph and Buttons blocks with a decorative CSS visual.
- `patterns/pattern-native-services-bento.php`: native Columns, Group, Heading and Paragraph blocks.
- `patterns/pattern-native-trust-strip.php`: native Columns and Paragraph blocks for proof points.
- `patterns/pattern-native-faq-cta.php`: editable native layout plus semantic HTML details/summary FAQ.

## Runtime contract

- Patterns are registered by the existing theme pattern loader in `functions.php`.
- The new stylesheet is loaded through a dedicated theme include and versioned by file modification time.
- The implementation does not require Elementor, a React bundle, a shortcode, an external CDN, or a third-party widget.
- Elementor widgets and plugin-owned functionality remain optional integrations; theme-level content remains available through WordPress core blocks and PHP templates.

## Validation

Static source review confirms that the patterns use WordPress core block markup (with a small semantic HTML FAQ/decoration enhancement), and that the asset include is guarded against direct access and missing files. Run `php -l` on the changed PHP files and verify frontend + Gutenberg rendering in a real WordPress installation before marking this runtime-verified. PHP/WordPress runtime validation has not been performed in this environment.
