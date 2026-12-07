<?php
/**
 * SedRazavi Client Portal Engine (Part 7)
 * Confidential Client Portal & Case Tracking System
 *
 * @package SedRazavi
 * @version 2.6.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class SedRazavi_Client_Portal {

    public static function init() {
        add_shortcode('sedrazavi_client_portal', [__CLASS__, 'render_shortcode']);
        add_action('wp_ajax_nopriv_sedrazavi_client_auth', [__CLASS__, 'ajax_authenticate']);
        add_action('wp_ajax_sedrazavi_client_auth', [__CLASS__, 'ajax_authenticate']);
        add_action('wp_ajax_nopriv_sedrazavi_client_get_timeline', [__CLASS__, 'ajax_get_timeline']);
        add_action('wp_ajax_sedrazavi_client_get_timeline', [__CLASS__, 'ajax_get_timeline']);
        add_action('wp_ajax_sedrazavi_client_upload_evidence', [__CLASS__, 'ajax_upload_evidence']);
        add_action('wp_ajax_nopriv_sedrazavi_client_download_evidence', [__CLASS__, 'ajax_download_evidence']);
        add_action('wp_ajax_sedrazavi_client_download_evidence', [__CLASS__, 'ajax_download_evidence']);
        add_action('wp_ajax_sedrazavi_client_pay_installment', [__CLASS__, 'ajax_pay_installment']);
    }

    private static function normalize_digits($str) {
        $persian = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹','٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        $latin   = ['0','1','2','3','4','5','6','7','8','9','0','1','2','3','4','5','6','7','8','9'];
        return preg_replace('/[^0-9a-zA-Z]/', '', str_replace($persian, $latin, (string) $str));
    }

    private static function issue_portal_token($case_id) {
        $token = bin2hex(random_bytes(24));
        set_transient('sr_portal_sess_' . $token, [
            'case_id'    => (int) $case_id,
            'ip_hash'    => hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1') . wp_salt('auth')),
            'issued_at'  => time(),
        ], 2 * HOUR_IN_SECONDS);
        return $token;
    }

    private static function verify_portal_access($case_id, $token = '') {
        $case_id = absint($case_id);
        if (!$case_id) {
            return false;
        }
        $case = get_post($case_id);
        if (!$case || !in_array($case->post_type, ['sedrazavi_case', 'sedrazavi_dashboard', 'case'], true)) {
            return false;
        }

        if (is_user_logged_in()) {
            $uid = get_current_user_id();
            if (class_exists('SedRazavi_Case_Data_Service')
                ? SedRazavi_Case_Data_Service::can_user_access_case($case, $uid)
                : (current_user_can('manage_options')
                    || current_user_can('sedrazavi_manage_cases')
                    || (int) $case->post_author === $uid
                    || (int) get_post_meta($case_id, '_sedrazavi_client_user_id', true) === $uid
                    || (int) get_post_meta($case_id, '_client_user_id', true) === $uid
                    || (int) get_post_meta($case_id, '_sedrazavi_assigned_lawyer_id', true) === $uid)) {
                return $case;
            }
        }

        if (!empty($token) && preg_match('/^[a-f0-9]{48}$/', $token)) {
            $session = get_transient('sr_portal_sess_' . $token);
            $ip_hash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1') . wp_salt('auth'));
            if (is_array($session) && (int) $session['case_id'] === $case_id && hash_equals((string) $session['ip_hash'], $ip_hash)) {
                return $case;
            }
        }

        return false;
    }

    /**
     * احراز هویت موکل با شماره همراه و کد پرونده + رمز یا کد ملی
     */
    public static function ajax_authenticate() {
        check_ajax_referer('sedrazavi_client_nonce', 'security');

        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $rate_key = 'sr_client_portal_rl_' . md5($ip . wp_salt('auth'));
        $attempts = (int) get_transient($rate_key);
        if ($attempts >= 5) {
            wp_send_json_error(['message' => 'تعداد تلاش‌های ناموفق بیش از حد مجاز بوده است. لطفاً ۵ دقیقه دیگر تلاش کنید.'], 429);
        }
        set_transient($rate_key, $attempts + 1, 5 * MINUTE_IN_SECONDS);

        $phone       = sanitize_text_field($_POST['phone'] ?? '');
        $case_number = sanitize_text_field($_POST['case_number'] ?? '');
        $password    = sanitize_text_field($_POST['password'] ?? '');

        if (empty($phone) || empty($case_number)) {
            wp_send_json_error(['message' => 'لطفاً شماره همراه و شماره پرونده وکالت را وارد فرمایید.']);
        }

        $cases = get_posts([
            'post_type'      => ['sedrazavi_case', 'sedrazavi_dashboard', 'case'],
            'post_status'    => ['publish', 'private'],
            'posts_per_page' => 1,
            'meta_query'     => [
                [
                    'key'     => '_sedrazavi_case_number',
                    'value'   => $case_number,
                    'compare' => '=',
                ],
            ],
        ]);

        if (empty($cases)) {
            wp_send_json_error(['message' => 'پرونده‌ای با این مشخصات در سامانه محرمانه وکالت یافت نشد.'], 401);
        }

        $case = $cases[0];
        $case_id = $case->ID;
        $stored_phone = self::normalize_digits(get_post_meta($case_id, '_sedrazavi_client_phone', true));
        $input_phone  = self::normalize_digits($phone);

        if (empty($stored_phone) || strlen($input_phone) < 10 || !hash_equals($stored_phone, $input_phone)) {
            wp_send_json_error(['message' => 'پرونده‌ای با این مشخصات در سامانه محرمانه وکالت یافت نشد.'], 401);
        }

        // A logged-in user must already be authorized for this specific case.
        // Knowing a case number and client phone must never grant an authenticated
        // but unrelated account a portal token (IDOR protection).
        $authorized_user = is_user_logged_in() && (bool) self::verify_portal_access($case_id);

        if (is_user_logged_in() && !$authorized_user) {
            wp_send_json_error(['message' => 'حساب کاربری شما به این پرونده دسترسی ندارد.'], 403);
        }

        // Anonymous visitors must prove a second factor configured on the dossier.
        if (!$authorized_user) {
            $stored_pass_hash = (string) get_post_meta($case_id, '_sedrazavi_portal_pass_hash', true);
            $stored_national_id = self::normalize_digits(get_post_meta($case_id, '_sedrazavi_client_national_id', true));

            if (!empty($stored_pass_hash)) {
                if (empty($password) || !wp_check_password($password, $stored_pass_hash)) {
                    wp_send_json_error(['message' => 'رمز عبور یا کد امنیتی پورتال نامعتبر است.'], 401);
                }
            } elseif (!empty($stored_national_id)) {
                $input_sec = self::normalize_digits($password);
                if (empty($input_sec) || !hash_equals($stored_national_id, $input_sec)) {
                    wp_send_json_error(['message' => 'تطابق کد ملی / رمز محرمانه تایید نشد.'], 401);
                }
            } else {
                wp_send_json_error(['message' => 'برای این پرونده رمز ورود پورتال یا کد ملی تنظیم نشده است. لطفاً با دفتر تماس بگیرید.'], 403);
            }
        }

        delete_transient($rate_key);
        $session_token = self::issue_portal_token($case_id);

        wp_send_json_success([
            'case_id'      => $case_id,
            'case_number'  => get_post_meta($case_id, '_sedrazavi_case_number', true),
            'client_name'  => get_post_meta($case_id, '_sedrazavi_client_name', true),
            'court_branch' => get_post_meta($case_id, '_sedrazavi_court_branch', true) ?: '',
            'subject'      => $case->post_title,
            'status'       => get_post_meta($case_id, '_sedrazavi_case_status', true) ?: 'در جریان رسیدگی',
            'next_session' => get_post_meta($case_id, '_sedrazavi_next_session', true) ?: 'در انتظار ابلاغ وقت',
            'total_fee'    => get_post_meta($case_id, '_sedrazavi_total_fee', true) ?: 'توافقی',
            'paid_amount'  => get_post_meta($case_id, '_sedrazavi_paid_amount', true) ?: '۰',
            'token'        => $session_token,
        ]);
    }

    /**
     * دریافت تایم‌لاین واقعی پرونده با احراز مالکیت و توکن نشست
     */
    public static function ajax_get_timeline() {
        check_ajax_referer('sedrazavi_client_nonce', 'security');
        $case_id = absint($_POST['case_id'] ?? 0);
        $token   = sanitize_text_field($_POST['token'] ?? '');

        $case = self::verify_portal_access($case_id, $token);
        if (!$case) {
            wp_send_json_error(['message' => 'دسترسی غیرمجاز یا نشست منقضی شده است.'], 403);
        }

        $timeline = get_post_meta($case->ID, '_sedrazavi_milestones', true);
        wp_send_json_success([
            'case_id'  => $case->ID,
            'timeline' => is_array($timeline) ? $timeline : [],
        ]);
    }

    /**
     * Resolve the explicitly configured private evidence directory.
     * It must already exist, be writable, and resolve outside the public WordPress root.
     */
    private static function private_evidence_dir() {
        if (!defined('SEDRAZAVI_PRIVATE_UPLOAD_DIR')) {
            return false;
        }
        $configured = trim((string) SEDRAZAVI_PRIVATE_UPLOAD_DIR);
        if ($configured === '' || strpos($configured, "\0") !== false) {
            return false;
        }
        $directory = realpath($configured);
        $wordpress_root = realpath(ABSPATH);
        if ($directory === false || $wordpress_root === false || !is_dir($directory) || !is_writable($directory)) {
            return false;
        }
        $directory = wp_normalize_path($directory);
        $wordpress_root = trailingslashit(wp_normalize_path($wordpress_root));
        if ($directory === rtrim($wordpress_root, '/') || strpos(trailingslashit($directory), $wordpress_root) === 0) {
            return false;
        }
        return $directory;
    }

    /**
     * Stream a private evidence object only after rechecking access to its case.
     * Requests carry an opaque key, never a filesystem path.
     */
    public static function ajax_download_evidence() {
        check_ajax_referer('sedrazavi_client_nonce', 'security');
        $case_id = absint($_POST['case_id'] ?? 0);
        $token = sanitize_text_field($_POST['token'] ?? '');
        $key = sanitize_text_field($_POST['document_key'] ?? '');
        if (!preg_match('/^[a-f0-9]{48}$/', $key)) {
            wp_die('درخواست نامعتبر است.', '', ['response' => 400]);
        }
        $case = self::verify_portal_access($case_id, $token);
        if (!$case) {
            wp_die('دسترسی غیرمجاز است.', '', ['response' => 403]);
        }
        $docs = get_post_meta($case->ID, '_sedrazavi_documents', true);
        if (!is_array($docs)) {
            wp_die('مدرک یافت نشد.', '', ['response' => 404]);
        }
        $document = null;
        foreach ($docs as $item) {
            if (is_array($item) && !empty($item['storage_key']) && hash_equals((string) $item['storage_key'], $key)) {
                $document = $item;
                break;
            }
        }
        if (!$document) {
            wp_die('مدرک یافت نشد.', '', ['response' => 404]);
        }
        $directory = self::private_evidence_dir();
        if (!$directory) {
            wp_die('ذخیره‌سازی خصوصی روی سرور پیکربندی نشده است.', '', ['response' => 503]);
        }
        $path = $directory . DIRECTORY_SEPARATOR . $key;
        $real_path = realpath($path);
        if ($real_path === false || is_link($path) || !is_file($real_path)
            || dirname($real_path) !== $directory || !is_readable($real_path)) {
            wp_die('فایل خصوصی در دسترس نیست.', '', ['response' => 404]);
        }
        $mime = !empty($document['mime']) ? $document['mime'] : 'application/octet-stream';
        $filename = !empty($document['title']) ? sanitize_file_name($document['title']) : 'evidence';
        nocache_headers();
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($real_path));
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $filename) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($real_path);
        exit;
    }

    /**
     * آپلود امن مدارک و مستندات پرونده (محدود به کاربر احرازشده و فرمت‌های مجاز)
     */
    public static function ajax_upload_evidence() {
        check_ajax_referer('sedrazavi_client_nonce', 'security');
        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => 'برای بارگذاری مستندات، ورود به حساب کاربری الزامی است.'], 401);
        }

        $case_id = absint($_POST['case_id'] ?? 0);
        $token   = sanitize_text_field($_POST['token'] ?? '');
        $case    = self::verify_portal_access($case_id, $token);
        if (!$case) {
            wp_send_json_error(['message' => 'شما مجوز بارگذاری مدرک برای این پرونده را ندارید.'], 403);
        }

        if (empty($_FILES['evidence_file'])) {
            wp_send_json_error(['message' => 'فایلی برای بارگذاری انتخاب نشده است.'], 400);
        }

        $directory = self::private_evidence_dir();
        if (!$directory) {
            wp_send_json_error(['message' => 'ذخیره‌سازی خصوصی مدارک روی سرور پیکربندی نشده است؛ آپلود غیرفعال شد.'], 503);
        }
        $file = $_FILES['evidence_file'];
        if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['name'], $file['size'])
            || (int) $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            wp_send_json_error(['message' => 'فایل ارسالی معتبر نیست.'], 400);
        }
        $max_bytes = 10 * 1024 * 1024;
        if ((int) $file['size'] < 1 || (int) $file['size'] > $max_bytes
            || !is_file($file['tmp_name']) || filesize($file['tmp_name']) !== (int) $file['size']) {
            wp_send_json_error(['message' => 'حجم فایل نامعتبر است؛ حداکثر حجم مجاز ۱۰ مگابایت است.'], 400);
        }
        $original_name = sanitize_file_name(wp_basename($file['name']));
        $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
        $expected_mimes = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
        ];
        if (!isset($expected_mimes[$extension])) {
            wp_send_json_error(['message' => 'فقط فایل PDF، JPG و PNG مجاز است.'], 400);
        }
        $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
        $detected_mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
        if ($finfo) {
            finfo_close($finfo);
        }
        $wp_filetype = wp_check_filetype_and_ext($file['tmp_name'], $original_name, $expected_mimes);
        if (empty($detected_mime) || $detected_mime !== $expected_mimes[$extension]
            || empty($wp_filetype['type']) || $wp_filetype['type'] !== $expected_mimes[$extension]) {
            wp_send_json_error(['message' => 'محتوای واقعی فایل با پسوند مجاز مطابقت ندارد.'], 400);
        }
        try {
            $storage_key = bin2hex(random_bytes(24));
        } catch (Throwable $error) {
            wp_send_json_error(['message' => 'تولید شناسه امن فایل ناموفق بود.'], 500);
        }
        $destination = $directory . DIRECTORY_SEPARATOR . $storage_key;
        if (file_exists($destination) || is_link($destination) || !move_uploaded_file($file['tmp_name'], $destination)) {
            wp_send_json_error(['message' => 'ذخیره‌سازی خصوصی فایل ناموفق بود.'], 500);
        }
        @chmod($destination, 0600);
        $stored_path = realpath($destination);
        if ($stored_path === false || dirname($stored_path) !== $directory || is_link($destination)) {
            @unlink($destination);
            wp_send_json_error(['message' => 'اعتبارسنجی مسیر ذخیره‌سازی ناموفق بود.'], 500);
        }

        $docs = get_post_meta($case->ID, '_sedrazavi_documents', true);
        if (!is_array($docs)) {
            $docs = [];
        }
        $docs[] = [
            'storage_key' => $storage_key,
            'title'       => $original_name,
            'uploaded_at' => current_time('mysql'),
            'uploaded_by' => get_current_user_id(),
            'mime'        => $detected_mime,
            'size'        => (int) $file['size'],
        ];
        update_post_meta($case->ID, '_sedrazavi_documents', $docs);

        wp_send_json_success(['message' => 'مدرک در فضای خصوصی پرونده ثبت شد.']);
    }

    /**
     * ثبت درخواست پرداخت قسط حق‌الوکاله
     */
    public static function ajax_pay_installment() {
        check_ajax_referer('sedrazavi_client_nonce', 'security');
        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => 'احراز هویت الزامی است.'], 401);
        }

        $case_id = absint($_POST['case_id'] ?? 0);
        $token   = sanitize_text_field($_POST['token'] ?? '');
        $amount  = absint($_POST['amount'] ?? 0);
        $case    = self::verify_portal_access($case_id, $token);
        if (!$case) {
            wp_send_json_error(['message' => 'دسترسی به این پرونده مجاز نیست.'], 403);
        }

        if ($amount < 1000) {
            wp_send_json_error(['message' => 'مبلغ پرداختی نامعتبر است.'], 400);
        }

        wp_send_json_success([
            'case_id' => $case->ID,
            'amount'  => $amount,
            'status'  => 'pending_gateway_redirect',
        ]);
    }

    /**
     * شورت‌کد اختصاصی پورتال موکلین
     */
    public static function render_shortcode($atts) {
        ob_start();
        ?>
        <div id="sedrazavi-client-portal-root" class="sedrazavi-portal-wrapper">
            <div class="p-6 sm:p-8 rounded-3xl bg-white dark:bg-[#0B132B] border border-gray-200 dark:border-gray-800 shadow-xl">
                <div class="flex items-center gap-3 pb-6 border-b border-gray-100 dark:border-gray-800">
                    <div class="w-10 h-10 rounded-xl bg-[#D4AF37]/20 text-[#D4AF37] flex items-center justify-center font-bold">
                        ⚖️
                    </div>
                    <div>
                        <h3 class="text-lg font-bold font-serif text-[#0B132B] dark:text-white">درگاه اختصاصی موکلین محترم</h3>
                        <p class="text-xs text-gray-500">مشاهده زنده پرونده و مکاتبه مستقیم با دکتر سیده مریم رضوی</p>
                    </div>
                </div>
                <div class="py-6 text-center text-xs text-gray-500">
                    جهت مشاهده کامل، از منوی بالای سایت وارد «پرتال موکلین» شوید.
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

SedRazavi_Client_Portal::init();