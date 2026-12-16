<?php
/**
 * ماژول همگام‌سازی ورود با موبایل، سامانه Digits و ارتباط مستقیم موکلان
 * Module: OTP Mobile Authentication & Guest Instant Callback Engine
 * 
 * @package SedRazavi_Addons
 * @author Dr. Seyedeh Maryam Razavi
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * ۱. ایجاد جدول اختصاصی درخواست‌های تماس فوری مراجعین مهمان
 */
function sedrazavi_create_callbacks_table() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'sedrazavi_quick_callbacks';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        tracking_code varchar(30) NOT NULL,
        client_name varchar(100) DEFAULT '',
        phone_number varchar(20) NOT NULL,
        legal_topic varchar(100) DEFAULT 'مشاوره فوری',
        notes text DEFAULT '',
        status varchar(30) DEFAULT 'pending',
        ip_address varchar(45) DEFAULT '',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY phone_idx (phone_number),
        KEY tracking_idx (tracking_code)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);

    $rate_table = $wpdb->prefix . 'sedrazavi_addons_rate_limits';
    $rate_sql = "CREATE TABLE {$rate_table} (
        bucket_key char(64) NOT NULL,
        window_started bigint(20) unsigned NOT NULL,
        hits int(10) unsigned NOT NULL DEFAULT 0,
        expires_at bigint(20) unsigned NOT NULL,
        PRIMARY KEY  (bucket_key),
        KEY expires_at (expires_at)
    ) $charset_collate;";
    dbDelta($rate_sql);
}
add_action('after_setup_theme', 'sedrazavi_create_callbacks_table');

/**
 * ۲. ثبت مسیرهای اختصاصی REST API جهت ارتباط بدون ثبت‌نام و ورود OTP
 */
add_action('rest_api_init', function () {
    // اندپوینت ثبت درخواست تماس فوری مراجعین بدون نیاز به حساب کاربری
    register_rest_route('sedrazavi/v1', '/quick-callback', array(
        'methods' => 'POST',
        'callback' => 'sedrazavi_api_handle_quick_callback',
        'permission_callback' => '__return_true',
    ));

    // اندپوینت ارسال کد تایید یکبار مصرف (سازگار با ملی‌پیامک و کاوه‌نگار)
    register_rest_route('sedrazavi/v1', '/otp/send', array(
        'methods' => 'POST',
        'callback' => 'sedrazavi_api_handle_otp_send',
        'permission_callback' => '__return_true',
    ));

    // اندپوینت اعتبارسنجی کد پیامک و ورود/عضویت خودکار کاربر در وردپرس
    register_rest_route('sedrazavi/v1', '/otp/verify', array(
        'methods' => 'POST',
        'callback' => 'sedrazavi_api_handle_otp_verify',
        'permission_callback' => '__return_true',
    ));
});

function sedrazavi_normalize_iran_phone($raw_phone) {
    $persian = array('۰','۱','۲','۳','۴','۵','۶','۷','۸','۹','٠','١','٢','٣','٤','٥','٦','٧','٨','٩');
    $latin   = array('0','1','2','3','4','5','6','7','8','9','0','1','2','3','4','5','6','7','8','9');
    $digits = preg_replace('/\D/', '', str_replace($persian, $latin, (string) $raw_phone));
    if (strpos($digits, '989') === 0) {
        $digits = '0' . substr($digits, 2);
    } elseif (strlen($digits) === 10 && strpos($digits, '9') === 0) {
        $digits = '0' . $digits;
    }
    return $digits;
}

/**
 * Atomic IP/scope rate limiter for public Addons endpoints.
 * Returns false on both limit exhaustion and database failure (fail closed).
 */
