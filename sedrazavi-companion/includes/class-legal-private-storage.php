<?php
/**
 * Private legal document storage with explicit off-webroot configuration.
 *
 * The vault deliberately refuses to operate unless SEDRAZAVI_PRIVATE_VAULT_DIR
 * points to a writable directory outside ABSPATH. Files are never stored in uploads.
 *
 * @package SedRazavi_Companion
 */
if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('SedRazavi_Legal_Private_Storage')) {
class SedRazavi_Legal_Private_Storage {
    const SCHEMA_VERSION = '1';
    const MAX_FILE_SIZE = 20971520; // 20 MiB
    private static $instance = null;

    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('init', array($this, 'maybe_install_schema'), 20);
    }

    public function documents_table() {
        global $wpdb;
        return $wpdb->prefix . 'sedrazavi_private_documents';
    }

    public function tokens_table() {
        global $wpdb;
        return $wpdb->prefix . 'sedrazavi_private_download_tokens';
    }

    public function maybe_install_schema() {
        if (get_option('sedrazavi_private_vault_schema') === self::SCHEMA_VERSION) {
            return;
        }
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        $documents = $this->documents_table();
        $tokens = $this->tokens_table();
        dbDelta("CREATE TABLE {$documents} (
            document_id char(36) NOT NULL,
            matter_id varchar(191) NOT NULL,
            storage_key varchar(191) NOT NULL,
            original_name varchar(255) NOT NULL,
            mime_type varchar(100) NOT NULL,
            file_size bigint(20) unsigned NOT NULL,
            sha256 char(64) NOT NULL,
            created_by bigint(20) unsigned NOT NULL,
            created_at datetime NOT NULL,
            revoked_at datetime NULL,
            PRIMARY KEY  (document_id),
            UNIQUE KEY storage_key (storage_key),
            KEY matter_id (matter_id),
            KEY created_at (created_at)
        ) {$charset};");
        dbDelta("CREATE TABLE {$tokens} (
            token_hash char(64) NOT NULL,
            document_id char(36) NOT NULL,
            matter_id varchar(191) NOT NULL,
            user_id bigint(20) unsigned NOT NULL,
            expires_at datetime NOT NULL,
            consumed_at datetime NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (token_hash),
            KEY document_id (document_id),
            KEY expires_at (expires_at)
        ) {$charset};");
        $docs_ok = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $documents)) === $documents;
        $tokens_ok = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $tokens)) === $tokens;
        if ($docs_ok && $tokens_ok) {
            update_option('sedrazavi_private_vault_schema', self::SCHEMA_VERSION, false);
        }
    }

    /**
     * Return a verified storage root. No implicit uploads fallback is permitted.
     */
    public function storage_root() {
        if (!defined('SEDRAZAVI_PRIVATE_VAULT_DIR') || !is_string(SEDRAZAVI_PRIVATE_VAULT_DIR) || SEDRAZAVI_PRIVATE_VAULT_DIR === '') {
            return new WP_Error('vault_not_configured', 'Private vault directory is not configured.', array('status' => 503));
        }
        $configured = SEDRAZAVI_PRIVATE_VAULT_DIR;
        if ($configured[0] !== DIRECTORY_SEPARATOR && !preg_match('/^[A-Za-z]:[\\\\\\/]/', $configured)) {
            return new WP_Error('vault_path_invalid', 'Private vault path must be absolute.', array('status' => 503));
        }
        $parent = realpath(dirname($configured));
        $web_root = realpath(ABSPATH);
        if (!$parent || !$web_root || !is_dir($parent) || !is_readable($parent)) {
            return new WP_Error('vault_parent_unavailable', 'Private vault parent directory is unavailable.', array('status' => 503));
        }
        $configured_name = basename(rtrim($configured, DIRECTORY_SEPARATOR));
        if ($configured_name === '' || $configured_name === '.' || $configured_name === '..') {
            return new WP_Error('vault_path_invalid', 'Private vault path must identify a dedicated directory.', array('status' => 503));
        }
        $candidate = rtrim($parent, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $configured_name;
        if ($candidate === $parent || $candidate === DIRECTORY_SEPARATOR) {
            return new WP_Error('vault_path_invalid', 'Private vault path cannot be a filesystem root or parent directory.', array('status' => 503));
        }
        if (!is_dir($candidate) && (!is_writable($parent) || !wp_mkdir_p($candidate))) {
            return new WP_Error('vault_directory_unavailable', 'Private vault directory could not be created.', array('status' => 503));
        }
        $root = realpath($candidate);
        $web_prefix = rtrim($web_root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!$root || ($root === $web_root) || strpos($root . DIRECTORY_SEPARATOR, $web_prefix) === 0) {
            return new WP_Error('vault_must_be_off_webroot', 'Private vault must be writable and outside the WordPress web root.', array('status' => 503));
        }
        $files = $root . DIRECTORY_SEPARATOR . 'files';
        if (!is_dir($files) && !wp_mkdir_p($files)) {
            return new WP_Error('vault_files_directory_unavailable', 'Private vault files directory is unavailable.', array('status' => 503));
        }
        $real_files = realpath($files);
        if (!$real_files || $real_files === $root || strpos($real_files . DIRECTORY_SEPARATOR, $root . DIRECTORY_SEPARATOR) !== 0) {
            return new WP_Error('vault_path_invalid', 'Private vault files path is invalid.', array('status' => 503));
        }
        if (!@chmod($real_files, 0700) || !is_writable($real_files)) {
            return new WP_Error('vault_permissions_invalid', 'Private vault file directory permissions are not secure.', array('status' => 503));
        }
        return $real_files;
    }

    public function upload($matter_id, array $file, $user_id) {
        global $wpdb;
        if (absint($user_id) <= 0) {
            return new WP_Error('upload_actor_invalid', 'An authenticated uploader is required.', array('status' => 401));
        }
        $root = $this->storage_root();
        if (is_wp_error($root)) {
            return $root;
        }
        if (empty($file['tmp_name']) || !isset($file['error']) || (int) $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return new WP_Error('invalid_upload', 'Uploaded file is missing or invalid.', array('status' => 400));
        }
        $size = (int) filesize($file['tmp_name']);
        if ($size <= 0 || $size > self::MAX_FILE_SIZE) {
            return new WP_Error('file_size_rejected', 'File size must be between 1 byte and 20 MiB.', array('status' => 413));
        }
        $matter_id = sanitize_text_field($matter_id);
        if ($matter_id === '' || strlen($matter_id) > 191) {
            return new WP_Error('invalid_matter_id', 'Matter identifier is invalid.', array('status' => 400));
        }
        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!function_exists('finfo_open')) {
            return new WP_Error('mime_detection_unavailable', 'Server-side file type verification is unavailable.', array('status' => 503));
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
        if ($finfo) {
            finfo_close($finfo);
        }
        $allowed = array(
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
        );
        if (!isset($allowed[$extension]) || $mime !== $allowed[$extension]) {
            return new WP_Error('file_type_rejected', 'Only verified PDF, JPEG and PNG documents are accepted.', array('status' => 415));
        }
        $document_id = wp_generate_uuid4();
        $storage_key = bin2hex(random_bytes(24)) . '.' . $extension;
        $destination = trailingslashit($root) . $storage_key;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            return new WP_Error('vault_write_failed', 'Private document could not be stored.', array('status' => 500));
        }
        if (!@chmod($destination, 0600)) {
            @unlink($destination);
            return new WP_Error('vault_permissions_invalid', 'Private document permissions could not be secured.', array('status' => 500));
        }
        $sha256 = hash_file('sha256', $destination);
        if (!is_string($sha256) || strlen($sha256) !== 64) {
            @unlink($destination);
            return new WP_Error('vault_integrity_failed', 'Private document integrity digest could not be generated.', array('status' => 500));
        }
        $table = $this->documents_table();
        $inserted = $wpdb->insert($table, array(
            'document_id' => $document_id,
            'matter_id' => sanitize_text_field($matter_id),
            'storage_key' => $storage_key,
            'original_name' => sanitize_file_name((string) ($file['name'] ?? 'document.' . $extension)),
            'mime_type' => $mime,
            'file_size' => $size,
            'sha256' => $sha256,
            'created_by' => absint($user_id),
            'created_at' => current_time('mysql', true),
        ), array('%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%s'));
        if ($inserted !== 1) {
            @unlink($destination);
            return new WP_Error('vault_metadata_failed', 'Private document metadata could not be saved.', array('status' => 500));
        }
        return array(
            'id' => $document_id,
            'document_id' => $document_id,
            'name' => sanitize_file_name((string) ($file['name'] ?? 'document.' . $extension)),
            'mime_type' => $mime,
            'size' => $size,
            'created_at' => current_time('mysql', true),
        );
    }

    public function get_document($document_id, $matter_id = '') {
        global $wpdb;
        $where = array('document_id' => sanitize_text_field($document_id), 'revoked_at' => null);
        if ($matter_id !== '') {
            $where['matter_id'] = sanitize_text_field($matter_id);
        }
        $sql = "SELECT * FROM {$this->documents_table()} WHERE document_id = %s AND revoked_at IS NULL";
        $args = array($where['document_id']);
        if ($matter_id !== '') {
            $sql .= ' AND matter_id = %s';
            $args[] = $where['matter_id'];
        }
        return $wpdb->get_row($wpdb->prepare($sql, $args), ARRAY_A);
    }

    public function list_matter_documents($matter_id) {
        global $wpdb;
        $sql = $wpdb->prepare(
            "SELECT document_id AS id, document_id, original_name AS name, mime_type, file_size AS size, created_at FROM {$this->documents_table()} WHERE matter_id = %s AND revoked_at IS NULL ORDER BY created_at DESC",
            sanitize_text_field($matter_id)
        );
        $rows = $wpdb->get_results($sql, ARRAY_A);
        return is_array($rows) ? $rows : array();
    }

    public function revoke_document($document_id, $matter_id) {
        global $wpdb;
        $document_id = sanitize_text_field($document_id);
        $matter_id = sanitize_text_field($matter_id);
        $updated = $wpdb->query($wpdb->prepare(
            "UPDATE {$this->documents_table()} SET revoked_at = UTC_TIMESTAMP() WHERE document_id = %s AND matter_id = %s AND revoked_at IS NULL",
            $document_id,
            $matter_id
        ));
        if ($updated === 1) {
            // Outstanding tokens are removed immediately; streaming also rechecks
            // the active document row after token consumption.
            $wpdb->delete($this->tokens_table(), array('document_id' => $document_id), array('%s'));
            return true;
        }
        return false;
    }

    public function issue_download_token($document_id, $matter_id, $user_id) {
        global $wpdb;
        if (absint($user_id) <= 0) {
            return new WP_Error('download_actor_invalid', 'An authenticated download user is required.', array('status' => 401));
        }
        $document = $this->get_document($document_id, $matter_id);
        if (!$document) {
            return new WP_Error('document_not_found', 'Document does not exist in this matter.', array('status' => 404));
        }
        $raw = bin2hex(random_bytes(32));
        $inserted = $wpdb->insert($this->tokens_table(), array(
            'token_hash' => hash('sha256', $raw),
            'document_id' => $document_id,
            'matter_id' => $matter_id,
            'user_id' => absint($user_id),
            'expires_at' => gmdate('Y-m-d H:i:s', time() + 300),
            'created_at' => current_time('mysql', true),
        ), array('%s', '%s', '%s', '%d', '%s', '%s'));
        if ($inserted !== 1) {
            return new WP_Error('download_token_failed', 'A secure download token could not be created.', array('status' => 503));
        }
        return $raw;
    }

    /**
     * Atomically consume a five-minute one-time token for the authenticated user.
     */
    public function consume_download_token($raw_token, $user_id) {
        global $wpdb;
        if (absint($user_id) <= 0) {
            return new WP_Error('download_actor_invalid', 'An authenticated download user is required.', array('status' => 401));
        }
        if (!is_string($raw_token) || !preg_match('/^[a-f0-9]{64}$/', $raw_token)) {
            return new WP_Error('invalid_download_token', 'Download token is invalid.', array('status' => 401));
        }
        $hash = hash('sha256', $raw_token);
        $table = $this->tokens_table();
        $updated = $wpdb->query($wpdb->prepare(
            "UPDATE {$table} SET consumed_at = UTC_TIMESTAMP() WHERE token_hash = %s AND user_id = %d AND consumed_at IS NULL AND expires_at > UTC_TIMESTAMP()",
            $hash,
            absint($user_id)
        ));
        if ($updated !== 1) {
            return new WP_Error('download_token_expired_or_used', 'Download token has expired or has already been used.', array('status' => 410));
        }
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE token_hash = %s", $hash), ARRAY_A);
    }

    public function absolute_file_path(array $document) {
        $root = $this->storage_root();
        if (is_wp_error($root)) {
            return $root;
        }
        $key = (string) ($document['storage_key'] ?? '');
        if ($key === '' || basename($key) !== $key || !preg_match('/^[a-f0-9]{48}\\.(pdf|jpg|jpeg|png)$/', $key)) {
            return new WP_Error('invalid_storage_key', 'Stored document path is invalid.', array('status' => 500));
        }
        $path = realpath(trailingslashit($root) . $key);
        if (!$path || strpos($path, trailingslashit($root)) !== 0 || !is_file($path) || !is_readable($path)) {
            return new WP_Error('document_unavailable', 'Private document is unavailable.', array('status' => 404));
        }
        return $path;
    }
}
}
