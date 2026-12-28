<?php
/**
 * Private case-document storage and authorized REST delivery.
 *
 * Files are kept outside ABSPATH; they are never exposed through uploads URLs.
 */
if (!defined('ABSPATH')) { exit; }

final class SRLC_Document_Vault {
    const MAX_BYTES = 26214400;
    const POST_TYPE = 'sr_legal_document';

    public static function boot() {
        add_action('init', [__CLASS__, 'register_post_type'], 5);
        add_action('rest_api_init', [__CLASS__, 'register_routes']);
        add_filter('rest_pre_serve_request', [__CLASS__, 'serve_download'], 10, 4);
        add_action('before_delete_post', [__CLASS__, 'delete_private_file']);
        // WordPress Media Library files live under public uploads. Never let an
        // attachment acquire a confidential case as its parent, via admin, REST,
        // classic editor, or wp_update_post(). Such files must use the private vault.
        add_filter('wp_insert_attachment_data', [__CLASS__, 'detach_public_media_from_cases'], 20, 4);
        add_filter('wp_handle_upload_prefilter', [__CLASS__, 'reject_public_case_media_upload'], 20);
        add_filter('wp_insert_post_data', [__CLASS__, 'detach_public_media_from_cases'], 20, 4);
        add_action('add_attachment', [__CLASS__, 'detach_persisted_public_media_from_cases'], 1);
        add_action('edit_attachment', [__CLASS__, 'detach_persisted_public_media_from_cases'], 1);
        if (defined('WP_CLI') && WP_CLI) {
            add_action('cli_init', static function () {
                WP_CLI::add_command('srlc media audit', [__CLASS__, 'cli_audit_legacy_media']);
            });
        }
    }

    /**
     * Read-only inventory of legacy public Media Library attachments linked to
     * confidential cases through post_parent or known relationship metadata. No file is moved or deleted.
     *
     * @param int $limit Maximum rows to inspect.
     * @return array
     */
    public static function get_legacy_case_attachments($limit = 500) {
        global $wpdb;
        $limit = max(1, min(5000, absint($limit)));
        $case_types = ['sr_legal_case', 'sedrazavi_case', 'case', 'arbitration_case', 'sedrazavi_dashboard'];
        // Explicit legacy relationship aliases only; unknown numeric metadata is ignored.
        $relationship_keys = ['_srlc_case_id', '_sedrazavi_case_id', '_case_id', 'case_id', '_parent_case_id', 'parent_case_id'];
        $case_placeholders = implode(', ', array_fill(0, count($case_types), '%s'));
        $meta_placeholders = implode(', ', array_fill(0, count($relationship_keys), '%s'));
        $sql = $wpdb->prepare(
            "SELECT attachment.ID, attachment.post_parent, attachment.post_mime_type,
                    case_post.post_type AS case_post_type, case_post.ID AS associated_case_id,
                    'post_parent' AS association_source
             FROM {$wpdb->posts} AS attachment
             INNER JOIN {$wpdb->posts} AS case_post ON case_post.ID = attachment.post_parent
             WHERE attachment.post_type = %s AND case_post.post_type IN ({$case_placeholders})
             UNION
             SELECT attachment.ID, attachment.post_parent, attachment.post_mime_type,
                    case_post.post_type AS case_post_type, case_post.ID AS associated_case_id,
                    CONCAT('postmeta:', attachment_meta.meta_key) AS association_source
             FROM {$wpdb->posts} AS attachment
             INNER JOIN {$wpdb->postmeta} AS attachment_meta ON attachment_meta.post_id = attachment.ID
             INNER JOIN {$wpdb->posts} AS case_post ON case_post.ID = CAST(attachment_meta.meta_value AS UNSIGNED)
             WHERE attachment.post_type = %s
               AND attachment_meta.meta_key IN ({$meta_placeholders})
               AND attachment_meta.meta_value <> ''
               AND attachment_meta.meta_value NOT REGEXP '[^0-9]'
               AND CAST(attachment_meta.meta_value AS UNSIGNED) > 0
               AND case_post.post_type IN ({$case_placeholders})
             ORDER BY ID ASC
             LIMIT %d",
            ...array_merge(['attachment'], $case_types, ['attachment'], $relationship_keys, $case_types, [$limit])
        );
        $items = $wpdb->get_results($sql, ARRAY_A);
        if (!is_array($items)) { return []; }

        // Enrich the inventory without mutating attachment records or files.
        // Never follow a symlink outside the configured uploads directory.
        $uploads = wp_upload_dir();
        $uploads_root = !empty($uploads['basedir']) ? realpath($uploads['basedir']) : false;
        foreach ($items as &$item) {
            $attachment_id = (int) $item['ID'];
            $relative = (string) get_post_meta($attachment_id, '_wp_attached_file', true);
            $item['relative_path'] = $relative;
            $item['file_exists'] = false;
            $item['size_bytes'] = null;
            $item['sha256'] = null;
            $item['integrity_status'] = 'missing';
            $normalized = str_replace('\\', '/', $relative);
            if (!$uploads_root) {
                $item['integrity_status'] = 'uploads_root_unavailable';
                continue;
            }
            if ('' === $normalized) {
                // A missing attachment metadata path is an absent file reference,
                // not a traversal attempt; keep it distinct for remediation reports.
                $item['integrity_status'] = 'missing';
                continue;
            }
            if (false !== strpos($normalized, chr(0)) || preg_match('~(^/|(^|/)\\.\\.?(/|$)|^[A-Za-z]:)~', $normalized)) {
                $item['integrity_status'] = 'invalid_relative_path';
                continue;
            }
            $candidate = trailingslashit($uploads_root) . $normalized;
            $resolved = realpath($candidate);
            $inside_uploads = $resolved && (0 === strpos($resolved, trailingslashit($uploads_root)));
            if ($resolved && !$inside_uploads) {
                $item['integrity_status'] = 'outside_uploads';
                continue;
            }
            if (!$resolved || !is_file($resolved) || !is_readable($resolved)) { continue; }
            $item['file_exists'] = true;
            $size = filesize($resolved);
            $item['size_bytes'] = false === $size ? null : (int) $size;
            if (false === $size) {
                $item['integrity_status'] = 'size_unavailable';
            } elseif ($size > self::MAX_BYTES) {
                $item['integrity_status'] = 'hash_skipped_large';
            } else {
                $hash = hash_file('sha256', $resolved);
                $item['sha256'] = $hash ? strtolower($hash) : null;
                $item['integrity_status'] = $hash ? 'hashed' : 'hash_failed';
            }
        }
        unset($item);
        return $items;
    }

