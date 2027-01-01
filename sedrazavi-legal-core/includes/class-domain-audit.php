<?php
/**
 * Read-only, redacted inventory of legacy and Legal Core case-domain storage.
 *
 * @package SedRazavi_Legal_Core
 */
if (!defined('ABSPATH')) { exit; }

final class SRLC_Domain_Audit {
    const VERSION = '1.1.0';
    const DEFAULT_LIMIT = 1000;
    const MAX_LIMIT = 10000;

    public static function boot() {
        if (defined('WP_CLI') && WP_CLI) {
            add_action('cli_init', static function () {
                WP_CLI::add_command('srlc domain audit', [__CLASS__, 'cli_audit']);
            });
        }
    }

    /**
     * Return a redacted inventory. Never returns titles, bodies, names, phone
     * numbers, emails, raw metadata values, attachment paths or file contents.
     *
     * @param int $limit Maximum number of individual case records to index.
     * @return array
     */
    public static function build_inventory($limit = self::DEFAULT_LIMIT) {
        global $wpdb;
        $limit = max(1, min(self::MAX_LIMIT, absint($limit)));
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

        $total_records = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type IN ({$type_placeholders})",
                ...$case_types
            )
        );
        $record_rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT ID, post_type, post_status, post_author, post_date_gmt
                 FROM {$wpdb->posts}
                 WHERE post_type IN ({$type_placeholders})
                 ORDER BY ID ASC LIMIT %d",
                ...array_merge($case_types, [$limit])
            ),
            ARRAY_A
        );

        $record_ids = array_map(static function ($row) { return (int) $row['ID']; }, is_array($record_rows) ? $record_rows : []);
        $presence = [];
        $attachment_counts = [];
        if ($record_ids) {
            $id_placeholders = implode(',', array_fill(0, count($record_ids), '%d'));
            $presence_rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT post_id, meta_key FROM {$wpdb->postmeta}
                     WHERE post_id IN ({$id_placeholders}) AND meta_key IN ({$meta_placeholders})",
                    ...array_merge($record_ids, $meta_keys)
                ),
                ARRAY_A
            );
            foreach (is_array($presence_rows) ? $presence_rows : [] as $row) {
                $presence[(int) $row['post_id']][(string) $row['meta_key']] = true;
            }

            $attachment_rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT post_parent, COUNT(*) AS attachment_count
                     FROM {$wpdb->posts}
                     WHERE post_type = %s AND post_parent IN ({$id_placeholders})
                     GROUP BY post_parent",
                    ...array_merge(['attachment'], $record_ids)
                ),
                ARRAY_A
            );
            foreach (is_array($attachment_rows) ? $attachment_rows : [] as $row) {
                $attachment_counts[(int) $row['post_parent']] = (int) $row['attachment_count'];
            }
        }

        $record_index = [];
        foreach (is_array($record_rows) ? $record_rows : [] as $row) {
            $id = (int) $row['ID'];
            $present_keys = array_keys($presence[$id] ?? []);
            sort($present_keys);
            $record_index[] = [
                'post_id' => $id,
                'post_type' => sanitize_key($row['post_type']),
                'post_status' => sanitize_key($row['post_status']),
                'post_author_id' => (int) $row['post_author'],
                'created_at_gmt' => (string) $row['post_date_gmt'],
                'metadata_keys_present' => $present_keys,
                'parented_attachment_count' => (int) ($attachment_counts[$id] ?? 0),
            ];
        }

        $attachments = (int) $wpdb->get_var(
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

        $report = [
            'audit_version' => self::VERSION,
            'generated_at_utc' => gmdate('c'),
            'read_only' => true,
            'redacted' => true,
            'inventory_limit' => $limit,
            'total_case_records' => $total_records,
            'indexed_case_records' => count($record_index),
            'inventory_complete' => count($record_index) >= $total_records,
            'case_records_by_type_and_status' => array_map(static function ($row) {
                return [
                    'post_type' => sanitize_key($row['post_type']),
                    'post_status' => sanitize_key($row['post_status']),
                    'count' => (int) $row['record_count'],
                ];
            }, is_array($rows) ? $rows : []),
            'redacted_case_record_index' => $record_index,
            'metadata_presence_counts' => array_map(static function ($row) {
                return [
                    'meta_key' => sanitize_key($row['meta_key']),
                    'records' => (int) $row['record_count'],
                ];
            }, is_array($metadata) ? $metadata : []),
            'legacy_public_attachments_parented_to_cases' => $attachments,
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

        // Hash the exact redacted snapshot, excluding the checksum field itself.
        $report['checksum_sha256'] = hash('sha256', wp_json_encode($report, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        return $report;
    }

    /** WP-CLI: wp srlc domain audit [--limit=<n>] */
    public static function cli_audit($args, $assoc_args) {
        if (!current_user_can('manage_options')) {
            WP_CLI::error('Run this audit with an authorized WordPress administrator account.');
        }
        $limit = isset($assoc_args['limit']) ? absint($assoc_args['limit']) : self::DEFAULT_LIMIT;
        if ($limit < 1 || $limit > self::MAX_LIMIT) {
            WP_CLI::error('The --limit value must be between 1 and ' . self::MAX_LIMIT . '.');
        }
        $report = self::build_inventory($limit);
        WP_CLI::log(wp_json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        if (empty($report['inventory_complete'])) {
            WP_CLI::warning('Inventory index is truncated. Re-run with a larger --limit; aggregate counts remain complete.');
        }
        WP_CLI::success('Read-only domain inventory completed. No records or files were modified.');
    }
}