if (!function_exists('sedrazavi_addons_rate_limit_check')) {
    function sedrazavi_addons_rate_limit_check($scope, $limit, $window_seconds) {
        global $wpdb;
        $table = $wpdb->prefix . 'sedrazavi_addons_rate_limits';
        $now = time();
        $window = max(1, absint($window_seconds));
        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : 'unknown';
        $bucket = hash_hmac('sha256', sanitize_key($scope) . '|' . $ip, wp_salt('auth'));
        $expires = $now + $window;
        $sql = $wpdb->prepare(
            "INSERT INTO {$table} (bucket_key, window_started, hits, expires_at)
             VALUES (%s, %d, 1, %d)
             ON DUPLICATE KEY UPDATE
             hits = IF(expires_at <= %d, 1, hits + 1),
             window_started = IF(expires_at <= %d, VALUES(window_started), window_started),
             expires_at = IF(expires_at <= %d, VALUES(expires_at), expires_at)",
            $bucket, $now, $expires, $now, $now, $now
        );
        if ($wpdb->query($sql) === false) {
            error_log('[SedRazavi Addons] Atomic rate limiter failed: ' . $wpdb->last_error);
            return false;
        }
        $hits = $wpdb->get_var($wpdb->prepare(
            "SELECT hits FROM {$table} WHERE bucket_key = %s LIMIT 1",
            $bucket
        ));
        return $hits !== null && (int) $hits > 0 && (int) $hits <= absint($limit);
    }
}

/**
 * مدیریت درخواست تماس فوری مراجعین بدون نیاز به ساخت حساب
 */
function sedrazavi_api_handle_quick_callback($request) {
    global $wpdb;

    if (function_exists('sedrazavi_addons_rate_limit_check') && !sedrazavi_addons_rate_limit_check('quick_callback', 5, 300)) {
        return new WP_Error('rate_limited', 'تعداد درخواست‌های تماس بیش از حد مجاز است. لطفاً چند دقیقه بعد تلاش کنید.', array('status' => 429));
    }

    $params = $request->get_json_params();
    if (!is_array($params)) {
        $params = $request->get_params();
    }

    if (!empty($params['sr_website_trap']) || !empty($params['website'])) {
        return new WP_Error('spam_detected', 'درخواست نامعتبر تشخیص داده شد.', array('status' => 403));
    }

    $phone = sedrazavi_normalize_iran_phone($params['phone'] ?? '');
    $name  = sanitize_text_field($params['name'] ?? 'مراجع محترم');
    $topic = sanitize_text_field($params['topic'] ?? 'مشاوره فوری تلفنی');
    $notes = sanitize_textarea_field($params['notes'] ?? '');

    // اعتبارسنجی شماره موبایل ایران
    if (!preg_match('/^09[0-9]{9}$/', $phone)) {
        return new WP_Error('invalid_phone', 'شماره موبایل وارد شده معتبر نمی‌باشد.', array('status' => 400));
    }

    $tracking_code = 'CB-' . wp_rand(100000, 999999);
    $table_name = $wpdb->prefix . 'sedrazavi_quick_callbacks';

    $inserted = $wpdb->insert($table_name, array(
        'tracking_code' => $tracking_code,
        'client_name'   => $name,
        'phone_number'  => $phone,
        'legal_topic'   => $topic,
        'notes'         => $notes,
        'ip_address'    => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''),
        'status'        => 'pending',
    ));

    if (!$inserted) {
        return new WP_Error('db_error', 'خطا در ثبت درخواست در پایگاه داده.', array('status' => 500));
    }

    // ارسال پیامک فوری به مدیر دفتر و وکیل جهت پاسخگویی سریع
    sedrazavi_send_admin_sms_alert($phone, $name, $topic, $tracking_code);

    return rest_ensure_response(array(
        'success'       => true,
        'tracking_code' => $tracking_code,
        'message'       => 'درخواست تماس شما با موفقیت ثبت شد. به زودی تماس خواهیم گرفت.'
    ));
}

/**
 * اندپوینت ارسال امن کد OTP پیامکی (بدون افشای کد در پاسخ و با رمزنگاری SHA-256)
 */