    /**
     * WP-CLI: wp srlc media audit [--limit=500]
     * Read-only inventory of legacy public attachments and their on-disk state.
     */
    public static function cli_audit_legacy_media($args, $assoc_args) {
        $limit = isset($assoc_args['limit']) ? absint($assoc_args['limit']) : 500;
        $items = self::get_legacy_case_attachments($limit);
        if (!$items) {
            WP_CLI::success('No Media Library attachments are currently parented to confidential cases.');
            return;
        }
        WP_CLI::warning(sprintf('Found %d legacy attachment association(s). These files may still be publicly reachable; do not assume they are private.', count($items)));
        foreach ($items as $item) {
            WP_CLI::log(sprintf(
                'attachment_id=%d case_id=%d case_type=%s relation=%s mime=%s file_exists=%s size_bytes=%s integrity=%s relative_path=%s sha256=%s',
                (int) $item['ID'],
                (int) $item['associated_case_id'],
                sanitize_key($item['case_post_type']),
                sanitize_text_field((string) $item['association_source']),
                sanitize_mime_type($item['post_mime_type']),
                !empty($item['file_exists']) ? 'yes' : 'no',
                null === $item['size_bytes'] ? 'unknown' : (string) $item['size_bytes'],
                sanitize_key($item['integrity_status']),
                sanitize_text_field((string) $item['relative_path']),
                $item['sha256'] ? sanitize_text_field($item['sha256']) : 'not-computed'
            ));
        }
        WP_CLI::log('Read-only audit only: no files, database rows, or permissions were changed. Hashing is limited to files up to 25 MiB.');
    }

    /**
     * Prevent public Media Library attachments from being associated with a
     * confidential case. This does not make legacy uploads private; existing
     * associations require an explicit migration and storage audit.
     *
     * @param array $data Sanitized post data.
     * @return array
     */
    /**
     * Defense in depth for attachment writes performed by WordPress or plugins.
     * The update is idempotent because a detached attachment has parent ID zero.
     *
     * @param int $attachment_id Attachment post ID.
     */
    /**
     * Reject a Media Library upload when WordPress is told to attach it to a
     * confidential case. The public uploads directory is never a substitute
     * for the private document vault.
     *
     * @param array $file PHP upload array.
     * @return array
     */
    public static function reject_public_case_media_upload($file) {
        if (!is_array($file)) { return $file; }
        $parent_id = 0;
        foreach (['post', 'post_id', 'parent_post_id'] as $key) {
            if (isset($_REQUEST[$key]) && is_scalar($_REQUEST[$key])) {
                $candidate = absint(wp_unslash($_REQUEST[$key]));
                if ($candidate > 0) { $parent_id = $candidate; break; }
            }
        }
        if (!$parent_id) { return $file; }
        $parent = get_post($parent_id);
        if ($parent instanceof WP_Post && 'sr_legal_case' === $parent->post_type) {
            $file['error'] = __('بارگذاری سند پرونده از کتابخانه رسانه عمومی مجاز نیست؛ از خزانه اسناد محرمانه استفاده کنید.', 'sedrazavi-legal-core');
        }
        return $file;
    }

    public static function detach_persisted_public_media_from_cases($attachment_id) {
        $attachment = get_post(absint($attachment_id));
        if (!$attachment || 'attachment' !== $attachment->post_type || empty($attachment->post_parent)) {
            return;
        }
        $parent = get_post((int) $attachment->post_parent);
        if ($parent instanceof WP_Post && 'sr_legal_case' === $parent->post_type) {
            wp_update_post(['ID' => (int) $attachment->ID, 'post_parent' => 0]);
        }
    }

    public static function detach_public_media_from_cases($data, $postarr, $unsanitized_postarr, $update) {
        if (!is_array($data) || 'attachment' !== ($data['post_type'] ?? '') || empty($data['post_parent'])) {
            return $data;
        }
        $parent = get_post(absint($data['post_parent']));
        if ($parent instanceof WP_Post && 'sr_legal_case' === $parent->post_type) {
            $data['post_parent'] = 0;
        }
        return $data;
    }

    public static function register_post_type() {
        register_post_type(self::POST_TYPE, [
            'labels' => ['name' => __('اسناد محرمانه پرونده', 'sedrazavi-legal-core')],
            'public' => false,
            'publicly_queryable' => false,
            'exclude_from_search' => true,
            'show_ui' => false,
            'show_in_rest' => false,
            'supports' => ['title'],
            'capability_type' => ['srlc_document', 'srlc_documents'],
            'map_meta_cap' => false,
            'capabilities' => [
                'edit_post' => 'manage_srlc_documents',
                'read_post' => 'manage_srlc_documents',
                'delete_post' => 'manage_srlc_documents',
                'edit_posts' => 'manage_srlc_documents',
                'edit_others_posts' => 'manage_srlc_documents',
                'publish_posts' => 'manage_srlc_documents',
                'read_private_posts' => 'manage_srlc_documents',
                'delete_posts' => 'manage_srlc_documents',
                'create_posts' => 'manage_srlc_documents',
            ],
        ]);
    }

