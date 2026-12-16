<?php
/**
 * Live WordPress integration checks for email OTP login.
 * Run only inside the isolated disposable E2E WordPress container.
 */
if (!defined('ABSPATH') || !class_exists('SedRazavi_REST_API')) {
    fwrite(STDERR, "Email OTP E2E: WordPress/theme REST API is not loaded.\n");
    exit(1);
}
// Keep headers available for the authenticated session issued by the OTP verifier.\nob_start();\n
require_once ABSPATH . 'wp-admin/includes/user.php';

function sr_otp_assert($condition, $message) {
    if (!$condition) {
        fwrite(STDERR, "FAIL: " . $message . "\n");
        exit(1);
    }
    echo "PASS: " . $message . "\n";
}

function sr_otp_request($method, $params, $headers = array()) {
    $request = new WP_REST_Request($method, '/sedrazavi/v1/auth/email-otp-' . ($method === 'POST' ? 'send' : 'verify'));
    foreach ($params as $key => $value) {
        $request->set_param($key, $value);
    }
    foreach ($headers as $key => $value) {
        $request->set_header($key, $value);
    }
    return $request;
}

function sr_otp_send_and_capture($email, $mail_should_succeed = true) {
    $captured = '';
    $filter = function($pre, $atts) use (&$captured, $mail_should_succeed) {
        $captured = isset($atts['message']) ? (string) $atts['message'] : '';
        return $mail_should_succeed ? true : false;
    };
    add_filter('pre_wp_mail', $filter, 10, 2);
    $response = SedRazavi_REST_API::handle_email_otp_send(sr_otp_request('POST', array('email' => $email)));
    remove_filter('pre_wp_mail', $filter, 10);
    $data = $response instanceof WP_REST_Response ? $response->get_data() : array();
    $code = '';
    if ($mail_should_succeed && preg_match('/(?<![0-9])([0-9]{6})(?![0-9])/', $captured, $match)) {
        $code = $match[1];
    }
    return array($response, $data, $code);
}

$subscriber_email = 'otp-subscriber-' . wp_generate_password(8, false, false) . '@example.com';
$subscriber_id = wp_insert_user(array(
    'user_login' => 'otp_sub_' . wp_generate_password(8, false, false),
    'user_email' => $subscriber_email,
    'user_pass'  => wp_generate_password(24, true, true),
    'role'       => 'subscriber',
));
sr_otp_assert(!is_wp_error($subscriber_id) && $subscriber_id > 0, 'test subscriber account created');

list($send_response, $send_data, $code) = sr_otp_send_and_capture($subscriber_email, true);
sr_otp_assert($send_response instanceof WP_REST_Response && $send_response->get_status() === 200 && !empty($send_data['success']), 'OTP send succeeds when mail transport accepts the message');
sr_otp_assert((bool) preg_match('/^[0-9]{6}$/', $code), 'mail payload contains a six-digit OTP for test capture');

$verify = SedRazavi_REST_API::handle_email_otp_verify(sr_otp_request('POST', array('email' => $subscriber_email, 'code' => $code)));
$verify_data = $verify instanceof WP_REST_Response ? $verify->get_data() : array();
sr_otp_assert($verify instanceof WP_REST_Response && $verify->get_status() === 200 && !empty($verify_data['success']), 'valid OTP creates an authenticated WordPress session');
sr_otp_assert(get_current_user_id() === (int) $subscriber_id, 'authenticated session resolves to the verified account');

$replay = SedRazavi_REST_API::handle_email_otp_verify(sr_otp_request('POST', array('email' => $subscriber_email, 'code' => $code)));
sr_otp_assert($replay instanceof WP_REST_Response && $replay->get_status() === 401, 'OTP cannot be replayed after successful consumption');

wp_logout();

$unknown_email = 'otp-unknown-' . wp_generate_password(8, false, false) . '@example.com';
list($unknown_send, $unknown_data, $unknown_code) = sr_otp_send_and_capture($unknown_email, true);
sr_otp_assert($unknown_send instanceof WP_REST_Response && $unknown_send->get_status() === 200 && $unknown_code !== '', 'unknown-account challenge can be issued without disclosing account existence');
$unknown_verify = SedRazavi_REST_API::handle_email_otp_verify(sr_otp_request('POST', array('email' => $unknown_email, 'code' => $unknown_code)));
sr_otp_assert($unknown_verify instanceof WP_REST_Response && $unknown_verify->get_status() === 401 && !is_user_logged_in(), 'unknown account is never provisioned or authenticated by login OTP');

$admin_email = 'otp-admin-' . wp_generate_password(8, false, false) . '@example.com';
$admin_id = wp_insert_user(array(
    'user_login' => 'otp_admin_' . wp_generate_password(8, false, false),
    'user_email' => $admin_email,
    'user_pass'  => wp_generate_password(24, true, true),
    'role'       => 'administrator',
));
sr_otp_assert(!is_wp_error($admin_id) && $admin_id > 0, 'test administrator account created');
list($admin_send, $admin_send_data, $admin_code) = sr_otp_send_and_capture($admin_email, true);
sr_otp_assert($admin_send instanceof WP_REST_Response && $admin_send->get_status() === 200 && $admin_code !== '', 'administrator challenge dispatch can be tested');
$admin_verify = SedRazavi_REST_API::handle_email_otp_verify(sr_otp_request('POST', array('email' => $admin_email, 'code' => $admin_code)));
sr_otp_assert($admin_verify instanceof WP_REST_Response && $admin_verify->get_status() === 403 && !is_user_logged_in(), 'administrator cannot authenticate with email OTP alone');

$mail_fail_email = 'otp-mailfail-' . wp_generate_password(8, false, false) . '@example.com';
list($mail_fail_response, $mail_fail_data, $mail_fail_code) = sr_otp_send_and_capture($mail_fail_email, false);
sr_otp_assert($mail_fail_response instanceof WP_REST_Response && $mail_fail_response->get_status() === 503 && $mail_fail_code === '', 'failed mail transport does not issue a usable OTP');

wp_delete_user($subscriber_id);
wp_delete_user($admin_id);
wp_logout();

ob_end_flush();
echo "Email OTP live integration checks completed.\n";
