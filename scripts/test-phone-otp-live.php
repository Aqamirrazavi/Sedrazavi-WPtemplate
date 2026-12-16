<?php
/**
 * Live phone OTP login integration checks for the isolated disposable WordPress container.
 */
if (!defined('ABSPATH') || !function_exists('sedrazavi_api_handle_otp_send') || !function_exists('sedrazavi_api_handle_otp_verify')) {
    fwrite(STDERR, "Phone OTP E2E: phone authentication module is not loaded.\n");
    exit(1);
}
// Buffer assertions until after wp_set_auth_cookie() so the CLI test does not emit output before headers.\nob_start();\n
function sr_phone_otp_assert($condition, $message) {
    if (!$condition) {
        fwrite(STDERR, "FAIL: " . $message . "\n");
        exit(1);
    }
    echo "PASS: " . $message . "\n";
}

$phone = '0912' . (string) random_int(1000000, 9999999);
$captured_code = '';
$capture = function($previous, $to, $pattern, $params) use (&$captured_code) {
    if (isset($params['code'])) {
        $captured_code = (string) $params['code'];
    }
    // Simulate a provider-confirmed delivery without making a real SMS request.
    return true;
};
add_filter('sedrazavi_send_sms_result', $capture, 1, 4);

$send_request = new WP_REST_Request('POST', '/sedrazavi/v1/otp/send');
$send_request->set_param('phone', $phone);
$send = sedrazavi_api_handle_otp_send($send_request);
$send_data = $send instanceof WP_REST_Response ? $send->get_data() : [];
sr_phone_otp_assert($send instanceof WP_REST_Response && $send->get_status() === 200 && !empty($send_data['otpToken']), 'phone OTP challenge is issued');
sr_phone_otp_assert((bool) preg_match('/^[0-9]{6}$/', $captured_code), 'SMS dispatch hook receives a six-digit test code');
sr_phone_otp_assert(!isset($send_data['code']) && !isset($send_data['otp']), 'OTP code is never returned in the REST response');

$verify_request = new WP_REST_Request('POST', '/sedrazavi/v1/otp/verify');
$verify_request->set_param('phone', $phone);
$verify_request->set_param('otpToken', $send_data['otpToken']);
$verify_request->set_param('code', $captured_code);
$verified = sedrazavi_api_handle_otp_verify($verify_request);
$verified_data = $verified instanceof WP_REST_Response ? $verified->get_data() : [];
sr_phone_otp_assert($verified instanceof WP_REST_Response && $verified->get_status() === 200 && !empty($verified_data['logged_in']), 'valid phone OTP issues an authenticated WordPress session');
sr_phone_otp_assert(get_current_user_id() === (int) ($verified_data['user_id'] ?? 0), 'session is bound to the phone-verified user');
sr_phone_otp_assert(!empty($verified_data['nonce']), 'authenticated REST nonce is returned');
$user = get_user_by('id', get_current_user_id());
sr_phone_otp_assert($user && in_array('sr_client', (array) $user->roles, true), 'new phone identity receives the client role');

$replay = sedrazavi_api_handle_otp_verify($verify_request);
sr_phone_otp_assert(is_wp_error($replay) && $replay->get_error_code() === 'expired_otp', 'consumed OTP challenge cannot be replayed');
wp_logout();

// A verified phone number attached to a privileged account must never grant
// access through the client-facing OTP endpoint.
$admin_phone = '0912' . (string) random_int(1000000, 9999999);
$admin_user_id = wp_insert_user(array(
    'user_login' => 'sr_otp_admin_' . wp_generate_password(6, false, false),
    'user_pass' => wp_generate_password(32, true, true),
    'user_email' => 'otp-admin-' . wp_generate_password(8, false, false) . '@example.test',
    'role' => 'administrator',
));
sr_phone_otp_assert(!is_wp_error($admin_user_id) && $admin_user_id > 0, 'privileged test identity is provisioned');
update_user_meta($admin_user_id, '_sedrazavi_phone', $admin_phone);
$admin_send_request = new WP_REST_Request('POST', '/sedrazavi/v1/otp/send');
$admin_send_request->set_param('phone', $admin_phone);
$admin_send = sedrazavi_api_handle_otp_send($admin_send_request);
$admin_send_data = $admin_send instanceof WP_REST_Response ? $admin_send->get_data() : [];
sr_phone_otp_assert($admin_send instanceof WP_REST_Response && !empty($admin_send_data['otpToken']) && preg_match('/^[0-9]{6}$/', $captured_code), 'privileged phone receives challenge but not authentication');
$admin_verify_request = new WP_REST_Request('POST', '/sedrazavi/v1/otp/verify');
$admin_verify_request->set_param('phone', $admin_phone);
$admin_verify_request->set_param('otpToken', $admin_send_data['otpToken']);
$admin_verify_request->set_param('code', $captured_code);
$admin_verify = sedrazavi_api_handle_otp_verify($admin_verify_request);
sr_phone_otp_assert(is_wp_error($admin_verify) && $admin_verify->get_error_code() === 'otp_client_login_only', 'administrator OTP login is blocked');
sr_phone_otp_assert(get_current_user_id() === 0, 'blocked privileged OTP does not establish a session');
require_once ABSPATH . 'wp-admin/includes/user.php';
wp_delete_user((int) $admin_user_id);

remove_filter('sedrazavi_send_sms_result', $capture, 1);
ob_end_flush();
echo "Phone OTP live integration checks completed.\n";