function sedrazavi_api_handle_otp_send($request) {
    $params = $request->get_json_params() ?: $request->get_params();
    $phone = sedrazavi_normalize_iran_phone($params['phone'] ?? '');
    if (!function_exists('sedrazavi_addons_rate_limit_check')) {
        return new WP_Error('rate_limit_unavailable', 'سرویس محدودیت ارسال کد در دسترس نیست.', array('status' => 503));
    }

    // Consume the source/IP bucket before validating the phone, then apply the
    // per-phone bucket only to a normalized, syntactically valid Iranian number.
    if (!sedrazavi_addons_rate_limit_check('addons_otp_send', 4, 600)) {
        return new WP_Error('rate_limited', 'سقف ارسال کد تایید برای این مبدأ تکمیل شده است.', array('status' => 429));
    }
    if (!preg_match('/^09[0-9]{9}$/', $phone)) {
        return new WP_Error('invalid_phone', 'شماره موبایل معتبر الزامی است.', array('status' => 400));
    }
    if (!sedrazavi_addons_rate_limit_check('addons_otp_phone_' . hash('sha256', $phone), 3, 600)) {
        return new WP_Error('rate_limited', 'سقف ارسال کد تایید برای این شماره تکمیل شده است.', array('status' => 429));
    }

    $code = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    $otp_token = bin2hex(random_bytes(16));
    $code_hash = hash('sha256', $code . wp_salt('auth'));

    set_transient('sr_addons_otp_' . $otp_token, array(
        'phone'     => $phone,
        'code_hash' => $code_hash,
        'attempts'  => 0,
    ), 180);

    // Do not report OTP success unless a configured provider confirms a 2xx response.
    $pattern = get_option('sedrazavi_sms_otp_pattern', 'otp-auth');
    $delivery = apply_filters('sedrazavi_send_sms_result', null, $phone, $pattern, array('code' => $code));
    if (is_wp_error($delivery) || $delivery !== true) {
        delete_transient('sr_addons_otp_' . $otp_token);
        do_action('sedrazavi_security_event', 'otp_sms_delivery_failed', array(
            'phone_hash' => hash('sha256', $phone),
            'error_code' => is_wp_error($delivery) ? $delivery->get_error_code() : 'delivery_unconfirmed',
        ));
        return new WP_Error('otp_delivery_failed', 'ارسال پیامک تأیید نشد؛ لطفاً بعداً دوباره تلاش کنید.', array('status' => 503));
    }

    return rest_ensure_response(array(
        'success'   => true,
        'otpToken'  => $otp_token,
        'expiresIn' => 180,
        'message'   => 'کد تایید یکبار مصرف به شماره همراه شما ارسال گردید.',
    ));
}

/**
 * اندپوینت اعتبارسنجی امن کد OTP و ورود کاربر مرتبط با شماره موبایل
 */
