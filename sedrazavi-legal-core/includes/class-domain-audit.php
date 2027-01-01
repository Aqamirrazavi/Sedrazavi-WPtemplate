<?php
/**
 * Read-only inventory of legacy and Legal Core case-domain storage.
 *
 * @package SedRazavi_Legal_Core
 */
if (!defined('ABSPATH')) { exit; }

final class SRLC_Domain_Audit {
    const VERSION = '1.0.0';

    public static function boot() {
        if (defined('WP_CLI') && WP_CLI) {
            add_action('cli_init', static function () {
                WP_CLI::add_command('srlc domain audit', [__CLASS__, 'cli_audit']);
            });
        }
    }

    /**
     * Return a redacted inventory. Never returns titles, bodies, names, phone
     * numbers, emails, raw metadata values, or attachment paths.
     */
    public static function build_inventory() {
        global $wpdb;
        $case_types = ['sr_legal_case', 'sedrazavi_case', 'case', 'arbitration_case', 'sedrazavi_dashboard'];
        $meta_keys = [
            '_srlc_client_user_id', '_srlc_assigned_attorney_id', '_srlc_assistant_user_id',
            '_sedrazavi_client_user_id', '_client_user_id', '_sedrazavi_assigned_lawyer_id',
            '_sedrazavi_client_portal_id', '_sedrazavi_case_number', '_case_number',
        ];
        $type_placeholders = implode(',', array_fill(0, count($case_types), '%s'));
        $meta_placeholders = implode(',', array_fill(0, count($meta_keys), '%s'));

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT post_type, post_status, COUNT(*) AS record_count
                 FROM {$wpdb->posts}
                 WHERE post_type IN ({$type_placeholders})
                 GROUP BY post_type, post_status
                 ORDER BY post_type, post_status",
                ...$case_types
            ),
            ARRAY_A
        );

        $metadata = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT pm.meta_key, COUNT(DISTINCT pm.post_id) AS record_count
                 FROM {$wpdb->postmeta} pm
                 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
                 WHERE p.post_type IN ({$type_placeholders})
                   AND pm.meta_key IN ({$meta_placeholders})
                 GROUP BY pm.meta_key
                 ORDER BY pm.meta_key",
                ...array_merge($case_types, $meta_keys)
            ),
            ARRAY_A
        );

        $attachments = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(DISTINCT a.ID)
                 FROM {$wpdb->posts} a
                 INNER JOIN {$wpdb->posts} c ON c.ID = a.post_parent
                 WHERE a.post_type = %s AND c.post_type IN ({$type_placeholders})",
                ...array_merge(['attachment'], $case_types)
            )
        );

        $registered_case_contracts = [];
        foreach ($case_types as $case_type) {
            $type_object = get_post_type_object($case_type);
            $registered_case_contracts[$case_type] = [
                'registered' => (bool) $type_object,
                'public' => $type_object ? (bool) $type_object->public : null,
                'publicly_queryable' => $type_object ? (bool) $type_object->publicly_queryable : null,
                'show_in_rest' => $type_object ? (bool) $type_object->show_in_rest : null,
                'map_meta_cap' => $type_object ? (bool) $type_object->map_meta_cap : null,
                'capability_type' => $type_object ? $type_object->capability_type : null,
            ];
        }

        $option_names = [
            'sedrazavi_legal_matters_records',
            'sedrazavi_legal_matter_documents',
            'sedrazavi_matter_access_audit',
        ];
        $option_counts = [];
        foreach ($option_names as $option_name) {
            $value = get_option($option_name, []);
            $option_counts[$option_name] = is_array($value) ? count($value) : 0;
        }

        return [
            'audit_version' => self::VERSION,
            'generated_at_utc' => gmdate('c'),
            'read_only' => true,
            'redacted' => true,
            'case_records_by_type_and_status' => array_map(static function ($row) {
                return [
                    'post_type' => sanitize_key($row['post_type']),
                    'post_status' => sanitize_key($row['post_status']),
                    'count' => (int) $row['record_count'],
                ];
            }, is_array($rows) ? $rows : []),
            'metadata_presence_counts' => array_map(static function ($row) {
                return [
                    'meta_key' => sanitize_key($row['meta_key']),
                    'records' => (int) $row['record_count'],
                ];
            }, is_array($metadata) ? $metadata : []),
            'legacy_public_attachments_parented_to_cases' => (int) $attachments,
            'option_backed_record_counts' => $option_counts,
            'registered_case_type_contracts' => $registered_case_contracts,
            'legacy_case_service_canonical_cpt' => defined('SedRazavi_Case_Data_Service::CANONICAL_CPT')
                ? constant('SedRazavi_Case_Data_Service::CANONICAL_CPT')
                : null,
            'known_runtime_components' => [
                'legal_core_acl_loaded' => class_exists('SRLC_Access_Control'),
                'private_document_vault_loaded' => class_exists('SRLC_Document_Vault'),
                'theme_case_service_loaded' => class_exists('SedRazavi_Case_Data_Service'),
            ],
        ];
    }

    /** WP-CLI: wp srlc domain audit */
    public static function cli_audit($args, $assoc_args) {
        if (!current_user_can('manage_options')) {
            WP_CLI::error('Run this audit with an authorized WordPress administrator account.');
        }
        $report = self::build_inventory();
        WP_CLI::log(wp_json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        WP_CLI::success('Read-only domain inventory completed. No records or files were modified.');
    }
}
