<?php
/**
 * Lightweight contract tests for object-level legal case authorization.
 * Run with: php tests/test-legal-access-control.php
 */
define('ABSPATH', __DIR__);
$GLOBALS['srlc_test_posts'] = [];
$GLOBALS['srlc_test_meta'] = [];
$GLOBALS['srlc_test_users'] = [];
function add_action(...$args) {}
function add_filter(...$args) {}
function get_post($id) { return $GLOBALS['srlc_test_posts'][$id] ?? null; }
function get_userdata($id) { return $GLOBALS['srlc_test_users'][$id] ?? null; }
function get_post_meta($id, $key, $single = true) { return $GLOBALS['srlc_test_meta'][$id][$key] ?? ''; }
function user_can($user, $cap) { return !empty($user->caps[$cap]); }
function current_user_can($cap) { return false; }
function is_admin() { return false; }
function get_current_user_id() { return 0; }
require_once __DIR__ . '/../sedrazavi-legal-core/includes/class-access-control.php';

function srlc_assert($condition, $message) {
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
    echo "PASS: {$message}\n";
}

$GLOBALS['srlc_test_posts'][100] = (object) ['ID'=>100,'post_type'=>'sr_legal_case','post_author'=>99];
$GLOBALS['srlc_test_posts'][200] = (object) ['ID'=>200,'post_type'=>'post','post_author'=>99];
$GLOBALS['srlc_test_meta'][100] = [
    '_srlc_client_user_id'=>7,
    '_srlc_assigned_attorney_id'=>8,
    '_srlc_assistant_user_id'=>9,
];
$GLOBALS['srlc_test_users'][7] = (object) ['ID'=>7,'roles'=>['legal_client'],'caps'=>[]];
$GLOBALS['srlc_test_users'][8] = (object) ['ID'=>8,'roles'=>['associate_attorney'],'caps'=>['edit_sr_legal_cases'=>true]];
$GLOBALS['srlc_test_users'][9] = (object) ['ID'=>9,'roles'=>['paralegal'],'caps'=>['edit_sr_legal_cases'=>true]];
$GLOBALS['srlc_test_users'][10] = (object) ['ID'=>10,'roles'=>['associate_attorney'],'caps'=>['edit_sr_legal_cases'=>true]];
$GLOBALS['srlc_test_users'][11] = (object) ['ID'=>11,'roles'=>['senior_attorney'],'caps'=>['sr_legal_manage_all_cases'=>true,'delete_sr_legal_cases'=>true]];

srlc_assert(SRLC_Access_Control::map_case_capabilities([], 'read_post', 7, [100]) === ['read'], 'assigned client can read only their case');
srlc_assert(SRLC_Access_Control::map_case_capabilities([], 'read_post', 10, [100]) === ['do_not_allow'], 'unassigned associate cannot read another case');
srlc_assert(SRLC_Access_Control::map_case_capabilities([], 'edit_post', 7, [100]) === ['do_not_allow'], 'client cannot edit case records');
srlc_assert(SRLC_Access_Control::map_case_capabilities([], 'edit_post', 8, [100]) === ['edit_sr_legal_cases'], 'assigned associate can edit assigned case');
srlc_assert(SRLC_Access_Control::map_case_capabilities([], 'edit_post', 9, [100]) === ['edit_sr_legal_cases'], 'assigned paralegal can edit assigned case');
srlc_assert(SRLC_Access_Control::map_case_capabilities([], 'delete_post', 8, [100]) === ['do_not_allow'], 'associate cannot delete case records');
srlc_assert(SRLC_Access_Control::map_case_capabilities([], 'delete_post', 11, [100]) === ['delete_sr_legal_cases'], 'senior attorney with case-management authority can delete assigned records');
srlc_assert(SRLC_Access_Control::map_case_capabilities(['edit_posts'], 'edit_post', 8, [200]) === ['edit_posts'], 'authorization filter leaves unrelated post types unchanged');
echo "PASS: all legal access-control contract tests passed\n";
