<?php
/**
 * SedRazavi OS Legal Intake & Appointments Workflow Engine (Level B - P3 Roadmap)
 *
 * Provides structured intake queuing, triage management, timezone-aware calendar scheduling,
 * double-booking prevention, data minimization, and WP Privacy integration.
 *
 * @package SedRazavi_Companion
 * @version 25.0.0
 * @author Seyyed Amir Hossein Razavi Fordoei (@sedrazavi)
 */

if (!defined('ABSPATH')) {
    exit;
}

class SedRazavi_Legal_Intake_Appointments {

    private static $instance = null;
    private $table_intake = 'sedrazavi_legal_intake';
    private $table_appointments = 'sedrazavi_legal_appointments';

    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('init', [$this, 'maybe_install_schema'], 1);
        add_action('rest_api_init', [$this, 'register_rest_routes']);
        add_filter('wp_privacy_personal_data_exporters', [$this, 'register_privacy_exporter']);
        add_filter('wp_privacy_personal_data_erasers', [$this, 'register_privacy_eraser']);
        add_action('init', [$this, 'schedule_retention_purge']);
        add_action('sedrazavi_purge_expired_intake_cron', [$this, 'execute_retention_purge']);
    }

    /**
     * Install the appointment ledger. The unique active-slot key is the final
     * concurrency guard; transients/options are not safe booking locks.
     */
    public function maybe_install_schema() {
        global $wpdb;
        $table = $wpdb->prefix . $this->table_appointments;
        $intake_table = $wpdb->prefix . $this->table_intake;
        $rate_table = $wpdb->prefix . 'sedrazavi_legal_rate_limits';
        $version = '1.1.0';
        if (get_option('sedrazavi_appointments_schema_version') === $version
            && get_option('sedrazavi_intake_legacy_imported')
            && get_option('sedrazavi_appointments_legacy_imported')
            && $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) === $table
            && $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $intake_table)) === $intake_table
            && $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $rate_table)) === $rate_table) {
            return;
        }
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            booking_id varchar(48) NOT NULL,
            slot_id varchar(32) NOT NULL,
            slot_active varchar(32) DEFAULT NULL,
            client_name varchar(191) NOT NULL,
            phone varchar(20) NOT NULL,
            meeting_type varchar(24) NOT NULL DEFAULT 'secure_video',
            status varchar(24) NOT NULL DEFAULT 'scheduled',
            timezone varchar(64) NOT NULL DEFAULT 'Asia/Tehran',
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY booking_id (booking_id),
            UNIQUE KEY active_slot (slot_active),
            KEY phone_status (phone,status),
            KEY status_created (status,created_at)
        ) {$charset};";
        $intake_sql = "CREATE TABLE {$intake_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            reference_code varchar(48) NOT NULL,
            client_name varchar(191) NOT NULL,
            phone varchar(20) NOT NULL,
            topic varchar(191) NOT NULL DEFAULT 'general',
            urgency varchar(16) NOT NULL DEFAULT 'normal',
            status varchar(32) NOT NULL DEFAULT 'new',
            assigned_to varchar(191) NOT NULL DEFAULT '',
            consent_recorded tinyint(1) NOT NULL DEFAULT 0,
            retention_expires datetime NOT NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY reference_code (reference_code),
            KEY phone_created (phone,created_at),
            KEY status_created (status,created_at),
            KEY retention_expires (retention_expires)
        ) {$charset};";
        $rate_sql = "CREATE TABLE {$rate_table} (
            bucket_key char(64) NOT NULL,
            window_started bigint(20) unsigned NOT NULL,
            hits int(10) unsigned NOT NULL DEFAULT 0,
            expires_at bigint(20) unsigned NOT NULL,
            PRIMARY KEY  (bucket_key),
            KEY expires_at (expires_at)
        ) {$charset};";
        dbDelta($sql);
        dbDelta($intake_sql);
        dbDelta($rate_sql);
        foreach ([$table, $intake_table, $rate_table] as $required_table) {
            if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $required_table)) !== $required_table) {
                error_log('[SedRazavi] Legal schema migration failed; public intake/booking remains unavailable.');
                return;
            }
        }
        // Preserve the legacy option as a migration backup until staging reconciliation.
        // A migration flag is written only after every non-duplicate insert succeeds.
        if (!get_option('sedrazavi_intake_legacy_imported')) {
            $legacy_intake = get_option('sedrazavi_legal_intake_records', []);
            $intake_migration_ok = true;
            if (is_array($legacy_intake)) {
                foreach ($legacy_intake as $row) {
                    if (!is_array($row) || empty($row['reference_code']) || empty($row['phone'])) {
                        continue;
                    }
                    $inserted = $wpdb->insert($intake_table, [
                        'reference_code' => sanitize_text_field($row['reference_code']),
                        'client_name' => sanitize_text_field($row['client_name'] ?? ''),
                        'phone' => $this->normalize_iranian_phone($row['phone']),
                        'topic' => sanitize_text_field($row['topic'] ?? 'general'),
                        'urgency' => in_array(($row['urgency'] ?? 'normal'), ['normal','high','critical'], true) ? $row['urgency'] : 'normal',
                        'status' => sanitize_key($row['status'] ?? 'new'),
                        'assigned_to' => sanitize_text_field($row['assigned_to'] ?? ''),
                        'consent_recorded' => !empty($row['consent_recorded']) ? 1 : 0,
                        'retention_expires' => sanitize_text_field($row['retention_expires'] ?? gmdate('Y-m-d H:i:s', strtotime('+180 days'))),
                        'created_at' => sanitize_text_field($row['created_at'] ?? current_time('mysql', true)),
                        'updated_at' => current_time('mysql', true),
                    ]);
                    if ($inserted === false && stripos((string) $wpdb->last_error, 'duplicate') === false) {
                        $intake_migration_ok = false;
                        error_log('[SedRazavi] Intake legacy migration row failed: ' . $wpdb->last_error);
                    }
                }
            }
            if ($intake_migration_ok) {
                update_option('sedrazavi_intake_legacy_imported', 1, false);
            }
        }

        // One-time, idempotent import of legacy option records. A slot conflict
        // is preserved in the old option for manual reconciliation, never duplicated.
        if (!get_option('sedrazavi_appointments_legacy_imported')) {
            $legacy = get_option('sedrazavi_legal_appointments_records', []);
            $appointment_migration_ok = true;
            if (is_array($legacy)) {
                foreach ($legacy as $row) {
                    if (!is_array($row) || empty($row['booking_id']) || empty($row['slot_id'])) {
                        continue;
                    }
                    $inserted = $wpdb->insert($table, [
                        'booking_id' => sanitize_text_field($row['booking_id']),
                        'slot_id' => sanitize_text_field($row['slot_id']),
                        'slot_active' => in_array(($row['status'] ?? 'scheduled'), ['cancelled', 'completed', 'no_show'], true) ? null : sanitize_text_field($row['slot_id']),
                        'client_name' => sanitize_text_field($row['client_name'] ?? ''),
                        'phone' => $this->normalize_iranian_phone($row['phone'] ?? ''),
                        'meeting_type' => sanitize_key($row['meeting_type'] ?? 'secure_video'),
                        'status' => sanitize_key($row['status'] ?? 'scheduled'),
                        'timezone' => sanitize_text_field($row['timezone'] ?? 'Asia/Tehran'),
                        'created_at' => sanitize_text_field($row['created_at'] ?? current_time('mysql')),
                        'updated_at' => current_time('mysql'),
                    ]);
                    if ($inserted === false && stripos((string) $wpdb->last_error, 'duplicate') === false) {
                        $appointment_migration_ok = false;
                        error_log('[SedRazavi] Appointment legacy migration row failed: ' . $wpdb->last_error);
                    }
                }
            }
            if ($appointment_migration_ok) {
                update_option('sedrazavi_appointments_legacy_imported', 1, false);
            }
        }

        if (get_option('sedrazavi_intake_legacy_imported') && get_option('sedrazavi_appointments_legacy_imported')) {
            update_option('sedrazavi_appointments_schema_version', $version, false);
        }
    }

    private function get_appointment_table() {
        global $wpdb;
        return $wpdb->prefix . $this->table_appointments;
    }

    private function get_intake_table() {
        global $wpdb;
        return $wpdb->prefix . $this->table_intake;
    }

    /**
     * Atomic database-backed rate limiter. If the schema is unavailable, deny
     * the public write rather than silently disabling abuse protection.
     */
    private function consume_rate_limit($scope, $limit, $window_seconds) {
        global $wpdb;
        $table = $wpdb->prefix . 'sedrazavi_legal_rate_limits';
        $now = time();
        $expires = $now + absint($window_seconds);
        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : 'unknown';
        $bucket = hash('sha256', wp_salt('auth') . '|' . sanitize_key($scope) . '|' . $ip);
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
            error_log('[SedRazavi] Atomic legal rate limiter unavailable: ' . $wpdb->last_error);
            return new WP_Error(
                'rate_limit_unavailable',
                esc_html__('سرویس کنترل تعداد درخواست‌ها موقتاً در دسترس نیست؛ لطفاً بعداً تلاش کنید.', 'sedrazavi-companion'),
                ['status' => 503]
            );
        }
        $hits_raw = $wpdb->get_var($wpdb->prepare(
            "SELECT hits FROM {$table} WHERE bucket_key = %s LIMIT 1",
            $bucket
        ));
        if ($hits_raw === null) {
            return new WP_Error(
                'rate_limit_unavailable',
                esc_html__('امکان بررسی محدودیت درخواست‌ها وجود ندارد.', 'sedrazavi-companion'),
                ['status' => 503]
            );
        }
        $hits = (int) $hits_raw;
        return $hits > 0 && $hits <= absint($limit);
    }

    private function get_valid_slot_ids() {
        $timezone = new DateTimeZone('Asia/Tehran');
        $today = new DateTimeImmutable('today', $timezone);
        $valid = [];
        foreach ([1, 2, 3, 4, 5] as $offset) {
            $date = $today->modify('+' . $offset . ' days');
            if ((int) $date->format('N') === 5) {
                continue;
            }
            foreach (['1000', '1130', '1600', '1730'] as $time) {
                $valid[] = $date->format('Y-m-d') . '_' . $time;
            }
        }
        return $valid;
    }

    /**
     * Register REST API routes
     */
    public function register_rest_routes() {
        // Public Intake Submission (with rate limiting & honeypot)
        register_rest_route('sedrazavi/v1', '/intake/submit', [
            'methods'  => 'POST',
            'callback' => [$this, 'rest_submit_intake'],
            'permission_callback' => '__return_true',
        ]);

        // Public Available Slots (non-leaking, timezone-aware)
        register_rest_route('sedrazavi/v1', '/appointments/slots', [
            'methods'  => 'GET',
            'callback' => [$this, 'rest_get_available_slots'],
            'permission_callback' => '__return_true',
        ]);

        // Authenticated Staff Triage Queue
        register_rest_route('sedrazavi/v1', '/intake/queue', [
            'methods'  => 'GET',
            'callback' => [$this, 'rest_get_triage_queue'],
            'permission_callback' => [$this, 'check_staff_permission'],
        ]);

        // Authenticated Status & Assignment Mutation
        register_rest_route('sedrazavi/v1', '/intake/update-status', [
            'methods'  => 'POST',
            'callback' => [$this, 'rest_update_intake_status'],
            'permission_callback' => [$this, 'check_staff_permission'],
        ]);

        register_rest_route('sedrazavi/v1', '/appointments/queue', [
            'methods' => 'GET',
            'callback' => [$this, 'rest_get_appointment_queue'],
            'permission_callback' => [$this, 'check_staff_permission'],
        ]);
        register_rest_route('sedrazavi/v1', '/appointments/update-status', [
            'methods' => 'POST',
            'callback' => [$this, 'rest_update_appointment_status'],
            'permission_callback' => [$this, 'check_staff_permission'],
        ]);

        // Staff-controlled rescheduling uses the unique active-slot constraint
        // to prevent concurrent double booking.
        register_rest_route('sedrazavi/v1', '/appointments/reschedule', [
            'methods' => 'POST',
            'callback' => [$this, 'rest_reschedule_appointment'],
            'permission_callback' => [$this, 'check_staff_permission'],
        ]);

        // Public Appointment Booking Execution (Honeypot + Rate-Limited + Mobile Validated)
        register_rest_route('sedrazavi/v1', '/appointments/book', [
            'methods'  => 'POST',
            'callback' => [$this, 'rest_book_appointment'],
            'permission_callback' => '__return_true',
            'args'     => [
                'slot_id'      => ['required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field'],
                'name'         => ['required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field'],
                'phone'        => ['required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field'],
                'meeting_type' => ['required' => false, 'default' => 'secure_video', 'enum' => ['secure_video', 'in_person', 'phone'], 'sanitize_callback' => 'sanitize_key'],
            ],
        ]);
    }

    /**
     * Staff/Lawyer RBAC Permission check: Require dedicated legal capabilities (never generic edit_posts)
     */
    public function check_staff_permission($request) {
        $is_legal_staff = class_exists('SedRazavi_Case_Data_Service')
            ? SedRazavi_Case_Data_Service::is_privileged_legal_staff()
            : (current_user_can('manage_options') || current_user_can('sedrazavi_manage_cases'));

        $has_legal_cap = $is_legal_staff
            || current_user_can('sedrazavi_view_cases')
            || current_user_can('view_sedrazavi_cases')
            || current_user_can('manage_appointments');

        if (!is_user_logged_in() || !$has_legal_cap) {
            return new WP_Error(
                'rest_forbidden',
                esc_html__('دسترسی غیرمجاز: مشاهده اطلاعات نوبت‌ها و استعلام‌های حقوقی نیازمند مجوز وکالت یا مدیریت است.', 'sedrazavi-companion'),
                ['status' => 403]
            );
        }

        $nonce = $request->get_header('x-wp-nonce');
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
     * REST: Submit Intake Request (Section 4.3 Data Minimization)
     */
    public function rest_submit_intake($request) {
        // 1. Honeypot Anti-Spam Check
        $honeypot = $request->get_param('sr_website_trap');
        if (!empty($honeypot)) {
            return new WP_Error('spam_detected', 'درخواست شما مسدود شد.', ['status' => 403]);
        }

        // 2. Atomic rate limiting (database-backed, safe under concurrent requests).
        $rate_result = $this->consume_rate_limit('intake_submit', 5, 10 * MINUTE_IN_SECONDS);
        if (is_wp_error($rate_result)) {
            return $rate_result;
        }
        if (!$rate_result) {
            return new WP_Error('rate_limited', 'تعداد تلاش‌های شما بیش از حد مجاز است. لطفاً ۱۰ دقیقه بعد مجدداً تلاش نمایید.', ['status' => 429]);
        }

        // 3. Input Sanitization & Iranian Mobile Normalization
        $name    = sanitize_text_field($request->get_param('name') ?: '');
        $phone   = sanitize_text_field($request->get_param('phone') ?: '');
        $topic   = sanitize_text_field($request->get_param('topic') ?: 'general');
        $urgency = sanitize_text_field($request->get_param('urgency') ?: 'normal');
        $consent = (bool) $request->get_param('privacy_consent');

        if (empty($name) || empty($phone)) {
            return new WP_Error('missing_fields', 'نام و شماره تماس الزامی است.', ['status' => 400]);
        }

        if (!$consent) {
            return new WP_Error('consent_required', 'تأییدیه شرایط محرمانگی و حریم خصوصی الزامی است.', ['status' => 400]);
        }

        // Normalize Persian digits and phone
        $phone = $this->normalize_iranian_phone($phone);
        if (!preg_match('/^09[0-9]{9}$/', $phone)) {
            return new WP_Error('invalid_phone', 'شماره موبایل وارد شده معتبر نمی‌باشد (فرمت استاندارد: ۰۹۱۲۳۴۵۶۷۸۹).', ['status' => 400]);
        }

        // 4. Cryptographic Reference Token Generation (Non-leaking ID)
        $ref_code = 'LEG-' . strtoupper(wp_generate_password(6, false, false)) . '-' . gmdate('d');

        // 5. Persist the intake in its indexed table (never in a serialized options blob).
        global $wpdb;
        $intake_table = $this->get_intake_table();
        $created_at = current_time('mysql', true);
        $inserted = $wpdb->insert($intake_table, [
            'reference_code' => $ref_code,
            'client_name' => $name,
            'phone' => $phone,
            'topic' => $topic,
            'urgency' => in_array($urgency, ['normal', 'high', 'critical'], true) ? $urgency : 'normal',
            'status' => 'new',
            'assigned_to' => '',
            'consent_recorded' => 1,
            'retention_expires' => gmdate('Y-m-d H:i:s', time() + (180 * DAY_IN_SECONDS)),
            'created_at' => $created_at,
            'updated_at' => $created_at,
        ], ['%s','%s','%s','%s','%s','%s','%s','%d','%s','%s','%s']);
        if ($inserted !== 1) {
            error_log('[SedRazavi] Legal intake insert failed: ' . $wpdb->last_error);
            return new WP_Error('intake_storage_error', 'ثبت درخواست در حال حاضر امکان‌پذیر نیست؛ لطفاً کمی بعد تلاش کنید.', ['status' => 500]);
        }

        // 6. Log Audit Event (Without PII in body) & notify workflow listeners
        $this->log_audit_event('intake_received', [
            'reference_code' => $ref_code,
            'urgency'        => $urgency,
            'topic'          => $topic,
        ]);
        do_action('sedrazavi_after_intake_submitted', $ref_code, $topic, $urgency);

        return rest_ensure_response([
            'status'         => 'success',
            'message'        => 'درخواست مشاوره حقوقی شما با موفقیت ثبت شد و در صف تریاژ قرار گرفت.',
            'reference_code' => $ref_code,
            'tracking_notice'=> 'کد پیگیری بالا را یادداشت نمایید. اطلاعات پرونده محرمانه نگهداری خواهد شد.',
        ]);
    }

    /**
     * REST: Get Timezone-Aware Free Appointment Slots (Section 4.6)
     */
    public function rest_get_available_slots($request) {
        global $wpdb;
        $lawyer_timezone = 'Asia/Tehran';
        $today = new DateTime('now', new DateTimeZone($lawyer_timezone));
        $slots = [];
        $table = $this->get_appointment_table();

        for ($i = 1; $i <= 5; $i++) {
            $date = clone $today;
            $date->modify("+{$i} days");
            $dayOfWeek = (int) $date->format('N');
            if ($dayOfWeek === 5) {
                continue;
            }
            $date_str = $date->format('Y-m-d');
            $windows = [];
            foreach ([
                '1000' => '۱۰:۰۰ الی ۱۰:۴۵',
                '1130' => '۱۱:۳۰ الی ۱۲:۱۵',
                '1600' => '۱۶:۰۰ الی ۱۶:۴۵',
                '1730' => '۱۷:۳۰ الی ۱۸:۱۵',
            ] as $time => $label) {
                $slot_id = $date_str . '_' . $time;
                $is_booked = (bool) $wpdb->get_var($wpdb->prepare(
                    "SELECT id FROM {$table} WHERE slot_active = %s LIMIT 1",
                    $slot_id
                ));
                $windows[] = [
                    'slot_id' => $slot_id,
                    'time' => $label,
                    'status' => $is_booked ? 'booked' : 'available',
                ];
            }
            $slots[] = [
                'date' => $date_str,
                'weekday_fa' => $this->get_persian_weekday($dayOfWeek),
                'timezone' => $lawyer_timezone,
                'windows' => $windows,
            ];
        }

        return rest_ensure_response([
            'status' => 'success',
            'timezone' => $lawyer_timezone,
            'buffer_min' => 15,
            'capacity_type' => 'exclusive_lawyer',
            'days' => $slots,
        ]);
    }

    /**
     * REST: Get Triage Queue (Section 4.1 & Level B Workflow)
     */
    public function rest_get_triage_queue($request) {
        global $wpdb;
        $table = $this->get_intake_table();
        $records = $wpdb->get_results(
            "SELECT reference_code, client_name, phone, topic, urgency, status, assigned_to, consent_recorded, retention_expires, created_at
             FROM {$table} ORDER BY created_at DESC LIMIT 200",
            ARRAY_A
        );
        if (!is_array($records)) {
            return new WP_Error('intake_queue_unavailable', 'صف درخواست‌ها در حال حاضر در دسترس نیست.', ['status' => 500]);
        }
        return rest_ensure_response([
            'status' => 'success',
            'count' => count($records),
            'records' => $records,
        ]);
    }

    /**
     * REST: Update Intake Status & Triage Assignment
     */
    public function rest_update_intake_status($request) {
        $ref_code   = sanitize_text_field($request->get_param('reference_code') ?: '');
        $new_status = sanitize_key($request->get_param('status') ?: '');
        $assigned   = sanitize_text_field($request->get_param('assigned_to') ?: '');

        $allowed_statuses = ['new', 'under_review', 'consultation_scheduled', 'completed', 'archived'];
        if ($new_status !== '' && !in_array($new_status, $allowed_statuses, true)) {
            return new WP_Error(
                'invalid_status',
                esc_html__('وضعیت ارسالی نامعتبر است.', 'sedrazavi-companion'),
                ['status' => 400]
            );
        }

        if ($ref_code === '' || ($new_status === '' && $assigned === '')) {
            return new WP_Error('missing_update', 'کد رهگیری و حداقل یک تغییر معتبر الزامی است.', ['status' => 400]);
        }
        global $wpdb;
        $table = $this->get_intake_table();
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table} WHERE reference_code = %s LIMIT 1",
            $ref_code
        ));
        if (!$exists) {
            return new WP_Error('not_found', 'درخواست با این کد رهگیری یافت نشد.', ['status' => 404]);
        }
        $data = ['updated_at' => current_time('mysql', true)];
        $formats = ['%s'];
        if ($new_status !== '') {
            $data['status'] = $new_status;
            $formats[] = '%s';
        }
        if ($assigned !== '') {
            $data['assigned_to'] = $assigned;
            $formats[] = '%s';
        }
        $updated = $wpdb->update($table, $data, ['reference_code' => $ref_code], $formats, ['%s']);
        if ($updated === false) {
            return new WP_Error('intake_update_failed', 'به‌روزرسانی درخواست انجام نشد.', ['status' => 500]);
        }
        $this->log_audit_event('intake_triage_updated', [
            'reference_code' => $ref_code,
            'status' => $new_status,
            'assignment_changed' => ($assigned !== ''),
        ]);

        return rest_ensure_response([
            'status'  => 'success',
            'message' => 'وضعیت تریاژ پرونده با موفقیت به‌روزرسانی شد.',
            'ref'     => $ref_code,
        ]);
    }

    /**
     * REST: Book Appointment (Double-Booking Protected)
     */
    public function rest_book_appointment($request) {
        global $wpdb;
        if (!empty($request->get_param('sr_website_trap'))) {
            return new WP_Error('spam_detected', 'درخواست نامعتبر تشخیص داده شد.', ['status' => 403]);
        }

        $rate_result = $this->consume_rate_limit('appointment_book', 5, 10 * MINUTE_IN_SECONDS);
        if (is_wp_error($rate_result)) {
            return $rate_result;
        }
        if (!$rate_result) {
            return new WP_Error('rate_limited', 'تعداد درخواست‌های رزرو نوبت بیش از حد مجاز است. لطفاً ۱۰ دقیقه بعد مجدداً تلاش نمایید.', ['status' => 429]);
        }

        $slot_id = sanitize_text_field($request->get_param('slot_id') ?: '');
        $name = sanitize_text_field($request->get_param('name') ?: '');
        $phone = $this->normalize_iranian_phone(sanitize_text_field($request->get_param('phone') ?: ''));
        $type = sanitize_key($request->get_param('meeting_type') ?: 'secure_video');

        if ($slot_id === '' || $name === '' || $phone === '') {
            return new WP_Error('missing_data', 'کلیه اطلاعات نوبت‌دهی الزامی است.', ['status' => 400]);
        }
        if (!preg_match('/^09[0-9]{9}$/', $phone)) {
            return new WP_Error('invalid_phone', 'شماره موبایل وارد شده معتبر نمی‌باشد.', ['status' => 400]);
        }
        if (!in_array($type, ['secure_video', 'in_person', 'phone'], true)) {
            return new WP_Error('invalid_meeting_type', 'نوع جلسه انتخاب‌شده معتبر نیست.', ['status' => 400]);
        }
        if (!in_array($slot_id, $this->get_valid_slot_ids(), true)) {
            return new WP_Error('invalid_slot', 'بازه زمانی انتخاب‌شده معتبر یا قابل رزرو نیست.', ['status' => 400]);
        }

        $table = $this->get_appointment_table();
        $now = current_time('mysql');
        $booking_id = 'APT-' . gmdate('Ymd') . '-' . strtoupper(wp_generate_password(8, false, false));
        $inserted = $wpdb->insert($table, [
            'booking_id' => $booking_id,
            'slot_id' => $slot_id,
            'slot_active' => $slot_id,
            'client_name' => $name,
            'phone' => $phone,
            'meeting_type' => $type,
            'status' => 'scheduled',
            'timezone' => 'Asia/Tehran',
            'created_at' => $now,
            'updated_at' => $now,
        ], ['%s','%s','%s','%s','%s','%s','%s','%s','%s','%s']);

        if ($inserted === false) {
            if (stripos((string) $wpdb->last_error, 'duplicate') !== false) {
                return new WP_Error('slot_taken', 'این بازه زمانی قبلاً رزرو شده است؛ لطفاً زمان دیگری انتخاب کنید.', ['status' => 409]);
            }
            error_log('[SedRazavi] Appointment insert failed: ' . $wpdb->last_error);
            return new WP_Error('booking_storage_error', 'ثبت نوبت در حال حاضر امکان‌پذیر نیست.', ['status' => 500]);
        }

        $this->log_audit_event('appointment_booked', [
            'booking_id' => $booking_id,
            'slot_id' => $slot_id,
            'meeting_type' => $type,
        ]);
        do_action('sedrazavi_appointment_booked', $booking_id, $slot_id);

        return rest_ensure_response([
            'status' => 'success',
            'message' => 'درخواست نوبت شما ثبت شد.',
            'booking_id' => $booking_id,
            'slot_id' => $slot_id,
            'timezone' => 'Asia/Tehran',
        ]);
    }

    public function rest_get_appointment_queue($request) {
        global $wpdb;
        $table = $this->get_appointment_table();
        $rows = $wpdb->get_results(
            "SELECT booking_id, slot_id, client_name, phone, meeting_type, status, timezone, created_at FROM {$table} ORDER BY created_at DESC LIMIT 200",
            ARRAY_A
        );
        return rest_ensure_response([
            'status' => 'success',
            'count' => is_array($rows) ? count($rows) : 0,
            'appointments' => is_array($rows) ? $rows : [],
        ]);
    }

    public function rest_update_appointment_status($request) {
        global $wpdb;
        $booking_id = sanitize_text_field($request->get_param('booking_id') ?: '');
        $status = sanitize_key($request->get_param('status') ?: '');
        $allowed = ['scheduled', 'cancelled', 'completed', 'no_show'];
        if ($booking_id === '' || !in_array($status, $allowed, true)) {
            return new WP_Error('invalid_appointment_update', 'شناسه نوبت یا وضعیت جدید معتبر نیست.', ['status' => 400]);
        }
        $table = $this->get_appointment_table();
        $row = $wpdb->get_row($wpdb->prepare("SELECT slot_id FROM {$table} WHERE booking_id = %s LIMIT 1", $booking_id), ARRAY_A);
        if (!$row) {
            return new WP_Error('appointment_not_found', 'نوبت مورد نظر یافت نشد.', ['status' => 404]);
        }
        $active_slot = ($status === 'scheduled') ? $row['slot_id'] : null;
        $updated = $wpdb->update($table, [
            'status' => $status,
            'slot_active' => $active_slot,
            'updated_at' => current_time('mysql'),
        ], ['booking_id' => $booking_id], ['%s','%s','%s'], ['%s']);
        if ($updated === false) {
            if (stripos((string) $wpdb->last_error, 'duplicate') !== false) {
                return new WP_Error('slot_taken', 'امکان فعال‌سازی مجدد وجود ندارد؛ این زمان توسط نوبت دیگری رزرو شده است.', ['status' => 409]);
            }
            return new WP_Error('appointment_update_failed', 'به‌روزرسانی نوبت انجام نشد.', ['status' => 500]);
        }
        $this->log_audit_event('appointment_status_changed', ['booking_id' => $booking_id, 'status' => $status]);
        return rest_ensure_response(['status' => 'success', 'booking_id' => $booking_id, 'appointment_status' => $status]);
    }

    /**
     * Reschedule an active or cancelled appointment to a valid future slot.
     * The unique slot_active index is the final concurrency guard.
     */
    public function rest_reschedule_appointment($request) {
        global $wpdb;
        $booking_id = sanitize_text_field($request->get_param('booking_id') ?: '');
        $new_slot_id = sanitize_text_field($request->get_param('new_slot_id') ?: '');
        if ($booking_id === '' || !in_array($new_slot_id, $this->get_valid_slot_ids(), true)) {
            return new WP_Error('invalid_reschedule', 'شناسه نوبت یا زمان جدید معتبر نیست.', ['status' => 400]);
        }

        $table = $this->get_appointment_table();
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT booking_id, status FROM {$table} WHERE booking_id = %s LIMIT 1",
            $booking_id
        ), ARRAY_A);
        if (!$row) {
            return new WP_Error('appointment_not_found', 'نوبت مورد نظر یافت نشد.', ['status' => 404]);
        }
        if (!in_array($row['status'], ['scheduled', 'cancelled'], true)) {
            return new WP_Error('appointment_not_reschedulable', 'وضعیت فعلی این نوبت اجازه تغییر زمان را نمی‌دهد.', ['status' => 409]);
        }

        $updated = $wpdb->update($table, [
            'slot_id' => $new_slot_id,
            'slot_active' => $new_slot_id,
            'status' => 'scheduled',
            'updated_at' => current_time('mysql'),
        ], ['booking_id' => $booking_id], ['%s', '%s', '%s', '%s'], ['%s']);

        if ($updated === false) {
            if (stripos((string) $wpdb->last_error, 'duplicate') !== false) {
                return new WP_Error('slot_taken', 'زمان انتخاب‌شده قبلاً رزرو شده است.', ['status' => 409]);
            }
            error_log('[SedRazavi] Appointment reschedule failed: ' . $wpdb->last_error);
            return new WP_Error('appointment_reschedule_failed', 'تغییر زمان نوبت انجام نشد.', ['status' => 500]);
        }

        $this->log_audit_event('appointment_rescheduled', [
            'booking_id' => $booking_id,
            'new_slot_id' => $new_slot_id,
        ]);
        do_action('sedrazavi_appointment_rescheduled', $booking_id, $new_slot_id);

        return rest_ensure_response([
            'status' => 'success',
            'booking_id' => $booking_id,
            'slot_id' => $new_slot_id,
            'timezone' => 'Asia/Tehran',
        ]);
    }

    /**
     * WP Privacy Data Exporter (Section 8.4)
     */
    public function register_privacy_exporter($exporters) {
        $exporters['sedrazavi-legal-intake'] = [
            'exporter_friendly_name' => __('درخواست‌های مشاوره حقوقی SedRazavi', 'sedrazavi-companion'),
            'callback'               => [$this, 'export_user_personal_data'],
        ];
        return $exporters;
    }

    public function export_user_personal_data($email_address, $page = 1) {
        global $wpdb;
        $export_items = [];
        $user = get_user_by('email', $email_address);
        $phone = $user ? $this->normalize_iranian_phone((string) get_user_meta($user->ID, '_sedrazavi_phone', true)) : '';
        if ($phone === '') {
            return ['data' => [], 'done' => true];
        }
        $intake_table = $this->get_intake_table();
        $intakes = $wpdb->get_results($wpdb->prepare(
            "SELECT reference_code, phone, topic, status, created_at FROM {$intake_table} WHERE phone = %s ORDER BY created_at DESC",
            $phone
        ), ARRAY_A);
        foreach ((array) $intakes as $rec) {
            $export_items[] = [
                'group_id' => 'sedrazavi_intake',
                'group_label' => __('درخواست‌های مشاوره حقوقی', 'sedrazavi-companion'),
                'item_id' => $rec['reference_code'],
                'data' => [
                    ['name' => __('کد رهگیری', 'sedrazavi-companion'), 'value' => $rec['reference_code']],
                    ['name' => __('شماره تماس', 'sedrazavi-companion'), 'value' => $rec['phone']],
                    ['name' => __('موضوع', 'sedrazavi-companion'), 'value' => $rec['topic']],
                    ['name' => __('وضعیت', 'sedrazavi-companion'), 'value' => $rec['status']],
                    ['name' => __('تاریخ ثبت', 'sedrazavi-companion'), 'value' => $rec['created_at']],
                ],
            ];
        }
        $appointment_table = $this->get_appointment_table();
        $appointments = $wpdb->get_results($wpdb->prepare(
            "SELECT booking_id, slot_id, phone, meeting_type, status, created_at FROM {$appointment_table} WHERE phone = %s ORDER BY created_at DESC",
            $phone
        ), ARRAY_A);
        foreach ((array) $appointments as $appointment) {
            $export_items[] = [
                'group_id' => 'sedrazavi_appointments',
                'group_label' => __('نوبت‌های مشاوره حقوقی', 'sedrazavi-companion'),
                'item_id' => $appointment['booking_id'],
                'data' => [
                    ['name' => __('کد نوبت', 'sedrazavi-companion'), 'value' => $appointment['booking_id']],
                    ['name' => __('زمان رزرو', 'sedrazavi-companion'), 'value' => $appointment['slot_id']],
                    ['name' => __('نوع جلسه', 'sedrazavi-companion'), 'value' => $appointment['meeting_type']],
                    ['name' => __('وضعیت', 'sedrazavi-companion'), 'value' => $appointment['status']],
                    ['name' => __('تاریخ ثبت', 'sedrazavi-companion'), 'value' => $appointment['created_at']],
                ],
            ];
        }
        return ['data' => $export_items, 'done' => true];
    }

    /**
     * WP Privacy Data Eraser (Section 8.4)
     */
    public function register_privacy_eraser($erasers) {
        $erasers['sedrazavi-legal-intake'] = [
            'eraser_friendly_name' => __('پاک‌سازی درخواست‌های مشاوره حقوقی SedRazavi', 'sedrazavi-companion'),
            'callback'             => [$this, 'erase_user_personal_data'],
        ];
        return $erasers;
    }

    public function erase_user_personal_data($email_address, $page = 1) {
        global $wpdb;
        $user = get_user_by('email', $email_address);
        $phone = $user ? $this->normalize_iranian_phone((string) get_user_meta($user->ID, '_sedrazavi_phone', true)) : '';
        if ($phone === '') {
            return ['items_removed' => 0, 'items_retained' => false, 'messages' => [], 'done' => true];
        }
        $intake_table = $this->get_intake_table();
        $appointment_table = $this->get_appointment_table();
        $removed_intakes = $wpdb->delete($intake_table, ['phone' => $phone], ['%s']);
        $removed_appointments = $wpdb->delete($appointment_table, ['phone' => $phone], ['%s']);
        if ($removed_intakes === false || $removed_appointments === false) {
            return [
                'items_removed' => 0,
                'items_retained' => true,
                'messages' => [__('پاک‌سازی کامل داده‌ها انجام نشد؛ لطفاً اجرای درخواست را پس از بررسی خطای پایگاه داده تکرار کنید.', 'sedrazavi-companion')],
                'done' => false,
            ];
        }

        // Legacy option snapshots remain during migration reconciliation; erase
        // matching PII there as well so a backup copy cannot defeat a privacy request.
        $legacy_removed = 0;
        $legacy_update_failed = false;
        foreach ([
            'sedrazavi_legal_intake_records',
            'sedrazavi_legal_appointments_records',
        ] as $legacy_option) {
            $legacy_rows = get_option($legacy_option, []);
            if (!is_array($legacy_rows)) {
                continue;
            }
            $filtered_rows = [];
            foreach ($legacy_rows as $legacy_row) {
                $legacy_phone = is_array($legacy_row) ? $this->normalize_iranian_phone($legacy_row['phone'] ?? '') : '';
                if ($legacy_phone !== '' && hash_equals($phone, $legacy_phone)) {
                    $legacy_removed++;
                    continue;
                }
                $filtered_rows[] = $legacy_row;
            }
            if (count($filtered_rows) !== count($legacy_rows)
                && !update_option($legacy_option, array_values($filtered_rows), false)) {
                $legacy_update_failed = true;
            }
        }
        if ($legacy_update_failed) {
            return [
                'items_removed' => (int) $removed_intakes + (int) $removed_appointments,
                'items_retained' => true,
                'messages' => [__('داده‌های اصلی حذف شدند اما پاک‌سازی نسخه مهاجرتی کامل نشد؛ اجرای درخواست باید دوباره بررسی شود.', 'sedrazavi-companion')],
                'done' => false,
            ];
        }
        return [
            'items_removed' => (int) $removed_intakes + (int) $removed_appointments + $legacy_removed,
            'items_retained' => false,
            'messages' => [__('داده‌های مشاوره و نوبت‌های مرتبط با حساب کاربر حذف گردید.', 'sedrazavi-companion')],
            'done' => true,
        ];
    }

    /**
     * Scheduled Retention Policy Purge (Section 4.3)
     */
    public function schedule_retention_purge() {
        if (!wp_next_scheduled('sedrazavi_purge_expired_intake_cron')) {
            wp_schedule_event(time(), 'daily', 'sedrazavi_purge_expired_intake_cron');
        }
    }

    public function execute_retention_purge() {
        global $wpdb;
        $intake_table = $this->get_intake_table();
        $now = current_time('mysql', true);
        $purged_count = $wpdb->query($wpdb->prepare(
            "DELETE FROM {$intake_table} WHERE retention_expires < %s",
            $now
        ));
        if ($purged_count === false) {
            error_log('[SedRazavi] Legal intake retention purge failed: ' . $wpdb->last_error);
            return;
        }
        $rate_table = $wpdb->prefix . 'sedrazavi_legal_rate_limits';
        $wpdb->query($wpdb->prepare("DELETE FROM {$rate_table} WHERE expires_at < %d", time()));

        // Apply the same expiry policy to the retained migration snapshot.
        $legacy_rows = get_option('sedrazavi_legal_intake_records', []);
        if (is_array($legacy_rows)) {
            $legacy_filtered = [];
            $legacy_purged = 0;
            foreach ($legacy_rows as $legacy_row) {
                if (!empty($legacy_row['retention_expires']) && $legacy_row['retention_expires'] < $now) {
                    $legacy_purged++;
                    continue;
                }
                $legacy_filtered[] = $legacy_row;
            }
            if ($legacy_purged > 0) {
                update_option('sedrazavi_legal_intake_records', $legacy_filtered, false);
                $purged_count = (int) $purged_count + $legacy_purged;
            }
        }
        if ($purged_count > 0) {
            $this->log_audit_event('intake_retention_purge', ['purged_count' => (int) $purged_count]);
        }
    }

    /**
     * Persian Digits and Phone Normalizer
     */
    private function normalize_iranian_phone($str) {
        $persian = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        $arabic  = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        $latin   = ['0','1','2','3','4','5','6','7','8','9'];
        $str = str_replace($persian, $latin, $str);
        $str = str_replace($arabic, $latin, $str);
        $str = preg_replace('/[^0-9]/', '', $str);

        if (strpos($str, '98') === 0 && strlen($str) === 12) {
            $str = '0' . substr($str, 2);
        } elseif (strlen($str) === 10 && strpos($str, '9') === 0) {
            $str = '0' . $str;
        }
        return $str;
    }

    private function get_persian_weekday($dayNumber) {
        $days = [
            1 => 'دوشنبه',
            2 => 'سه‌شنبه',
            3 => 'چهارشنبه',
            4 => 'پنج‌شنبه',
            5 => 'جمعه',
            6 => 'شنبه',
            7 => 'یک‌شنبه',
        ];
        return $days[$dayNumber] ?? 'روز کاری';
    }

    private function log_audit_event($action, $data = []) {
        if (class_exists('SedRazavi_Audit_Logger') && is_callable(['SedRazavi_Audit_Logger', 'log'])) {
            // Signature: log(action, object_type, object_id, details).
            SedRazavi_Audit_Logger::log($action, 'legal_intake', '', is_array($data) ? $data : []);
        }
    }
}