    public static function register_routes() {
        register_rest_route('srlc/v1', '/cases/(?P<case_id>\d+)/documents', [
            'methods' => WP_REST_Server::CREATABLE,
            'permission_callback' => static function ($request) {
                $case_id = absint($request['case_id']);
                $case = $case_id ? get_post($case_id) : null;
                return is_user_logged_in() && $case && SRLC_Access_Control::user_can_upload_to_case(get_current_user_id(), $case);
            },
            'callback' => [__CLASS__, 'upload_document'],
            'args' => ['case_id' => ['validate_callback' => static function ($value) { return absint($value) > 0; }]],
        ]);
        register_rest_route('srlc/v1', '/documents/(?P<document_id>\d+)/download', [
            'methods' => WP_REST_Server::READABLE,
            'permission_callback' => static function ($request) {
                return is_user_logged_in() && self::user_can_download(absint($request['document_id']), get_current_user_id());
            },
            'callback' => [__CLASS__, 'prepare_download'],
            'args' => ['document_id' => ['validate_callback' => static function ($value) { return absint($value) > 0; }]],
        ]);
    }

    private static function storage_directory() {
        $root = realpath(ABSPATH);
        $web_root = realpath(!empty($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : ABSPATH);
        if (!$root || !$web_root) { return new WP_Error('srlc_storage_root', __('مسیر عمومی سایت یا نصب وردپرس قابل تشخیص نیست.', 'sedrazavi-legal-core')); }

        // Persist the resolved absolute path once. PHP-FPM and WP-CLI can expose
        // different DOCUMENT_ROOT values; recomputing on each request can orphan
        // files during CLI cleanup, scheduled jobs or administrative deletion.
        $directory = (string) get_option('srlc_document_vault_path', '');
        if ('' === $directory) {
            $vault_name = 'srlc-private-vault-' . substr(hash('sha256', $root), 0, 12);
            $directory = dirname(rtrim($web_root, DIRECTORY_SEPARATOR)) . DIRECTORY_SEPARATOR . $vault_name;
            if (!is_dir($directory) && !wp_mkdir_p($directory)) {
                return new WP_Error('srlc_storage_create', __('فضای امن اسناد ایجاد نشد.', 'sedrazavi-legal-core'));
            }
            $resolved = realpath($directory);
            if (!$resolved) { return new WP_Error('srlc_storage_create', __('مسیر خزانه اسناد قابل تشخیص نیست.', 'sedrazavi-legal-core')); }
            update_option('srlc_document_vault_path', $resolved, false);
            $directory = $resolved;
        } else {
            $resolved = realpath($directory);
            if (!$resolved || !is_dir($resolved)) {
                return new WP_Error('srlc_storage_missing', __('مسیر ثبت‌شده خزانه اسناد در دسترس نیست.', 'sedrazavi-legal-core'));
            }
            $directory = $resolved;
        }

        @chmod($directory, 0700);
        $inside_web_root = (0 === strpos($directory . DIRECTORY_SEPARATOR, rtrim($web_root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) || $directory === $web_root);
        $inside_wordpress = (0 === strpos($directory . DIRECTORY_SEPARATOR, rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) || $directory === $root);
        if ($inside_web_root || $inside_wordpress) {
            return new WP_Error('srlc_storage_public', __('مسیر خزانه اسناد خارج از ریشه عمومی وب‌سرور نیست.', 'sedrazavi-legal-core'));
        }
        return $directory;
    }

    /**
     * Reject renamed ZIP files masquerading as Office Open XML documents.
     * No extraction is performed; the archive is inspected in place.
     */
    private static function is_valid_docx($path) {
        if (!class_exists('ZipArchive') || !is_file($path) || !is_readable($path)) { return false; }
        $zip = new ZipArchive();
        if (true !== $zip->open($path, ZipArchive::CHECKCONS)) { return false; }
        $valid = false;
        $total_uncompressed = 0;
        if ($zip->numFiles > 0 && $zip->numFiles <= 1000) {
            $has_content_types = false;
            $has_document = false;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->statIndex($i);
                if (!$entry || !isset($entry['name'], $entry['size'])) { continue; }
                $name = (string) $entry['name'];
                // Reject suspicious archive paths even though entries are never extracted.
                if (false !== strpos($name, chr(0)) || preg_match('~(^/|(^|/)\\.\\.?(/|$)|^[A-Za-z]:)~', $name)) { continue; }
                $total_uncompressed += (int) $entry['size'];
                if ($total_uncompressed > 52428800) { break; }
                if ('[Content_Types].xml' === $name && (int) $entry['size'] > 0) { $has_content_types = true; }
                if ('word/document.xml' === $name && (int) $entry['size'] > 0) { $has_document = true; }
            }
            $valid = $has_content_types && $has_document && $total_uncompressed <= 52428800;
        }
        $zip->close();
        return $valid;
    }

    public static function upload_document($request) {
        $case_id = absint($request['case_id']);
        $case = get_post($case_id);
        if (!$case || 'sr_legal_case' !== $case->post_type || !SRLC_Access_Control::user_can_upload_to_case(get_current_user_id(), $case)) {
            return new WP_Error('srlc_case_forbidden', __('دسترسی به پرونده برای بارگذاری سند مجاز نیست.', 'sedrazavi-legal-core'), ['status' => 403]);
        }
        $files = $request->get_file_params();
        if (empty($files['file']) || !is_array($files['file'])) {
            return new WP_Error('srlc_file_missing', __('فایلی برای بارگذاری ارسال نشده است.', 'sedrazavi-legal-core'), ['status' => 400]);
        }
        $file = $files['file'];
        if (!isset($file['error']) || UPLOAD_ERR_OK !== (int) $file['error'] || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return new WP_Error('srlc_upload_invalid', __('بارگذاری فایل معتبر نیست.', 'sedrazavi-legal-core'), ['status' => 400]);
        }
        if (empty($file['size']) || (int) $file['size'] > self::MAX_BYTES) {
            return new WP_Error('srlc_file_size', __('حجم فایل باید حداکثر ۲۵ مگابایت باشد.', 'sedrazavi-legal-core'), ['status' => 413]);
        }

        $original_name = sanitize_file_name(wp_basename($file['name']));
        $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
        $allowed = [
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword', 'application/CDFV2'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
        ];
        if (!isset($allowed[$extension]) || !class_exists('finfo')) {
            return new WP_Error('srlc_file_type', __('نوع فایل پشتیبانی نمی‌شود.', 'sedrazavi-legal-core'), ['status' => 415]);
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!$mime || !in_array($mime, $allowed[$extension], true)) {
            return new WP_Error('srlc_file_mime', __('محتوای فایل با پسوند آن مطابقت ندارد.', 'sedrazavi-legal-core'), ['status' => 415]);
        }
        if ('docx' === $extension && !self::is_valid_docx($file['tmp_name'])) {
            return new WP_Error('srlc_docx_invalid', __('ساختار داخلی فایل DOCX معتبر نیست.', 'sedrazavi-legal-core'), ['status' => 415]);
        }

        $directory = self::storage_directory();
        if (is_wp_error($directory)) { return $directory; }
        $stored_name = bin2hex(random_bytes(24)) . '.' . $extension;
        $destination = trailingslashit($directory) . $stored_name;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            return new WP_Error('srlc_file_move', __('ذخیره امن فایل انجام نشد.', 'sedrazavi-legal-core'), ['status' => 500]);
        }
        @chmod($destination, 0600);
        $document_id = wp_insert_post([
            'post_type' => self::POST_TYPE,
            'post_status' => 'private',
            'post_title' => $original_name,
            'post_author' => get_current_user_id(),
        ], true);
        if (is_wp_error($document_id)) {
            @unlink($destination);
            return new WP_Error('srlc_document_record', __('ثبت مشخصات سند انجام نشد.', 'sedrazavi-legal-core'), ['status' => 500]);
        }

        update_post_meta($document_id, '_srlc_case_id', $case_id);
        update_post_meta($document_id, '_srlc_storage_name', $stored_name);
        update_post_meta($document_id, '_srlc_original_name', $original_name);
        update_post_meta($document_id, '_srlc_mime', $mime);
        update_post_meta($document_id, '_srlc_size', (int) filesize($destination));
        update_post_meta($document_id, '_srlc_sha256', hash_file('sha256', $destination));
        update_post_meta($document_id, '_srlc_uploaded_at', current_time('mysql', true));
        update_post_meta($document_id, '_srlc_uploaded_by', get_current_user_id());

        return new WP_REST_Response([
            'id' => (int) $document_id,
            'case_id' => $case_id,
            'name' => $original_name,
            'mime' => $mime,
            'size' => (int) filesize($destination),
            'sha256' => hash_file('sha256', $destination),
            'download' => rest_url('srlc/v1/documents/' . (int) $document_id . '/download'),
        ], 201);
    }

