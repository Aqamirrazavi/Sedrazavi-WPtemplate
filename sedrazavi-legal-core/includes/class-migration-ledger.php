<?php
/**
 * Durable, privacy-minimized ledger schema for future reversible case migrations.
 *
 * This component deliberately provides no record-copy/delete operation. It only
 * provisions the ledger and exposes its health until inventory and migration
 * authorization gates have been satisfied.
 *
 * @package SedRazavi_Legal_Core
 */
if (!defined('ABSPATH')) { exit; }

final class SRLC_Migration_Ledger {
    const SCHEMA_VERSION = '1.0.0';
    const OPTION_SCHEMA_VERSION = 'srlc_migration_ledger_schema_version';

    public static function boot() {
        add_action('admin_init', [__CLASS__, 'maybe_upgrade'], 1);
        if (defined('WP_CLI') && WP_CLI) {
            add_action('cli_init', static function () {
                WP_CLI::add_command('srlc migration ledger init', [__CLASS__, 'cli_init']);
                WP_CLI::add_command('srlc migration ledger status', [__CLASS__, 'cli_status']);
            });
        }
    }

    public static function table_names() {
        global $wpdb;
        return [
            'batches' => $wpdb->prefix . 'srlc_migration_batches',
            'entries' => $wpdb->prefix . 'srlc_migration_ledger',
            'events' => $wpdb->prefix . 'srlc_migration_events',
        ];
    }

    public static function activate() {
        return self::install_schema();
    }

    public static function maybe_upgrade() {
        if (!current_user_can('manage_options')) { return; }
        if (self::SCHEMA_VERSION !== (string) get_option(self::OPTION_SCHEMA_VERSION, '')) {
            self::install_schema();
        }
    }

    /**
     * Create only bookkeeping tables. Never reads or mutates case records/files.
     *
     * @return bool
     */
    public static function install_schema() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $tables = self::table_names();
        $collate = $wpdb->get_charset_collate();

        $sql_batches = "CREATE TABLE {$tables['batches']} (
            batch_id char(36) NOT NULL,
            blog_id bigint(20) unsigned NOT NULL,
            source_site_fingerprint char(64) NOT NULL,
            destination_site_fingerprint char(64) NOT NULL,
            status varchar(24) NOT NULL DEFAULT 'planned',
            dry_run tinyint(1) NOT NULL DEFAULT 1,
            manifest_sha256 char(64) NOT NULL,
            cursor_token char(64) NULL,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (batch_id),
            KEY status_created (status, created_at),
            KEY blog_id (blog_id)
        ) {$collate};";

        $sql_entries = "CREATE TABLE {$tables['entries']} (
            entry_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            batch_id char(36) NOT NULL,
            entity_kind varchar(32) NOT NULL,
            source_site_fingerprint char(64) NOT NULL,
            source_type varchar(64) NOT NULL,
            source_id bigint(20) unsigned NOT NULL,
            destination_type varchar(64) NULL,
            destination_id bigint(20) unsigned NULL,
            source_checksum char(64) NOT NULL,
            destination_checksum char(64) NULL,
            status varchar(24) NOT NULL DEFAULT 'discovered',
            attempts int(10) unsigned NOT NULL DEFAULT 0,
            last_error_code varchar(64) NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (entry_id),
            UNIQUE KEY idempotency_source (batch_id, source_site_fingerprint, source_type, source_id, entity_kind),
            KEY batch_status (batch_id, status),
            KEY destination_lookup (destination_type, destination_id)
        ) {$collate};";

        $sql_events = "CREATE TABLE {$tables['events']} (
            event_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            batch_id char(36) NOT NULL,
            entry_id bigint(20) unsigned NULL,
            event_type varchar(32) NOT NULL,
            from_status varchar(24) NULL,
            to_status varchar(24) NULL,
            actor_id bigint(20) unsigned NOT NULL DEFAULT 0,
            details_sha256 char(64) NULL,
            event_at datetime NOT NULL,
            PRIMARY KEY  (event_id),
            KEY batch_event (batch_id, event_at),
            KEY entry_event (entry_id, event_at)
        ) {$collate};";

        dbDelta($sql_batches);
        dbDelta($sql_entries);
        dbDelta($sql_events);

        // Verify physical tables before recording the schema version. Do not call
        // schema_is_ready() here: that method also requires the option we are
        // about to write, which would create a circular first-install condition.
        if (!self::schema_tables_are_present()) {
            return false;
        }

        $stored_version = (string) get_option(self::OPTION_SCHEMA_VERSION, '');
        if (self::SCHEMA_VERSION !== $stored_version) {
            update_option(self::OPTION_SCHEMA_VERSION, self::SCHEMA_VERSION, false);
        }

        return self::schema_is_ready();
    }

    /**
     * Verify that all physical ledger tables exist, independent of version state.
     *
     * @return bool
     */
    private static function schema_tables_are_present() {
        global $wpdb;
        foreach (self::table_names() as $table) {
            $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));
            if ($found !== $table) {
                return false;
            }
        }
        return true;
    }

    public static function schema_is_ready() {
        return self::schema_tables_are_present()
            && self::SCHEMA_VERSION === (string) get_option(self::OPTION_SCHEMA_VERSION, '');
    }

    public static function get_status() {
        global $wpdb;
        $counts = [];
        foreach (self::table_names() as $key => $table) {
            $counts[$key] = self::schema_is_table_present($table)
                ? (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table}")
                : null;
        }
        return [
            'schema_version' => (string) get_option(self::OPTION_SCHEMA_VERSION, ''),
            'expected_schema_version' => self::SCHEMA_VERSION,
            'ready' => self::schema_is_ready(),
            'tables' => $counts,
            'data_migration_enabled' => false,
            'case_records_modified' => false,
            'private_files_modified' => false,
        ];
    }

    private static function schema_is_table_present($table) {
        global $wpdb;
        $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));
        return $found === $table;
    }

    public static function cli_init() {
        if (!self::install_schema()) {
            WP_CLI::error('Migration ledger schema could not be verified. No case records or files were changed.');
        }
        WP_CLI::success('Migration ledger schema is ready. No case records or files were changed.');
    }

    public static function cli_status() {
        WP_CLI::log(wp_json_encode(self::get_status(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        if (!self::schema_is_ready()) {
            WP_CLI::error('Migration ledger schema is not ready. No case records or files were changed.');
        }
        WP_CLI::success('Migration ledger schema verified. Data migration remains disabled.');
    }
}