function sedrazavi_api_handle_otp_verify($request) {
    $params    = $request->get_json_params() ?: $request->get_params();
    $otp_token = sanitize_text_field($params['otpToken'] ?? '');
    $code      = preg_replace('/[^0-9]/', '', sedrazavi_normalize_iran_phone($params['code'] ?? ''));
    $phone     = sedrazavi_normalize_iran_phone($params['phone'] ?? '');

    if (!preg_match('/^[a-f0-9]{32}$/', $otp_token) || !preg_match('/^[0-9]{6}$/', $code)) {
        return new WP_Error('invalid_otp_request', 'توکن یا کد تایید نامعتبر است.', array('status' => 400));
    }
    if (!function_exists('sedrazavi_addons_rate_limit_check')) {
        return new WP_Error('rate_limit_unavailable', 'سرویس محدودیت تلاش‌های تایید در دسترس نیست.', array('status' => 503));
    }
    if (!sedrazavi_addons_rate_limit_check('addons_otp_verify', 12, 600)
        || !sedrazavi_addons_rate_limit_check('addons_otp_token_' . hash('sha256', $otp_token), 5, 180)) {
        return new WP_Error('rate_limited', 'تعداد تلاش‌های تایید بیش از حد مجاز است.', array('status' => 429));
    }

    $transient_key = 'sr_addons_otp_' . $otp_token;
    $record = get_transient($transient_key);
    if (!is_array($record) || empty($record['code_hash']) || empty($record['phone'])) {
        return new WP_Error('expired_otp', 'کد تایید منقضی شده یا نامعتبر است.', array('status' => 400));
    }
    if (!empty($phone) && !hash_equals((string) $record['phone'], $phone)) {
        return new WP_Error('phone_mismatch', 'شماره موبایل با توکن تایید مطابقت ندارد.', array('status' => 403));
    }

    $attempts = (int) ($record['attempts'] ?? 0);
    if ($attempts >= 5) {
        delete_transient($transient_key);
        return new WP_Error('otp_locked', 'تعداد تلاش‌های اشتباه بیش از حد مجاز بود. کد باطل شد.', array('status' => 429));
    }

    $input_hash = hash('sha256', $code . wp_salt('auth'));
    if (!hash_equals((string) $record['code_hash'], $input_hash)) {
        $record['attempts'] = $attempts + 1;
        set_transient($transient_key, $record, 180);
        return new WP_Error('invalid_code', 'کد وارد شده صحیح نمی‌باشد.', array('status' => 401));
    }

    // Atomic one-time consumption: add_option relies on the unique option_name index.
    // Only the request that successfully inserts this marker may complete authentication.
    $consumed_key = 'sr_otp_consumed_' . $otp_token;
    if (!add_option($consumed_key, time(), '', false)) {
        return new WP_Error('otp_already_used', 'این کد قبلاً استفاده شده است. کد تازه درخواست کنید.', array('status' => 409));
    }
    delete_transient($transient_key);

    $verified_phone = (string) $record['phone'];
    $matches = get_users(array(
        'meta_key'     => '_sedrazavi_phone',
        'meta_value'   => $verified_phone,
        'number'       => 2,
        'fields'       => 'ID',
        'count_total'  => false,
    ));

    if (count($matches) > 1) {
        do_action('sedrazavi_security_event', 'otp_duplicate_phone_identity', array('phone_hash' => hash('sha256', $verified_phone)));
        return new WP_Error('identity_conflict', 'برای این شماره چند حساب کاربری وجود دارد؛ لطفاً با دفتر تماس بگیرید.', array('status' => 409));
    }

    if (!empty($matches)) {
        $user_id = (int) $matches[0];
    } else {
        $base_login = 'srclient_' . substr($verified_phone, -10);
        $user_login = $base_login;
        if (username_exists($user_login)) {
            $user_login .= '_' . wp_generate_password(5, false, false);
        }
        $role = get_role('sr_client') ? 'sr_client' : 'subscriber';
        $user_id = wp_insert_user(array(
            'user_login' => $user_login,
            'user_pass'  => wp_generate_password(40, true, true),
            'user_email' => '',
            'display_name' => 'موکل ' . substr($verified_phone, -4),
            'role'       => $role,
        ));
        if (is_wp_error($user_id) || !$user_id) {
            do_action('sedrazavi_security_event', 'otp_account_provision_failed', array('phone_hash' => hash('sha256', $verified_phone)));
            return new WP_Error('account_provision_failed', 'ایجاد حساب کاربری انجام نشد؛ لطفاً با دفتر تماس بگیرید.', array('status' => 500));
        }
        update_user_meta($user_id, '_sedrazavi_phone', $verified_phone);
    }

    $user = get_user_by('id', $user_id);
    if (!$user || !($user instanceof WP_User)) {
        return new WP_Error('account_unavailable', 'حساب کاربری قابل دسترسی نیست.', array('status' => 500));
    }
    // OTP is a client sign-in method, never a fallback authentication path for
    // administrators, lawyers, editors or other privileged/staff accounts.
    $allowed_client_roles = array('sr_client', 'subscriber', 'customer');
    $user_roles = array_values(array_intersect((array) $user->roles, $allowed_client_roles));
    $has_disallowed_role = count(array_diff((array) $user->roles, $allowed_client_roles)) > 0;
    if ($has_disallowed_role || empty($user_roles)) {
        do_action('sedrazavi_security_event', 'otp_staff_or_privileged_account_blocked', array(
            'user_id' => (int) $user_id,
            'phone_hash' => hash('sha256', $verified_phone),
        ));
        return new WP_Error(
            'otp_client_login_only',
            'ورود پیامکی فقط برای حساب موکلان فعال است. اعضای دفتر باید از مسیر ورود سازمانی استفاده کنند.',
            array('status' => 403)
        );
    }
    if (!in_array('sr_client', (array) $user->roles, true) && get_role('sr_client')) {
        $user->add_role('sr_client');
    }

    // Establish a WordPress authenticated session without invalidating the user's other devices.
    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id, true, is_ssl());
    do_action('wp_login', $user->user_login, $user);
    do_action('sedrazavi_otp_login_success', $user_id, $verified_phone);

    return rest_ensure_response(array(
        'success'   => true,
        'verified'  => true,
        'logged_in' => true,
        'user_id'   => $user_id,
        'phone'     => $verified_phone,
        'nonce'     => wp_create_nonce('wp_rest'),
        'message'   => 'شماره موبایل تایید شد و ورود امن به پرتال انجام شد.',
    ));
}