    private static function user_can_download($document_id, $user_id) {
        $document = get_post($document_id);
        if (!$document || self::POST_TYPE !== $document->post_type || 'private' !== $document->post_status) { return false; }
        $case_id = absint(get_post_meta($document_id, '_srlc_case_id', true));
        $case = get_post($case_id);
        return $case && 'sr_legal_case' === $case->post_type && SRLC_Access_Control::user_can_view_case($user_id, $case);
    }

    /**
     * Resolve a vault object only when its path, size and SHA-256 metadata agree.
     * This detects accidental corruption or out-of-band modification before bytes
     * are disclosed to an authorized case participant.
     */
    private static function resolve_verified_file($document_id) {
        $stored_name = (string) get_post_meta($document_id, '_srlc_storage_name', true);
        if (!$stored_name || basename($stored_name) !== $stored_name || !preg_match('/\\A[a-f0-9]{48}\\.(pdf|doc|docx|jpg|jpeg|png)\\z/', $stored_name)) {
            return new WP_Error('srlc_document_path', __('مسیر سند معتبر نیست.', 'sedrazavi-legal-core'), ['status' => 404]);
        }
        $directory = self::storage_directory();
        if (is_wp_error($directory)) { return $directory; }
        $path = trailingslashit($directory) . $stored_name;
        if (!is_file($path) || !is_readable($path)) {
            return new WP_Error('srlc_document_missing', __('فایل سند پیدا نشد.', 'sedrazavi-legal-core'), ['status' => 404]);
        }
        $expected_size = absint(get_post_meta($document_id, '_srlc_size', true));
        $expected_hash = strtolower((string) get_post_meta($document_id, '_srlc_sha256', true));
        $actual_size = filesize($path);
        if (!$expected_size || false === $actual_size || $expected_size !== (int) $actual_size || !preg_match('/\\A[a-f0-9]{64}\\z/', $expected_hash)) {
            return new WP_Error('srlc_document_integrity', __('یکپارچگی سند قابل تأیید نیست.', 'sedrazavi-legal-core'), ['status' => 500]);
        }
        $actual_hash = hash_file('sha256', $path);
        if (!$actual_hash || !hash_equals($expected_hash, strtolower($actual_hash))) {
            return new WP_Error('srlc_document_integrity', __('یکپارچگی سند تأیید نشد؛ دانلود متوقف شد.', 'sedrazavi-legal-core'), ['status' => 500]);
        }
        return $path;
    }

