<?php
/**
 * Lightweight regression harness for confidential legal-case query isolation.
 * Run with: php tests/access-control-query-test.php
 */
define('ABSPATH', __DIR__ . '/');
$GLOBALS['srlc_test_user_id'] = 0;
$GLOBALS['srlc_test_is_admin'] = false;
function add_action(...$args) {}
function add_filter(...$args) {}
function is_admin() { return (bool) $GLOBALS['srlc_test_is_admin']; }
function get_current_user_id() { return (int) $GLOBALS['srlc_test_user_id']; }
function current_user_can($cap) { return !empty($GLOBALS['srlc_test_caps'][$cap]); }
class WP_Query {
    private $vars;
    public function __construct($vars = []) { $this->vars = $vars; }
    public function get($key) { return $this->vars[$key] ?? null; }
    public function set($key, $value) { $this->vars[$key] = $value; }
    public function is_main_query() { return true; }
    public $suppress_filters = true;
}
class SRLC_Test_DB {
    public $posts = 'wp_posts';
    public $postmeta = 'wp_postmeta';
    public function prepare($query, ...$args) {
        $args = array_map(static function($value) {
            if (is_int($value)) { return (string) $value; }
            return "'" . str_replace("'", "''", (string) $value) . "'";
        }, $args);
        return vsprintf($query, $args);
    }
}
$GLOBALS['wpdb'] = new SRLC_Test_DB();
require_once __DIR__ . '/../includes/class-access-control.php';

function srlc_assert($condition, $message) {
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

$anonymous = new WP_Query(['post_type' => 'sr_legal_case', 'post_status' => 'private']);
SRLC_Access_Control::restrict_case_queries($anonymous);
srlc_assert($anonymous->get('_srlc_deny_case_rows') === true, 'anonymous case queries must fail closed');
$anonymous_where = SRLC_Access_Control::filter_case_owner_where(' WHERE 1=1', $anonymous);
srlc_assert(strpos($anonymous_where, "post_type <> 'sr_legal_case'") !== false, 'anonymous case SQL must exclude confidential records');

$GLOBALS['srlc_test_user_id'] = 42;
$owned = new WP_Query(['post_type' => 'sr_legal_case', 'post_status' => 'private']);
SRLC_Access_Control::restrict_case_queries($owned);
srlc_assert($owned->get('_srlc_owner_filter_user') === 42, 'authenticated non-admin query must receive owner filter');
$where = SRLC_Access_Control::filter_case_owner_where(' WHERE 1=1', $owned);
srlc_assert(strpos($where, 'wp_posts.post_author') === false, 'query must not treat unassigned post author as confidential case owner');
srlc_assert(strpos($where, 'EXISTS (SELECT 1 FROM wp_postmeta') !== false, 'query must require explicit case assignment metadata');
srlc_assert(strpos($where, '_srlc_client_user_id') !== false, 'query must include canonical client ownership');
srlc_assert(strpos($where, '_sedrazavi_assigned_lawyer_id') !== false, 'query must include legacy assigned attorney mapping');

$GLOBALS['srlc_test_is_admin'] = true;
$secondary_admin_query = new WP_Query(['post_type' => 'sr_legal_case']);
SRLC_Access_Control::restrict_case_queries($secondary_admin_query);
srlc_assert($secondary_admin_query->get('_srlc_owner_filter_user') === 42, 'secondary wp-admin queries must not bypass owner filtering');
srlc_assert($secondary_admin_query->suppress_filters === false, 'case queries must not permit suppress_filters to disable ACL SQL');

$broad = new WP_Query([]);
SRLC_Access_Control::restrict_case_queries($broad);
$broad_where = SRLC_Access_Control::filter_case_owner_where(' WHERE 1=1', $broad);
srlc_assert(strpos($broad_where, "post_type <> 'sr_legal_case'") !== false, 'implicit all-post-type queries must isolate confidential cases');

$anonymous_broad = new WP_Query([]);
$GLOBALS['srlc_test_user_id'] = 0;
SRLC_Access_Control::restrict_case_queries($anonymous_broad);
$anonymous_broad_where = SRLC_Access_Control::filter_case_owner_where(' WHERE 1=1', $anonymous_broad);
srlc_assert(strpos($anonymous_broad_where, "post_type <> 'sr_legal_case'") !== false, 'anonymous broad queries must exclude confidential cases');
$GLOBALS['srlc_test_user_id'] = 42;
$GLOBALS['srlc_test_is_admin'] = false;

$mixed = new WP_Query(['post_type' => ['post', 'sr_legal_case']]);
SRLC_Access_Control::restrict_case_queries($mixed);
$mixed_where = SRLC_Access_Control::filter_case_owner_where(' WHERE 1=1', $mixed);
srlc_assert(strpos($mixed_where, "post_type <> 'sr_legal_case'") !== false, 'mixed query filter must be scoped to legal cases');

$GLOBALS['srlc_test_caps'] = ['sr_legal_manage_all_cases' => true];
$privileged = new WP_Query(['post_type' => 'sr_legal_case']);
SRLC_Access_Control::restrict_case_queries($privileged);
srlc_assert($privileged->get('_srlc_owner_filter_user') === null, 'authorized case managers must not be restricted to own records');

echo "PASS: legal case query isolation regression harness (7 scenarios)\n";