/**
 * ارسال پیامک به وکیل با وب‌سرویس‌های ایرانی (کاوه‌نگار / ملی‌پیامک / فراز اس‌ام‌اس)
 */
function sedrazavi_send_admin_sms_alert($client_phone, $client_name, $topic, $tracking_code) {
    $admin_phone = get_option('sedrazavi_admin_phone', '09123456789');
    $sms_gateway = get_option('sedrazavi_sms_gateway', 'kavenegar'); // kavenegar, melipayamak, farazsms

    $msg = "دفتر وکالت دکتر رضوی:
درخواست تماس جدید بدون ثبت‌نام
نام: {$client_name}
شماره: {$client_phone}
موضوع: {$topic}
کد پیگیری: {$tracking_code}";

    // اعمال فیلتر برای سفارشی‌سازی متن توسط سایر افزونه‌ها یا وب‌هوک‌ها
    apply_filters('sedrazavi_dispatch_sms', $admin_phone, $msg, $sms_gateway);
}

/**
 * ۳. همگام‌سازی عمیق با افزونه محبوب ورود پیامکی Digits
 */
add_action('digits_after_login', function ($user_id) {
    // A verified phone is not permission to turn an arbitrary staff account into a client.
    $user = get_user_by('id', absint($user_id));
    if (!$user instanceof WP_User) {
        return;
    }

    $client_roles = array('subscriber', 'customer', 'sr_client', 'sedrazavi_client');
    $current_roles = array_values(array_filter((array) $user->roles));
    $unexpected_roles = array_diff($current_roles, $client_roles);
    if (!empty($unexpected_roles)) {
        do_action('sedrazavi_security_event', 'digits_staff_role_elevation_blocked', array(
            'user_id' => (int) $user->ID,
            'roles'   => array_values($unexpected_roles),
        ));
        return;
    }

    // Preserve an existing client role; otherwise grant only the dedicated client role.
    if (!array_intersect($current_roles, array('sr_client', 'sedrazavi_client'))) {
        if (get_role('sr_client')) {
            $user->add_role('sr_client');
        } elseif (get_role('sedrazavi_client')) {
            $user->add_role('sedrazavi_client');
        }
    }
}, 10, 1);

/**
 * کد کوتاه فرم ورود پیامکی هوشمند [sedrazavi_otp_login]
 */