    public static function prepare_download($request) {
        $document_id = absint($request['document_id']);
        if (!self::user_can_download($document_id, get_current_user_id())) {
            return new WP_Error('srlc_document_forbidden', __('دسترسی به سند مجاز نیست.', 'sedrazavi-legal-core'), ['status' => 403]);
        }
        $path = self::resolve_verified_file($document_id);
        if (is_wp_error($path)) { return $path; }
        return new WP_REST_Response(['_srlc_private_stream' => true, 'document_id' => $document_id], 200);
    }

    public static function serve_download($served, $result, $request, $server) {
        if (0 !== strpos($request->get_route(), '/srlc/v1/documents/') || false === strpos($request->get_route(), '/download')) { return $served; }
        if (!$result instanceof WP_REST_Response) { return $served; }
        $data = $result->get_data();
        if (empty($data['_srlc_private_stream'])) { return $served; }
        $document_id = absint($data['document_id']);
        if (!self::user_can_download($document_id, get_current_user_id())) { return $served; }
        $path = self::resolve_verified_file($document_id);
        if (is_wp_error($path)) {
            status_header(500);
            header('Content-Type: application/json; charset=' . get_option('blog_charset'));
            header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
            echo wp_json_encode(['code' => $path->get_error_code(), 'message' => $path->get_error_message()]);
            return true;
        }

        $name = sanitize_file_name(get_post_meta($document_id, '_srlc_original_name', true));
        $mime = sanitize_mime_type(get_post_meta($document_id, '_srlc_mime', true));
        nocache_headers();
        header('Content-Type: ' . ($mime ?: 'application/octet-stream'));
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: attachment; filename="' . basename($name) . '"; filename*=UTF-8\'\'' . rawurlencode($name));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
        readfile($path);
        return true;
    }

    public static function delete_private_file($post_id) {
        if (self::POST_TYPE !== get_post_type($post_id)) { return; }
        $stored_name = get_post_meta($post_id, '_srlc_storage_name', true);
        if (!$stored_name || basename($stored_name) !== $stored_name) { return; }
        $directory = self::storage_directory();
        if (is_wp_error($directory)) { return; }
        $path = trailingslashit($directory) . $stored_name;
        if (is_file($path)) { @unlink($path); }
    }
}

               AND case_post.post_type IN ({$case_placeholders})
             ORDER BY ID ASC
             LIMIT %d",
            ...array_merge(
                ['attachment'],
                $case_types,
                ['attachment'],
                $relationship_keys,
                $case_types,
                [$limit]
            )
        );
        $items = $wpdb->get_results($sql, ARRAY_A);
        if (!is_array($items)) { return []; }

        // Enrich the inventory without mutating attachment records or files.
        // Never follow a symlink outside the configured uploads directory.
        $uploads = wp_upload_dir();
        $uploads_root = !empty($uploads['basedir']) ? realpath($uploads['basedir']) : false;
        foreach ($items as &$item) {
            $attachment_id = (int) $item['ID'];
            $relative = (string) get_post_meta($attachment_id, '_wp_attached_file', true);
            $item['relative_path'] = $relative;
            $item['file_exists'] = false;
            $item['size_bytes'] = null;
            $item['sha256'] = null;
            $item['integrity_status'] = 'missing';
            $normalized = str_replace('\\', '/', $relative);
            if (!$uploads_root) {
                $item['integrity_status'] = 'uploads_root_unavailable';
                continue;
            }
            if ('' === $normalized) {
                // A missing attachment metadata path is an absent file reference,
                // not a traversal attempt; keep it distinct for remediation reports.
                $item['integrity_status'] = 'missing';
                continue;
            }
            if (false !== strpos($normalized, chr(0)) || preg_match('~(^/|(^|/)\\.\\.?(/|$)|^[A-Za-z]:)~', $normalized)) {
                $item['integrity_status'] = 'invalid_relative_path';
                continue;
            }
            $candidate = trailingslashit($uploads_root) . $normalized;
            $resolved = realpath($candidate);
            $inside_uploads = $resolved && (0 === strpos($resolved, trailingslashit($uploads_root)));
            if ($resolved && !$inside_uploads) {
                $item['integrity_status'] = 'outside_uploads';
                continue;
            }
            if (!$resolved || !is_file($resolved) || !is_readable($resolved)) { continue; }
            $item['file_exists'] = true;
            $size = filesize($resolved);
            $item['size_bytes'] = false === $size ? null : (int) $size;
            if (false === $size) {
                $item['integrity_status'] = 'size_unavailable';
            } elseif ($size > self::MAX_BYTES) {
                $item['integrity_status'] = 'hash_skipped_large';
            } else {
                $hash = hash_file('sha256', $resolved);
                $item['sha256'] = $hash ? strtolower($hash) : null;
                $item['integrity_status'] = $hash ? 'hashed' : 'hash_failed';
            }
        }
        unset($item);
        return $items;
    }

    /**
     * WP-CLI: wp srlc media audit [--limit=500]
     * Read-only inventory of legacy public attachments and their on-disk state.
     */
    public static function cli_audit_legacy_media($args, $assoc_args) {
        $limit = isset($assoc_args['limit']) ? absint($assoc_args['limit']) : 500;
        $items = self::get_legacy_case_attachments($limit);
        if (!$items) {
            WP_CLI::success('No Media Library attachments are currently parented to confidential cases.');
            return;
        }
        WP_CLI::warning(sprintf('Found %d legacy attachment association(s). These files may still be publicly reachable; do not assume they are private.', count($items)));
        foreach ($items as $item) {
            WP_CLI::log(sprintf(
                'attachment_id=%d case_id=%d case_type=%s mime=%s file_exists=%s size_bytes=%s integrity=%s relative_path=%s sha256=%s',
                (int) $item['ID'],
                (int) $item['post_parent'],
                sanitize_key($item['case_post_type']),
                sanitize_mime_type($item['post_mime_type']),
                !empty($item['file_exists']) ? 'yes' : 'no',
                null === $item['size_bytes'] ? 'unknown' : (string) $item['size_bytes'],
                sanitize_key($item['integrity_status']),
                sanitize_text_field((string) $item['relative_path']),
                $item['sha256'] ? sanitize_text_field($item['sha256']) : 'not-computed'
            ));
        }
        WP_CLI::log('Read-only audit only: no files, database rows, or permissions were changed. Hashing is limited to files up to 25 MiB.');
    }

    /**
     * Prevent public Media Library attachments from being associated with a
     * confidential case. This does not make legacy uploads private; existing
     * associations require an explicit migration and storage audit.
     *
     * @param array $data Sanitized post data.
     * @return array
     */
    /**
     * Defense in depth for attachment writes performed by WordPress or plugins.
     * The update is idempotent because a detached attachment has parent ID zero.
     *
     * @param int $attachment_id Attachment post ID.
     */
    /**
     * Reject a Media Library upload when WordPress is told to attach it to a
     * confidential case. The public uploads directory is never a substitute
     * for the private document vault.
     *
     * @param array $file PHP upload array.
     * @return array
     */
    public static function reject_public_case_media_upload($file) {
        if (!is_array($file)) { return $file; }
        $parent_id = 0;
        foreach (['post', 'post_id', 'parent_post_id'] as $key) {
            if (isset($_REQUEST[$key]) && is_scalar($_REQUEST[$key])) {
                $candidate = absint(wp_unslash($_REQUEST[$key]));
                if ($candidate > 0) { $parent_id = $candidate; break; }
            }
        }
        if (!$parent_id) { return $file; }
        $parent = get_post($parent_id);
        if ($parent instanceof WP_Post && 'sr_legal_case' === $parent->post_type) {
            $file['error'] = __('بارگذاری سند پرونده از کتابخانه رسانه عمومی مجاز نیست؛ از خزانه اسناد محرمانه استفاده کنید.', 'sedrazavi-legal-core');
        }
        return $file;
    }

    public static function detach_persisted_public_media_from_cases($attachment_id) {
        $attachment = get_post(absint($attachment_id));
        if (!$attachment || 'attachment' !== $attachment->post_type || empty($attachment->post_parent)) {
            return;
        }
        $parent = get_post((int) $attachment->post_parent);
        if ($parent instanceof WP_Post && 'sr_legal_case' === $parent->post_type) {
            wp_update_post(['ID' => (int) $attachment->ID, 'post_parent' => 0]);
        }
    }

    public static function detach_public_media_from_cases($data, $postarr, $unsanitized_postarr, $update) {
        if (!is_array($data) || 'attachment' !== ($data['post_type'] ?? '') || empty($data['post_parent'])) {
            return $data;
        }
        $parent = get_post(absint($data['post_parent']));
        if ($parent instanceof WP_Post && 'sr_legal_case' === $parent->post_type) {
            $data['post_parent'] = 0;
        }
        return $data;
    }

    public static function register_post_type() {
        register_post_type(self::POST_TYPE, [
            'labels' => ['name' => __('اسناد محرمانه پرونده', 'sedrazavi-legal-core')],
            'public' => false,
            'publicly_queryable' => false,
            'exclude_from_search' => true,
            'show_ui' => false,
            'show_in_rest' => false,
            'supports' => ['title'],
            'capability_type' => ['srlc_document', 'srlc_documents'],
            'map_meta_cap' => false,
            'capabilities' => [
                'edit_post' => 'manage_srlc_documents',
                'read_post' => 'manage_srlc_documents',
                'delete_post' => 'manage_srlc_documents',
                'edit_posts' => 'manage_srlc_documents',
                'edit_others_posts' => 'manage_srlc_documents',
                'publish_posts' => 'manage_srlc_documents',
                'read_private_posts' => 'manage_srlc_documents',
                'delete_posts' => 'manage_srlc_documents',
                'create_posts' => 'manage_srlc_documents',
            ],
        ]);
    }

    public static function register_routes() {
        register_rest_route('srlc/v1', '/cases/(?P<case_id>\d+)/documents', [
            'methods' => WP_REST_Server::CREATABLE,
            'permission_callback' => static function ($request) {
                $case_id = absint($request['case_id']);
                $case = $case_id ? get_post($case_id) : null;
                return is_user_logged_in() && $case && SRLC_Access_Control::user_can_upload_to_case(get_current_user_id(), $case);
            },
            'callback' => [__CLASS__, 'upload_document'],
            'args' => ['case_id' => ['validate_callback' => static function ($value) { return absint($value) > 0; }]],
        ]);
        register_rest_route('srlc/v1', '/documents/(?P<document_id>\d+)/download', [
            'methods' => WP_REST_Server::READABLE,
            'permission_callback' => static function ($request) {
                return is_user_logged_in() && self::user_can_download(absint($request['document_id']), get_current_user_id());
            },
            'callback' => [__CLASS__, 'prepare_download'],
            'args' => ['document_id' => ['validate_callback' => static function ($value) { return absint($value) > 0; }]],
        ]);
    }

    private static function storage_directory() {
        $root = realpath(ABSPATH);
        $web_root = realpath(!empty($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : ABSPATH);
        if (!$root || !$web_root) { return new WP_Error('srlc_storage_root', __('مسیر عمومی سایت یا نصب وردپرس قابل تشخیص نیست.', 'sedrazavi-legal-core')); }

        // Persist the resolved absolute path once. PHP-FPM and WP-CLI can expose
        // different DOCUMENT_ROOT values; recomputing on each request can orphan
        // files during CLI cleanup, scheduled jobs or administrative deletion.
        $directory = (string) get_option('srlc_document_vault_path', '');
        if ('' === $directory) {
            $vault_name = 'srlc-private-vault-' . substr(hash('sha256', $root), 0, 12);
            $directory = dirname(rtrim($web_root, DIRECTORY_SEPARATOR)) . DIRECTORY_SEPARATOR . $vault_name;
            if (!is_dir($directory) && !wp_mkdir_p($directory)) {
                return new WP_Error('srlc_storage_create', __('فضای امن اسناد ایجاد نشد.', 'sedrazavi-legal-core'));
            }
            $resolved = realpath($directory);
            if (!$resolved) { return new WP_Error('srlc_storage_create', __('مسیر خزانه اسناد قابل تشخیص نیست.', 'sedrazavi-legal-core')); }
            update_option('srlc_document_vault_path', $resolved, false);
            $directory = $resolved;
        } else {
            $resolved = realpath($directory);
            if (!$resolved || !is_dir($resolved)) {
                return new WP_Error('srlc_storage_missing', __('مسیر ثبت‌شده خزانه اسناد در دسترس نیست.', 'sedrazavi-legal-core'));
            }
            $directory = $resolved;
        }

        @chmod($directory, 0700);
        $inside_web_root = (0 === strpos($directory . DIRECTORY_SEPARATOR, rtrim($web_root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) || $directory === $web_root);
        $inside_wordpress = (0 === strpos($directory . DIRECTORY_SEPARATOR, rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) || $directory === $root);
        if ($inside_web_root || $inside_wordpress) {
            return new WP_Error('srlc_storage_public', __('مسیر خزانه اسناد خارج از ریشه عمومی وب‌سرور نیست.', 'sedrazavi-legal-core'));
        }
        return $directory;
    }

    /**
     * Reject renamed ZIP files masquerading as Office Open XML documents.
     * No extraction is performed; the archive is inspected in place.
     */
    private static function is_valid_docx($path) {
        if (!class_exists('ZipArchive') || !is_file($path) || !is_readable($path)) { return false; }
        $zip = new ZipArchive();
        if (true !== $zip->open($path, ZipArchive::CHECKCONS)) { return false; }
        $valid = false;
        $total_uncompressed = 0;
        if ($zip->numFiles > 0 && $zip->numFiles <= 1000) {
            $has_content_types = false;
            $has_document = false;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->statIndex($i);
                if (!$entry || !isset($entry['name'], $entry['size'])) { continue; }
                $name = (string) $entry['name'];
                // Reject suspicious archive paths even though entries are never extracted.
                if (false !== strpos($name, chr(0)) || preg_match('~(^/|(^|/)\\.\\.?(/|$)|^[A-Za-z]:)~', $name)) { continue; }
                $total_uncompressed += (int) $entry['size'];
                if ($total_uncompressed > 52428800) { break; }
                if ('[Content_Types].xml' === $name && (int) $entry['size'] > 0) { $has_content_types = true; }
                if ('word/document.xml' === $name && (int) $entry['size'] > 0) { $has_document = true; }
            }
            $valid = $has_content_types && $has_document && $total_uncompressed <= 52428800;
        }
        $zip->close();
        return $valid;
    }

    public static function upload_document($request) {
        $case_id = absint($request['case_id']);
        $case = get_post($case_id);
        if (!$case || 'sr_legal_case' !== $case->post_type || !SRLC_Access_Control::user_can_upload_to_case(get_current_user_id(), $case)) {
            return new WP_Error('srlc_case_forbidden', __('دسترسی به پرونده برای بارگذاری سند مجاز نیست.', 'sedrazavi-legal-core'), ['status' => 403]);
        }
        $files = $request->get_file_params();
        if (empty($files['file']) || !is_array($files['file'])) {
            return new WP_Error('srlc_file_missing', __('فایلی برای بارگذاری ارسال نشده است.', 'sedrazavi-legal-core'), ['status' => 400]);
        }
        $file = $files['file'];
        if (!isset($file['error']) || UPLOAD_ERR_OK !== (int) $file['error'] || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return new WP_Error('srlc_upload_invalid', __('بارگذاری فایل معتبر نیست.', 'sedrazavi-legal-core'), ['status' => 400]);
        }
        if (empty($file['size']) || (int) $file['size'] > self::MAX_BYTES) {
            return new WP_Error('srlc_file_size', __('حجم فایل باید حداکثر ۲۵ مگابایت باشد.', 'sedrazavi-legal-core'), ['status' => 413]);
        }

        $original_name = sanitize_file_name(wp_basename($file['name']));
        $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
        $allowed = [
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword', 'application/CDFV2'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
        ];
        if (!isset($allowed[$extension]) || !class_exists('finfo')) {
            return new WP_Error('srlc_file_type', __('نوع فایل پشتیبانی نمی‌شود.', 'sedrazavi-legal-core'), ['status' => 415]);
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!$mime || !in_array($mime, $allowed[$extension], true)) {
            return new WP_Error('srlc_file_mime', __('محتوای فایل با پسوند آن مطابقت ندارد.', 'sedrazavi-legal-core'), ['status' => 415]);
        }
        if ('docx' === $extension && !self::is_valid_docx($file['tmp_name'])) {
            return new WP_Error('srlc_docx_invalid', __('ساختار داخلی فایل DOCX معتبر نیست.', 'sedrazavi-legal-core'), ['status' => 415]);
        }

        $directory = self::storage_directory();
        if (is_wp_error($directory)) { return $directory; }
        $stored_name = bin2hex(random_bytes(24)) . '.' . $extension;
        $destination = trailingslashit($directory) . $stored_name;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            return new WP_Error('srlc_file_move', __('ذخیره امن فایل انجام نشد.', 'sedrazavi-legal-core'), ['status' => 500]);
        }
        @chmod($destination, 0600);
        $document_id = wp_insert_post([
            'post_type' => self::POST_TYPE,
            'post_status' => 'private',
            'post_title' => $original_name,
            'post_author' => get_current_user_id(),
        ], true);
        if (is_wp_error($document_id)) {
            @unlink($destination);
            return new WP_Error('srlc_document_record', __('ثبت مشخصات سند انجام نشد.', 'sedrazavi-legal-core'), ['status' => 500]);
        }

        update_post_meta($document_id, '_srlc_case_id', $case_id);
        update_post_meta($document_id, '_srlc_storage_name', $stored_name);
        update_post_meta($document_id, '_srlc_original_name', $original_name);
        update_post_meta($document_id, '_srlc_mime', $mime);
        update_post_meta($document_id, '_srlc_size', (int) filesize($destination));
        update_post_meta($document_id, '_srlc_sha256', hash_file('sha256', $destination));
        update_post_meta($document_id, '_srlc_uploaded_at', current_time('mysql', true));
        update_post_meta($document_id, '_srlc_uploaded_by', get_current_user_id());

        return new WP_REST_Response([
            'id' => (int) $document_id,
            'case_id' => $case_id,
            'name' => $original_name,
            'mime' => $mime,
            'size' => (int) filesize($destination),
            'sha256' => hash_file('sha256', $destination),
            'download' => rest_url('srlc/v1/documents/' . (int) $document_id . '/download'),
        ], 201);
    }

    private static function user_can_download($document_id, $user_id) {
        $document = get_post($document_id);
        if (!$document || self::POST_TYPE !== $document->post_type || 'private' !== $document->post_status) { return false; }
        $case_id = absint(get_post_meta($document_id, '_srlc_case_id', true));
        $case = get_post($case_id);
        return $case && 'sr_legal_case' === $case->post_type && SRLC_Access_Control::user_can_view_case($user_id, $case);
    }

    /**
     * Resolve a vault object only when its path, size and SHA-256 metadata agree.
     * This detects accidental corruption or out-of-band modification before bytes
     * are disclosed to an authorized case participant.
     */
    private static function resolve_verified_file($document_id) {
        $stored_name = (string) get_post_meta($document_id, '_srlc_storage_name', true);
        if (!$stored_name || basename($stored_name) !== $stored_name || !preg_match('/\\A[a-f0-9]{48}\\.(pdf|doc|docx|jpg|jpeg|png)\\z/', $stored_name)) {
            return new WP_Error('srlc_document_path', __('مسیر سند معتبر نیست.', 'sedrazavi-legal-core'), ['status' => 404]);
        }
        $directory = self::storage_directory();
        if (is_wp_error($directory)) { return $directory; }
        $path = trailingslashit($directory) . $stored_name;
        if (!is_file($path) || !is_readable($path)) {
            return new WP_Error('srlc_document_missing', __('فایل سند پیدا نشد.', 'sedrazavi-legal-core'), ['status' => 404]);
        }
        $expected_size = absint(get_post_meta($document_id, '_srlc_size', true));
        $expected_hash = strtolower((string) get_post_meta($document_id, '_srlc_sha256', true));
        $actual_size = filesize($path);
        if (!$expected_size || false === $actual_size || $expected_size !== (int) $actual_size || !preg_match('/\\A[a-f0-9]{64}\\z/', $expected_hash)) {
            return new WP_Error('srlc_document_integrity', __('یکپارچگی سند قابل تأیید نیست.', 'sedrazavi-legal-core'), ['status' => 500]);
        }
        $actual_hash = hash_file('sha256', $path);
        if (!$actual_hash || !hash_equals($expected_hash, strtolower($actual_hash))) {
            return new WP_Error('srlc_document_integrity', __('یکپارچگی سند تأیید نشد؛ دانلود متوقف شد.', 'sedrazavi-legal-core'), ['status' => 500]);
        }
        return $path;
    }

    public static function prepare_download($request) {
        $document_id = absint($request['document_id']);
        if (!self::user_can_download($document_id, get_current_user_id())) {
            return new WP_Error('srlc_document_forbidden', __('دسترسی به سند مجاز نیست.', 'sedrazavi-legal-core'), ['status' => 403]);
        }
        $path = self::resolve_verified_file($document_id);
        if (is_wp_error($path)) { return $path; }
        return new WP_REST_Response(['_srlc_private_stream' => true, 'document_id' => $document_id], 200);
    }

    public static function serve_download($served, $result, $request, $server) {
        if (0 !== strpos($request->get_route(), '/srlc/v1/documents/') || false === strpos($request->get_route(), '/download')) { return $served; }
        if (!$result instanceof WP_REST_Response) { return $served; }
        $data = $result->get_data();
        if (empty($data['_srlc_private_stream'])) { return $served; }
        $document_id = absint($data['document_id']);
        if (!self::user_can_download($document_id, get_current_user_id())) { return $served; }
        $path = self::resolve_verified_file($document_id);
        if (is_wp_error($path)) {
            status_header(500);
            header('Content-Type: application/json; charset=' . get_option('blog_charset'));
            header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
            echo wp_json_encode(['code' => $path->get_error_code(), 'message' => $path->get_error_message()]);
            return true;
        }

        $name = sanitize_file_name(get_post_meta($document_id, '_srlc_original_name', true));
        $mime = sanitize_mime_type(get_post_meta($document_id, '_srlc_mime', true));
        nocache_headers();
        header('Content-Type: ' . ($mime ?: 'application/octet-stream'));
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: attachment; filename="' . basename($name) . '"; filename*=UTF-8\'\'' . rawurlencode($name));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
        readfile($path);
        return true;
    }

    public static function delete_private_file($post_id) {
        if (self::POST_TYPE !== get_post_type($post_id)) { return; }
        $stored_name = get_post_meta($post_id, '_srlc_storage_name', true);
        if (!$stored_name || basename($stored_name) !== $stored_name) { return; }
        $directory = self::storage_directory();
        if (is_wp_error($directory)) { return; }
        $path = trailingslashit($directory) . $stored_name;
        if (is_file($path)) { @unlink($path); }
    }
}
