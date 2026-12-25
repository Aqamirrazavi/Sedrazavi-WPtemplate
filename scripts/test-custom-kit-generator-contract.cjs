const fs = require('node:fs');
const assert = require('node:assert/strict');

const source = fs.readFileSync('elementor-addon-suite/includes/packaging/class-package-exporter.php', 'utf8');
const resolver = fs.readFileSync('elementor-addon-suite/includes/packaging/class-dependency-resolver.php', 'utf8');
const liveHarness = fs.readFileSync('scripts/test-phase2-ecosystem-harness.php', 'utf8');
const liveE2E = fs.readFileSync('scripts/wp-e2e-verify.sh', 'utf8');
const slash = String.fromCharCode(92);
const validQuery = slash.repeat(2) + 'UniversalElementorSuite' + slash.repeat(2) + 'Dynamic_Query_Engine::instance();';
const invalidQuery = slash.repeat(4) + 'UniversalElementorSuite' + slash.repeat(4) + 'Dynamic_Query_Engine::instance();';
const validBridge = slash.repeat(2) + 'UniversalElementorSuite' + slash.repeat(2) + 'Theme_Builder_Bridge::instance();';
const validGutenberg = slash.repeat(2) + 'UniversalElementorSuite' + slash.repeat(2) + 'Gutenberg_Blocks::instance();';
const validElementor = slash.repeat(2) + 'Elementor' + slash.repeat(2) + 'Plugin::' + slash + '$instance->files_manager->clear_cache();';
const invalidElementor = slash.repeat(4) + 'Elementor' + slash.repeat(4) + 'Plugin::' + slash + '$instance->files_manager->clear_cache();';
const customWidgetOnlyGuard = "if (strpos(" + slash + "$w_type, 'uas_') !== 0)";

const checks = [
  ['standalone and custom kit generators emit valid UAS namespace expressions', source.includes(validQuery) && source.includes(validBridge) && source.includes(validGutenberg)],
  ['Elementor cache expression emits a single namespace separator', source.includes(validElementor) && !source.includes(invalidElementor)],
  ['custom kit generator does not contain over-escaped dynamic query expression', !source.includes(invalidQuery)],
  ['template hydration validates only bundled UAS widgets, not native Elementor widgets', source.includes(customWidgetOnlyGuard)],
  ['class_exists checks retain escaped namespace strings', source.includes("class_exists('" + slash.repeat(4) + "UniversalElementorSuite")],
  ['custom kit exporter rejects missing selected templates instead of silently omitting them', source.includes("missing_template") && source.includes("is_readable($template_path)") && source.includes("قالب انتخاب‌شده")],
  ['dependency resolver canonicalizes widget aliases to template widgetType slugs before packaging', resolver.includes("$widget_catalog[$normalized_key]['slug']") && resolver.includes("$canonical_selected_widgets")],
  ['custom kit activation records template import diagnostics and safely reuses only identical existing templates', source.includes("uas_template_import_diagnostics_") && source.includes("reused_existing_identical") && source.includes("conflict_existing_slug") && source.includes("insert_failed")],
  ['custom kit widget dependency filename strips uas_ prefix before converting underscores to hyphens', source.includes("str_replace('uas_', '', str_replace('_', '-', $widget_name))")],
  ['custom kits use slug-scoped path and version constants instead of colliding with the parent UAS plugin', source.includes("UAS_KIT_PATH_{$fn_slug}") && source.includes("UAS_KIT_VERSION_{$fn_slug}") && !source.includes("define('UAS_PATH'") && !source.includes("define('UAS_VERSION'")],
  ['custom kit builder derives the same normalized slug suffix used by its generated runtime constants', source.includes("$fn_slug = str_replace('-', '_', sanitize_key($project_slug));")],
  ['standalone packages never alias a fallback class over the parent UniversalElementorSuite Plugin class', !source.includes("class_alias('UniversalElementorSuite_Plugin_Fallback'") && source.includes("str_replace('Plugin::CATEGORY_SLUG'")],
  ['custom kit rewrites bundled bridge and Gutenberg path references to its own scoped constant', source.includes("str_replace('UAS_PATH', $kit_path_constant, $bridge_source)") && source.includes("str_replace('UAS_PATH', $kit_path_constant, $gutenberg_source)")],
  ['live portability workflow verifies the parent UAS runtime survives custom kit deactivation and removal', liveE2E.includes('realpath(UAS_PATH)') && liveE2E.includes('class_exists("\\\\UniversalElementorSuite\\\\Plugin")')],
  ['custom kit defers optional parent services until plugins_loaded and skips duplicates when the full suite is active', source.includes("$gutenberg_code = $has_gutenberg ? \"add_action('plugins_loaded'") && source.includes("$bridge_code = $has_bridge ? \"add_action('plugins_loaded'") && source.includes("return; // Avoid loading duplicate widget classes; the parent suite registers them.")],
  ['standalone and custom kit category, widget, and asset hooks defer to the active parent suite', source.includes("return; // The full suite owns the shared category when active.") && source.includes("return; // Parent Asset_Manifest owns shared UAS handles and assets.")],
  ['live portability failure output includes template hydration diagnostics', liveE2E.includes('template_import_diagnostics') && liveE2E.includes('template_file_exists') && liveE2E.includes('skipped_templates')],
  ['live portability workflow reports source and ZIP widget dependency evidence', liveE2E.includes('zip_widget_entry') && liveE2E.includes('source_widget_exists') && liveE2E.includes('hero_widget_file_exists')],
  ['live portability fixtures only request the canonical existing Elementor template', liveHarness.includes("'template-hero-section'") && liveE2E.includes('"template-hero-section"') && !liveHarness.includes('hero-legal-luxury') && !liveE2E.includes('hero-legal-luxury')],
  ['live ZIP template assertion uses portable unzip listing supported by BusyBox', liveE2E.includes('unzip -l') && !liveE2E.includes('unzip -Z1')],
];

for (const [label, passed] of checks) {
  process.stdout.write((passed ? 'PASS ' : 'FAIL ') + label + '\n');
  assert.ok(passed, label);
}
process.stdout.write('\n' + checks.length + '/' + checks.length + ' custom kit generator checks passed.\n');
