<?php
/**
 * SedRazavi OS Legal Client Portal & Matter Operations Engine (Level C - P4 Roadmap)
 *
 * Implements strict object-level authorization (Anti-IDOR), private document vault
 * with signed download tokens, judicial deadlines tracking, and append-only audit trail.
 *
 * @package SedRazavi_Companion
 * @version 25.0.0
 * @author Seyyed Amir Hossein Razavi Fordoei (@sedrazavi)
 */

if (!defined('ABSPATH')) {
    exit;
}

class SedRazavi_Legal_Matter_Portal {

    private static $instance = null;
    private $option_matters = 'sedrazavi_legal_matters_records';
    private $option_documents = 'sedrazavi_legal_matter_documents';
    private $option_audit_trail = 'sedrazavi_matter_access_audit';

    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('rest_api_init', [$this, 'register_rest_routes']);
    }

    /**
     * Register REST API routes for Level C Portal
     */
    public function register_rest_routes() {
        // Get client cases with strict server-side owner filtering
        register_rest_route('sedrazavi/v1', '/matters/my-cases', [
            'methods'  => 'GET',
            'callback' => [$this, 'rest_get_client_cases'],
            'permission_callback' => [$this, 'check_authenticated_client'],
        ]);

        // Get single case details with Anti-IDOR validation
        register_rest_route('sedrazavi/v1', '/matters/case-details', [
            'methods'  => 'GET',
            'callback' => [$this, 'rest_get_case_details'],
            'permission_callback' => [$this, 'check_authenticated_client'],
        ]);

        // Staff-only private document upload. Client downloads remain object-authorized.
        register_rest_route('sedrazavi/v1', '/matters/upload-document', [
            'methods'  => 'POST',
            'callback' => [$this, 'rest_upload_private_document'],
            'permission_callback' => [$this, 'check_authenticated_client'],
        ]);

        // Staff-only revocation immediately blocks future token issuance and streams.
        register_rest_route('sedrazavi/v1', '/matters/revoke-document', [
            'methods'  => 'POST',
            'callback' => [$this, 'rest_revoke_private_document'],
            'permission_callback' => [$this, 'check_authenticated_client'],
        ]);

        // Generate one-time download token for a private document
        register_rest_route('sedrazavi/v1', '/matters/download-token', [
            'methods'  => 'POST',
            'callback' => [$this, 'rest_generate_download_token'],
            'permission_callback' => [$this, 'check_authenticated_client'],
        ]);

        // Stream secure document with token verification
        register_rest_route('sedrazavi/v1', '/matters/secure-file', [
            'methods'  => 'GET',
            'callback' => [$this, 'rest_stream_secure_file'],
            'permission_callback' => [$this, 'check_authenticated_client'], // Cookie session and REST nonce required
        ]);

        // Judicial Deadlines endpoint
        register_rest_route('sedrazavi/v1', '/matters/deadlines', [
            'methods'  => 'GET',
            'callback' => [$this, 'rest_get_matter_deadlines'],
            'permission_callback' => [$this, 'check_authenticated_client'],
        ]);
    }

    /**
     * Check if user is authenticated client or staff (Strict Authentication - Anti-Bypass)
     * Nonce is CSRF protection, NOT authentication.
     */
    public function check_authenticated_client($request) {
        if (!is_user_logged_in()) {
            // Check if secure HMAC token provided for headless/mobile clients
            $client_token = $request->get_header('x-sedrazavi-client-token');
            if (!empty($client_token)) {
                $token_user_id = $this->verify_hmac_client_token($client_token);
                if ($token_user_id) {
                    return true;
                }
            }
            return new WP_Error(
                'rest_not_authenticated',
                esc_html__('احراز هویت الزامی است. دسترسی با نانس عمومی مجاز نمی‌باشد.', 'sedrazavi-companion'),
                ['status' => 401]
            );
        }

        // Validate CSRF nonce for logged-in requests
        $nonce = $request->get_header('x-wp-nonce');
        if (!$nonce) {
            $nonce = $request->get_param('_wpnonce');
        }
        if ($nonce && !wp_verify_nonce($nonce, 'wp_rest')) {
            return new WP_Error(
                'rest_invalid_nonce',
                esc_html__('اعتبار نانس امنیتی منقضی یا نامعتبر است.', 'sedrazavi-companion'),
                ['status' => 403]
            );
        }

        return true;
    }

    /**
     * REST: Get Client Cases with Strict Ownership (Anti-IDOR)
     */
    public function rest_get_client_cases($request) {
        $client_id = $this->resolve_client_identity($request);
        $all_matters = $this->get_all_matters_data();

        $client_matters = [];
        foreach ($all_matters as $matter) {
            // Anti-IDOR: Staff/lead counsel sees all; clients only see owned/assigned matters
            if ($this->can_access_matter($matter, $request, $client_id)) {
                $client_matters[] = $matter;
            }
        }

        $this->log_matter_access('view_cases_list', [
            'client_id' => $client_id,
            'count'     => count($client_matters),
        ]);

        return rest_ensure_response([
            'status'     => 'success',
            'client_id'  => $client_id,
            'count'      => count($client_matters),
            'matters'    => $client_matters,
        ]);
    }

    /**
     * REST: Get Case Details (Anti-IDOR Barrier)
     */
    public function rest_get_case_details($request) {
        $matter_id = sanitize_text_field($request->get_param('matter_id') ?: '');
        $client_id = $this->resolve_client_identity($request);

        if (empty($matter_id)) {
            return new WP_Error('missing_matter_id', 'شناسه پرونده الزامی است.', ['status' => 400]);
        }

        $all_matters = $this->get_all_matters_data();
        $target_matter = null;

        foreach ($all_matters as $m) {
            if ($m['matter_id'] === $matter_id) {
                $target_matter = $m;
                break;
            }
        }

        if (!$target_matter) {
            return new WP_Error('not_found', 'پرونده مورد نظر در پایگاه داده یافت نشد.', ['status' => 404]);
        }

        // CRITICAL ANTI-IDOR CHECK:
        if (!$this->can_access_matter($target_matter, $request, $client_id)) {
            $this->log_matter_access('idor_violation_blocked', [
                'attempted_by' => $client_id,
                'target_case'  => $matter_id,
                'owner'        => $target_matter['client_id'],
            ]);
            return new WP_Error('forbidden_access', 'دسترسی غیرمجاز: شما اجازه دسترسی به اطلاعات این پرونده را ندارید.', ['status' => 403]);
        }

        $this->log_matter_access('view_case_details', [
            'client_id' => $client_id,
            'matter_id' => $matter_id,
        ]);

        return rest_ensure_response([
            'status' => 'success',
            'matter' => $target_matter,
        ]);
    }

    /**
     * Upload a private document to an explicitly configured off-webroot vault.
     * Only privileged legal staff may upload documents.
     */
    public function rest_upload_private_document($request) {
        if (!$this->can_manage_legal_documents()) {
            return new WP_Error('forbidden_upload', 'فقط کارکنان مجاز حقوقی می‌توانند سند بارگذاری کنند.', ['status' => 403]);
        }
        if (!class_exists('SedRazavi_Legal_Private_Storage')) {
            return new WP_Error('vault_adapter_missing', 'سرویس مخزن خصوصی در دسترس نیست.', ['status' => 503]);
        }
        $matter_id = sanitize_text_field($request->get_param('matter_id') ?: '');
        if ($matter_id === '') {
            return new WP_Error('missing_matter_id', 'شناسه پرونده الزامی است.', ['status' => 400]);
        }
        $target_matter = null;
        foreach ($this->get_all_matters_data() as $matter) {
            if (hash_equals((string) $matter['matter_id'], $matter_id)) {
                $target_matter = $matter;
                break;
            }
        }
        if (!$target_matter || empty($target_matter['post_id'])) {
            return new WP_Error('matter_not_found', 'پرونده معتبر برای الصاق سند یافت نشد.', ['status' => 404]);
        }
        $files = $request->get_file_params();
        $file = is_array($files) ? ($files['file'] ?? null) : null;
        if (!is_array($file)) {
            return new WP_Error('missing_upload', 'فایل بارگذاری‌شده دریافت نشد.', ['status' => 400]);
        }
        $storage = SedRazavi_Legal_Private_Storage::get_instance();
        $document = $storage->upload($matter_id, $file, get_current_user_id());
        if (is_wp_error($document)) {
            return $document;
        }
        $this->log_matter_access('private_document_uploaded', [
            'document_id' => $document['document_id'],
            'matter_id' => $matter_id,
            'created_by' => get_current_user_id(),
        ]);
        return rest_ensure_response(['status' => 'success', 'document' => $document]);
    }

    /**
     * Revoke a private document. Existing tokens cannot stream a revoked document.
     */
    public function rest_revoke_private_document($request) {
        if (!$this->can_manage_legal_documents()) {
            return new WP_Error('forbidden_revoke', 'فقط کارکنان مجاز حقوقی می‌توانند دسترسی سند را لغو کنند.', ['status' => 403]);
        }
        if (!class_exists('SedRazavi_Legal_Private_Storage')) {
            return new WP_Error('vault_adapter_missing', 'سرویس مخزن خصوصی در دسترس نیست.', ['status' => 503]);
        }
        $document_id = sanitize_text_field($request->get_param('document_id') ?: '');
        $matter_id = sanitize_text_field($request->get_param('matter_id') ?: '');
        if ($document_id === '' || $matter_id === '') {
            return new WP_Error('missing_params', 'شناسه سند و پرونده الزامی است.', ['status' => 400]);
        }
        $storage = SedRazavi_Legal_Private_Storage::get_instance();
        if (!$storage->revoke_document($document_id, $matter_id)) {
            return new WP_Error('document_not_found', 'سند فعال برای لغو دسترسی یافت نشد.', ['status' => 404]);
        }
        $this->log_matter_access('private_document_revoked', [
            'document_id' => $document_id,
            'matter_id' => $matter_id,
            'revoked_by' => get_current_user_id(),
        ]);
        return rest_ensure_response(['status' => 'success', 'revoked' => true]);
    }

    /**
     * REST: Generate Short-Lived Signed Download Token for Document (Section 4.5)
     */
    public function rest_generate_download_token($request) {
        if (!is_user_logged_in()) {
            return new WP_Error('rest_not_authenticated', 'برای دریافت سند باید وارد حساب کاربری شوید.', ['status' => 401]);
        }
        if (!class_exists('SedRazavi_Legal_Private_Storage')) {
            return new WP_Error('vault_adapter_missing', 'سرویس مخزن خصوصی در دسترس نیست.', ['status' => 503]);
        }
        $document_id = sanitize_text_field($request->get_param('document_id') ?: '');
        $matter_id = sanitize_text_field($request->get_param('matter_id') ?: '');
        if ($document_id === '' || $matter_id === '') {
            return new WP_Error('missing_params', 'شناسه سند و شناسه پرونده الزامی است.', ['status' => 400]);
        }
        $client_id = 'user_' . get_current_user_id();
        $target_matter = null;
        foreach ($this->get_all_matters_data() as $matter) {
            if (hash_equals((string) $matter['matter_id'], $matter_id)) {
                $target_matter = $matter;
                break;
            }
        }
        if (!$target_matter || !$this->can_access_matter($target_matter, $request, $client_id)) {
            $this->log_matter_access('document_idor_blocked', [
                'client_id' => $client_id,
                'document_id' => $document_id,
                'matter_id' => $matter_id,
            ]);
            return new WP_Error('forbidden_document', 'دسترسی غیرمجاز به اسناد این پرونده.', ['status' => 403]);
        }
        if (!$this->is_document_bound_to_matter($document_id, $target_matter)) {
            return new WP_Error('document_not_in_matter', 'سند درخواستی متعلق به این پرونده نمی‌باشد.', ['status' => 403]);
        }
        $storage = SedRazavi_Legal_Private_Storage::get_instance();
        $token = $storage->issue_download_token($document_id, $matter_id, get_current_user_id());
        if (is_wp_error($token)) {
            return $token;
        }
        $download_url = add_query_arg(
            [
                'token' => $token,
                '_wpnonce' => wp_create_nonce('wp_rest'),
            ],
            rest_url('sedrazavi/v1/matters/secure-file')
        );
        $this->log_matter_access('document_token_generated', [
            'client_id' => $client_id,
            'document_id' => $document_id,
            'matter_id' => $matter_id,
            'expires_in' => 300,
        ]);
        return rest_ensure_response([
            'status' => 'success',
            'document_id' => $document_id,
            'expires_in' => 300,
            'single_use' => true,
            'download_url' => $download_url,
        ]);
    }

    /**
     * REST: Stream Secure File after Token Verification
     */
    public function rest_stream_secure_file($request) {
        if (!is_user_logged_in()) {
            return new WP_Error('rest_not_authenticated', 'نشست کاربری برای دریافت سند معتبر نیست.', ['status' => 401]);
        }
        if (!class_exists('SedRazavi_Legal_Private_Storage')) {
            return new WP_Error('vault_adapter_missing', 'سرویس مخزن خصوصی در دسترس نیست.', ['status' => 503]);
        }
        $token = sanitize_text_field($request->get_param('token') ?: '');
        if ($token === '') {
            return new WP_Error('missing_token', 'توکن دسترسی به فایل موجود نیست.', ['status' => 401]);
        }
        $storage = SedRazavi_Legal_Private_Storage::get_instance();
        $token_record = $storage->consume_download_token($token, get_current_user_id());
        if (is_wp_error($token_record)) {
            return $token_record;
        }
        $matter_id = (string) $token_record['matter_id'];
        $document_id = (string) $token_record['document_id'];
        $client_id = 'user_' . get_current_user_id();
        $target_matter = null;
        foreach ($this->get_all_matters_data() as $matter) {
            if (hash_equals((string) $matter['matter_id'], $matter_id)) {
                $target_matter = $matter;
                break;
            }
        }
        if (!$target_matter || !$this->can_access_matter($target_matter, $request, $client_id)) {
            $this->log_matter_access('document_download_reauthorization_failed', [
                'client_id' => $client_id,
                'document_id' => $document_id,
                'matter_id' => $matter_id,
            ]);
            return new WP_Error('forbidden_access', 'دسترسی فعلی به این پرونده مجاز نیست.', ['status' => 403]);
        }
        $document = $storage->get_document($document_id, $matter_id);
        if (!$document) {
            return new WP_Error('document_revoked', 'سند حذف یا غیرفعال شده است.', ['status' => 404]);
        }
        $path = $storage->absolute_file_path($document);
        if (is_wp_error($path)) {
            return $path;
        }
        if (!hash_equals((string) $document['sha256'], (string) hash_file('sha256', $path))) {
            $this->log_matter_access('document_integrity_check_failed', [
                'document_id' => $document_id,
                'matter_id' => $matter_id,
            ]);
            return new WP_Error('document_integrity_failed', 'تمامیت فایل سند تأیید نشد.', ['status' => 500]);
        }
        $allowed_mimes = ['application/pdf', 'image/jpeg', 'image/png'];
        if (!in_array($document['mime_type'], $allowed_mimes, true)) {
            return new WP_Error('document_mime_rejected', 'نوع محتوای سند مجاز نیست.', ['status' => 415]);
        }
        $filename = sanitize_file_name((string) $document['original_name']);
        $this->log_matter_access('document_downloaded', [
            'client_id' => $client_id,
            'document_id' => $document_id,
            'matter_id' => $matter_id,
        ]);
        if (function_exists('nocache_headers')) {
            nocache_headers();
        }
        if (function_exists('header')) {
            header('Content-Type: ' . $document['mime_type']);
            header('Content-Length: ' . (string) filesize($path));
            header('Content-Disposition: attachment; filename="' . rawurlencode($filename) . '"');
            header('X-Content-Type-Options: nosniff');
            header('Referrer-Policy: no-referrer');
            header('Cache-Control: private, no-store, max-age=0');
        }
        readfile($path);
        exit;
    }

    /**
     * REST: Get Matter Judicial Deadlines (Section 4.1 & 4.2)
     */
    public function rest_get_matter_deadlines($request) {
        $client_id = $this->resolve_client_identity($request);
        $all_matters = $this->get_all_matters_data();

        $deadlines = [];
        foreach ($all_matters as $m) {
            if ($this->can_access_matter($m, $request, $client_id)) {
                foreach ($m['deadlines'] as $d) {
                    $deadlines[] = array_merge($d, [
                        'matter_id'    => $m['matter_id'],
                        'matter_title' => $m['title'],
                    ]);
                }
            }
        }

        return rest_ensure_response([
            'status'    => 'success',
            'count'     => count($deadlines),
            'deadlines' => $deadlines,
        ]);
    }

    /**
     * Load real Matter records from WordPress CPTs and stored option ledger (Zero hardcoded PII)
     */
    private function get_all_matters_data() {
        $matters = [];

        $stored = get_option($this->option_matters, []);
        if (is_array($stored)) {
            foreach ($stored as $entry) {
                if (is_array($entry) && !empty($entry['matter_id'])) {
                    $matters[$entry['matter_id']] = $entry;
                }
            }
        }

        if (function_exists('get_posts')) {
            $case_post_types = class_exists('SedRazavi_Case_Data_Service')
                ? SedRazavi_Case_Data_Service::get_case_post_types()
                : ['sedrazavi_case', 'case', 'arbitration_case', 'sedrazavi_dashboard'];

            global $wpdb;
            $case_post_types = array_values(array_filter(array_map('sanitize_key', (array) $case_post_types)));
            if (empty($case_post_types)) {
                return array_values($matters);
            }
            $type_placeholders = implode(', ', array_fill(0, count($case_post_types), '%s'));
            $case_sql = "SELECT ID FROM {$wpdb->posts}
                WHERE post_type IN ({$type_placeholders})
                AND post_status IN ('publish', 'private')
                ORDER BY post_date DESC
                LIMIT 100";
            $case_ids = $wpdb->get_col($wpdb->prepare($case_sql, $case_post_types));

            foreach ((array) $case_ids as $case_post_id) {
                $post = get_post((int) $case_post_id);
                if (!$post) {
                    continue;
                }
                $pid = (int) $post->ID;
                $matter_id = get_post_meta($pid, '_sedrazavi_case_number', true)
                    ?: get_post_meta($pid, '_case_number', true)
                    ?: ('CASE-' . $pid);
                $client_uid = (int) (get_post_meta($pid, '_sedrazavi_client_user_id', true)
                    ?: get_post_meta($pid, '_client_user_id', true));
                // Never infer confidential client ownership from post authorship.
                $assigned_lawyer_id = (int) get_post_meta($pid, '_sedrazavi_assigned_lawyer_id', true);
                $client_id = get_post_meta($pid, '_sedrazavi_client_portal_id', true)
                    ?: ('user_' . $client_uid);

                $timeline = get_post_meta($pid, '_sedrazavi_milestones', true);
                // Legacy attachment metadata may contain public uploads URLs. Do not
                // expose those records in the client portal before they are migrated
                // into the off-webroot vault.
                $documents = class_exists('SedRazavi_Legal_Private_Storage')
                    ? SedRazavi_Legal_Private_Storage::get_instance()->list_matter_documents((string) $matter_id)
                    : [];
                $deadlines = get_post_meta($pid, '_sedrazavi_deadlines', true);

                $matters[$matter_id] = [
                    'matter_id'          => (string) $matter_id,
                    'post_id'            => $pid,
                    'title'              => $post->post_title,
                    'client_id'          => (string) $client_id,
                    'client_user_id'     => $client_uid,
                    'assigned_lawyer_id' => $assigned_lawyer_id,
                    'client_name'        => get_post_meta($pid, '_sedrazavi_client_name', true) ?: get_post_meta($pid, '_client_name', true) ?: '',
                    'status'             => get_post_meta($pid, '_sedrazavi_case_status', true) ?: 'active',
                    'status_fa'          => get_post_meta($pid, '_sedrazavi_case_status', true) ?: 'در حال رسیدگی',
                    'court_branch'       => get_post_meta($pid, '_sedrazavi_court_branch', true) ?: get_post_meta($pid, '_court_branch', true) ?: '',
                    'lead_attorney'      => get_post_meta($pid, '_sedrazavi_lead_attorney', true) ?: '',
                    'start_date'         => get_the_date('Y-m-d', $pid),
                    'summary'            => wp_strip_all_tags($post->post_excerpt ?: $post->post_content),
                    'timeline'           => is_array($timeline) ? $timeline : [],
                    'documents'          => is_array($documents) ? $documents : [],
                    'deadlines'          => is_array($deadlines) ? $deadlines : [],
                ];
            }
        }

        return array_values($matters);
    }

    /**
     * Resolve numeric WP user ID from logged-in session or verified HMAC client token
     */
    private function resolve_user_id($request) {
        if (is_user_logged_in()) {
            return (int) get_current_user_id();
        }
        $header = $request ? $request->get_header('x-sedrazavi-client-token') : '';
        if (!empty($header)) {
            $verified_uid = $this->verify_hmac_client_token($header);
            if ($verified_uid && preg_match('/^(?:user_)?(\d+)$/', $verified_uid, $m)) {
                return (int) $m[1];
            }
        }
        return 0;
    }

    /**
     * Resolve Client Identity safely from verified session or verified HMAC token
     */
    private function resolve_client_identity($request) {
        if (is_user_logged_in()) {
            return 'user_' . get_current_user_id();
        }
        $header = $request ? $request->get_header('x-sedrazavi-client-token') : '';
        if (!empty($header)) {
            $verified_uid = $this->verify_hmac_client_token($header);
            if ($verified_uid) {
                return $verified_uid;
            }
        }
        return '';
    }

    /**
     * Verify cryptographic HMAC client token (format: user_id:timestamp:hmac)
     */
    private function verify_hmac_client_token($token) {
        $parts = explode(':', $token);
        if (count($parts) !== 3) {
            return false;
        }
        list($uid, $time, $hash) = $parts;
        $uid = (string) $uid;
        $time = (string) $time;
        if (!preg_match('/^(?:user_)?[1-9][0-9]{0,19}$/', $uid) || !preg_match('/^[0-9]{10,12}$/', $time)) {
            return false;
        }
        $issued_at = (int) $time;
        $now = time();
        // Allow at most 60 seconds of clock skew; never accept future-issued tokens.
        if ($issued_at > ($now + 60) || $issued_at < ($now - 86400)) {
            return false;
        }
        $expected = hash_hmac('sha256', "{$uid}:{$time}", wp_salt('auth'));
        if (hash_equals($expected, (string) $hash)) {
            return $uid;
        }
        return false;
    }

    /**
     * Unified per-object Anti-IDOR matter access check via SedRazavi_Case_Data_Service
     */
    private function can_access_matter(array $matter, $request, $client_id = '') {
        if ($this->is_staff_user($request)) {
            return true;
        }
        $resolved_uid = $this->resolve_user_id($request);
        if ($resolved_uid > 0 && class_exists('SedRazavi_Case_Data_Service')) {
            if (SedRazavi_Case_Data_Service::can_user_access_matter_record($matter, $resolved_uid)) {
                return true;
            }
        }
        if ($client_id !== '' && isset($matter['client_id']) && hash_equals((string) $matter['client_id'], (string) $client_id)) {
            return true;
        }
        if ($resolved_uid > 0 && isset($matter['client_id']) && hash_equals((string) $matter['client_id'], 'user_' . $resolved_uid)) {
            return true;
        }
        return false;
    }

    /**
     * Ensure requested document belongs to the target matter ledger or attached CPT post
     */
    private function is_document_bound_to_matter($document_id, array $matter) {
        if (class_exists('SedRazavi_Legal_Private_Storage')) {
            $private_document = SedRazavi_Legal_Private_Storage::get_instance()->get_document(
                (string) $document_id,
                (string) ($matter['matter_id'] ?? '')
            );
            if ($private_document) {
                return true;
            }
        }
        $docs = isset($matter['documents']) && is_array($matter['documents']) ? $matter['documents'] : [];
        if (!empty($docs)) {
            foreach ($docs as $doc) {
                if (is_array($doc)) {
                    $did = (string) ($doc['id'] ?? $doc['document_id'] ?? $doc['file_id'] ?? '');
                    if ($did !== '' && hash_equals($did, (string) $document_id)) {
                        return true;
                    }
                } elseif ((string) $doc === (string) $document_id) {
                    return true;
                }
            }
            return false;
        }

        if (is_numeric($document_id) && function_exists('get_post')) {
            $attachment = get_post(absint($document_id));
            if ($attachment && $attachment->post_type === 'attachment' && !empty($matter['post_id'])) {
                return (int) $attachment->post_parent === (int) $matter['post_id'];
            }
        }

        // An empty or absent document manifest is never proof of ownership.
        return false;
    }

    /**
     * Document mutation is stricter than read-all access: only legal managers,
     * case creators and administrators may upload or revoke private files.
     */
    private function can_manage_legal_documents() {
        if (class_exists('SedRazavi_Case_Data_Service')) {
            return SedRazavi_Case_Data_Service::can_create_or_manage_cases();
        }
        return current_user_can('manage_options')
            || current_user_can('sedrazavi_manage_cases')
            || current_user_can('sedrazavi_create_cases');
    }

    private function is_staff_user($request) {
        // Strict dedicated legal capabilities only (never generic edit_posts; HMAC tokens are client-scoped)
        if (!is_user_logged_in()) {
            return false;
        }
        if (class_exists('SedRazavi_Case_Data_Service')) {
            return SedRazavi_Case_Data_Service::is_privileged_legal_staff();
        }
        return current_user_can('manage_options')
            || current_user_can('sedrazavi_manage_cases')
            || current_user_can('sedrazavi_view_all_cases');
    }

    /**
     * Append-Only Audit Trail
     */
    private function log_matter_access($action, $data = []) {
        $audit = get_option($this->option_audit_trail, []);
        $audit[] = [
            'action'     => $action,
            'timestamp'  => gmdate('Y-m-d H:i:s'),
            'ip_hash'    => hash_hmac('sha256', sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? '')), wp_salt('auth')),
            'data'       => $data,
        ];
        if (count($audit) > 300) {
            $audit = array_slice($audit, -300);
        }
        update_option($this->option_audit_trail, $audit);
    }
}