function sedrazavi_shortcode_otp_login() {
    if (is_user_logged_in()) {
        $current_user = wp_get_current_user();
        return '<div class="sedrazavi-logged-box p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-right">' .
               'سلام <strong>' . esc_html($current_user->display_name) . '</strong> گرامی! شما وارد پرتال شده‌اید. ' .
               '<a href="' . wp_logout_url(home_url()) . '" class="text-red-600 underline mr-2">خروج</a>' .
               '</div>';
    }

    // اگر افزونه Digits فعال باشد، دکمه پیشرفته آن را فراخوانی می‌کند
    if (function_exists('digits_login_button')) {
        return do_shortcode('[digits_login]');
    }

    wp_enqueue_script('sedrazavi-addons-shortcodes');

    // فرم رزرو پیامکی مستقل متصل به REST API
    ob_start();
    ?>
    <div class="sedrazavi-otp-box max-w-sm mx-auto p-6 rounded-2xl bg-white shadow-lg border border-[#D4AF37]/30 text-right font-persian">
        <h3 class="text-base font-bold text-[#0B132B] mb-2">ورود / تایید شماره موبایل</h3>
        <p class="text-xs text-gray-500 mb-4">کد تایید یک‌بار مصرف به شماره همراه شما ارسال خواهد شد.</p>
        <form class="sr-otp-login-form space-y-3" method="post">
            <input type="tel" name="phone" dir="ltr" placeholder="۰۹۱۲۳۴۵۶۷۸۹" class="w-full px-3 py-2.5 rounded-xl border border-gray-300 font-mono text-sm focus:border-[#D4AF37]" required />
            <button type="button" class="sr-otp-send-btn w-full py-2.5 rounded-xl bg-[#D4AF37] text-[#0B132B] font-bold text-xs hover:bg-[#AA820A] transition-colors">
                دریافت کد تایید پیامکی
            </button>
            <div class="sr-otp-step-2 space-y-2" style="display:none;">
                <input type="text" name="otp_code" dir="ltr" maxlength="6" placeholder="کد ۶ رقمی پیامک..." class="w-full px-3 py-2 rounded-xl border border-gray-300 font-mono text-center text-sm focus:border-[#D4AF37]" />
                <button type="button" class="sr-otp-verify-btn w-full py-2.5 rounded-xl bg-[#0B132B] text-[#F3E5AB] font-bold text-xs transition-colors">
                    تایید کد پیامکی
                </button>
            </div>
            <div class="sr-shortcode-status" role="status" aria-live="polite" style="display:none;"></div>
        </form>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('sedrazavi_otp_login', 'sedrazavi_shortcode_otp_login');

/**
 * کد کوتاه ویجت تماس فوری بدون ثبت‌نام [sedrazavi_quick_callback]
 */
function sedrazavi_shortcode_quick_callback() {
    wp_enqueue_script('sedrazavi-addons-shortcodes');

    ob_start();
    ?>
    <div class="sedrazavi-quick-callback-card p-5 rounded-2xl bg-amber-50/50 border border-[#D4AF37]/40 text-right font-persian">
        <div class="flex items-center gap-2 mb-2">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
            <h4 class="text-sm font-bold text-[#0B132B]">تماس تلفنی فوری وکیل (بدون نیاز به ثبت نام)</h4>
        </div>
        <p class="text-xs text-gray-600 mb-3">شماره تماس خود را بگذارید؛ در اسرع وقت کارشناسان دفتر با شما تماس می‌گیرند:</p>
        <form class="sr-quick-callback-form space-y-2" method="post">
            <div class="flex gap-2">
                <input type="tel" name="phone" dir="ltr" placeholder="۰۹۱۲۳۴۵۶۷۸۹" class="flex-1 px-3 py-2 rounded-xl border border-gray-300 font-mono text-xs focus:border-[#D4AF37]" required />
                <input type="text" name="sr_website_trap" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0;" aria-hidden="true" />
                <button type="submit" class="sr-quick-callback-btn px-4 py-2 rounded-xl bg-[#0B132B] text-[#F3E5AB] text-xs font-bold hover:bg-[#1C2541]">
                    ثبت و تماس
                </button>
            </div>
            <div class="sr-shortcode-status" role="status" aria-live="polite" style="display:none;"></div>
        </form>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('sedrazavi_quick_callback', 'sedrazavi_shortcode_quick_callback');
