<?php
/**
 * Lightweight contract tests for object-level legal case authorization.
 * Run with: php tests/test-legal-access-control.php
 */
define('ABSPATH', __DIR__);
$GLOBALS['srlc_test_posts'] = [];
$GLOBALS['srlc_test_meta'] = [];
$GLOBALS['srlc_test_users'] = [];
$GLOBALS['srlc_test_roles'] = [];
class SRLC_Test_Role { public $caps=[]; public function __construct($caps=[]){$this->caps=$caps;} public function add_cap($cap){$this->caps[$cap]=true;} public function remove_cap($cap){unset($this->caps[$cap]);} }
function get_role($slug){return $GLOBALS['srlc_test_roles'][$slug]??null;}
function add_role($slug,$label,$caps){$role=new SRLC_Test_Role($caps);$GLOBALS['srlc_test_roles'][$slug]=$role;return $role;}
function update_option($name,$value,$autoload=null){$GLOBALS['srlc_test_options'][$name]=$value;return true;}
function __($text,$domain=null){return $text;}
function add_action(...$args) {}
function add_filter(...$args) {}
function get_post($id) { return $GLOBALS['srlc_test_posts'][$id] ?? null; }
function get_userdata($id) { return $GLOBALS['srlc_test_users'][$id] ?? null; }
function get_post_meta($id, $key, $single = true) { return $GLOBALS['srlc_test_meta'][$id][$key] ?? ''; }
function get_user_meta($id, $key, $single = true) { return ''; }
function absint($value) { return abs((int) $value); }
function user_can($user, $cap) {
    if (is_numeric($user)) { $user = $GLOBALS['srlc_test_users'][(int) $user] ?? null; }
    return is_object($user) && !empty($user->caps[$cap]);
}
function current_user_can($cap) { return false; }
function is_admin() { return false; }
function get_current_user_id() { return 0; }
require_once __DIR__ . '/../sedrazavi-legal-core/includes/class-access-control.php';
require_once __DIR__ . '/../wordpress-theme/inc/class-case-data-service.php';
$GLOBALS['srlc_test_roles']['administrator']=new SRLC_Test_Role(['manage_options'=>true]);
SRLC_Access_Control::sync_roles();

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
$GLOBALS['srlc_test_users'][99] = (object) ['ID'=>99,'roles'=>['author'],'caps'=>[]];
$GLOBALS['srlc_test_posts'][300] = (object) ['ID'=>300,'post_type'=>'sedrazavi_case','post_author'=>99];
$GLOBALS['srlc_test_meta'][300] = ['_sedrazavi_client_user_id'=>7];
$GLOBALS['srlc_test_posts'][400] = (object) ['ID'=>400,'post_type'=>'sr_legal_case','post_author'=>99];
$GLOBALS['srlc_test_meta'][400] = [
    '_srlc_client_user_id'=>7,
    '_srlc_assigned_attorney_id'=>8,
    '_srlc_assistant_user_id'=>9,
];

srlc_assert(empty(get_role('legal_client')->caps['manage_options']) && empty(get_role('legal_client')->caps['manage_srlc_case_assignments']), 'client role is stripped of elevated admin and assignment capabilities');
srlc_assert(!get_role('associate_attorney')->caps['manage_srlc_case_assignments'] && !get_role('associate_attorney')->caps['sr_legal_manage_all_cases'], 'associate role cannot reassign ownership or view all cases');
srlc_assert(!empty(get_role('senior_attorney')->caps['manage_srlc_case_assignments']) && !empty(get_role('senior_attorney')->caps['sr_legal_manage_all_cases']), 'senior attorney receives case assignment and oversight capabilities');
srlc_assert(!empty(get_role('legal_secretary')->caps['manage_srlc_consultations']) && empty(get_role('legal_secretary')->caps['edit_sr_legal_cases']), 'secretary can triage consultations but cannot edit case records');
srlc_assert(SRLC_Access_Control::map_case_capabilities([], 'read_post', 7, [100]) === ['read'], 'assigned client can read only their case');
srlc_assert(SRLC_Access_Control::map_case_capabilities([], 'read_sr_legal_case', 7, [100]) === ['read'], 'WordPress custom read meta capability is mapped for assigned clients');
srlc_assert(SRLC_Access_Control::map_case_capabilities([], 'read_post', 10, [100]) === ['do_not_allow'], 'unassigned associate cannot read another case');
srlc_assert(SRLC_Access_Control::map_case_capabilities([], 'edit_post', 7, [100]) === ['do_not_allow'], 'client cannot edit case records');
srlc_assert(SRLC_Access_Control::map_case_capabilities([], 'edit_post', 8, [100]) === ['edit_sr_legal_cases'], 'assigned associate can edit assigned case');
srlc_assert(SRLC_Access_Control::map_case_capabilities([], 'edit_sr_legal_case', 8, [100]) === ['edit_sr_legal_cases'], 'WordPress custom edit meta capability is mapped for assigned attorneys');
srlc_assert(SRLC_Access_Control::map_case_capabilities([], 'edit_post', 9, [100]) === ['edit_sr_legal_cases'], 'assigned paralegal can edit assigned case');
srlc_assert(SRLC_Access_Control::map_case_capabilities([], 'delete_post', 8, [100]) === ['do_not_allow'], 'associate cannot delete case records');
srlc_assert(SRLC_Access_Control::map_case_capabilities([], 'delete_sr_legal_case', 8, [100]) === ['do_not_allow'], 'WordPress custom delete meta capability denies unauthorized associates');
srlc_assert(SRLC_Access_Control::map_case_capabilities([], 'delete_post', 11, [100]) === ['delete_sr_legal_cases'], 'senior attorney with case-management authority can delete assigned records');
 srlc_assert(SRLC_Access_Control::map_case_capabilities(['edit_posts'], 'edit_post', 8, [200]) === ['edit_posts'], 'authorization filter leaves unrelated post types unchanged');
srlc_assert(!SedRazavi_Case_Data_Service::can_user_access_case(300, 99), 'legacy case author without explicit client or staff assignment is denied');
srlc_assert(SedRazavi_Case_Data_Service::can_user_access_case(300, 7), 'explicitly assigned legacy client can access the case');
srlc_assert(!SedRazavi_Case_Data_Service::can_user_access_case(300, 8), 'unrelated legacy attorney cannot access the case');
srlc_assert(SedRazavi_Case_Data_Service::can_user_access_case(400, 7), 'legacy portal service recognizes Legal Core client assignment metadata');
srlc_assert(SedRazavi_Case_Data_Service::can_user_access_case(400, 8), 'legacy portal service recognizes Legal Core attorney assignment metadata');
srlc_assert(SedRazavi_Case_Data_Service::can_user_access_case(400, 9), 'legacy portal service recognizes Legal Core assistant assignment metadata');
srlc_assert(!SedRazavi_Case_Data_Service::can_user_access_case(400, 99), 'Legal Core case author without explicit assignment remains denied');
srlc_assert(!SedRazavi_Case_Data_Service::can_user_access_case(400, 10), 'unrelated user cannot access Legal Core case through legacy service');
srlc_assert(SedRazavi_Case_Data_Service::can_user_access_case(400, 11), 'Legal Core case manager retains privileged access through the legacy portal service');
srlc_assert(in_array('sr_legal_case', SedRazavi_Case_Data_Service::get_confidential_cpts(), true), 'Legal Core case CPT is included in legacy confidential query exclusions');

// Private matter-document binding must fail closed and use the private vault only.
require_once __DIR__ . '/../sedrazavi-companion/includes/class-legal-matter-portal.php';
$portal_reflection = new ReflectionClass('SedRazavi_Legal_Matter_Portal');
$portal = $portal_reflection->newInstanceWithoutConstructor();
$document_binding = $portal_reflection->getMethod('is_document_bound_to_matter');
$document_binding->setAccessible(true);
$GLOBALS['srlc_test_posts'][501] = (object) ['ID'=>501,'post_type'=>'attachment','post_parent'=>400,'post_status'=>'inherit'];
$GLOBALS['srlc_test_posts'][502] = (object) ['ID'=>502,'post_type'=>'attachment','post_parent'=>300,'post_status'=>'inherit'];
$GLOBALS['srlc_test_posts'][601] = (object) ['ID'=>601,'post_type'=>'sr_legal_document','post_status'=>'private'];
$GLOBALS['srlc_test_posts'][602] = (object) ['ID'=>602,'post_type'=>'sr_legal_document','post_status'=>'private'];
$GLOBALS['srlc_test_meta'][601] = ['_srlc_case_id'=>400];
$GLOBALS['srlc_test_meta'][602] = ['_srlc_case_id'=>300];
srlc_assert(!$document_binding->invoke($portal, 'unverified-document', ['post_id'=>400,'documents'=>[]]), 'unlisted non-attachment document is denied when matter has no document manifest');
srlc_assert(!$document_binding->invoke($portal, '501', ['post_id'=>400,'documents'=>[]]), 'public Media Library attachment is denied even when parented to the matter');
srlc_assert(!$document_binding->invoke($portal, '502', ['post_id'=>400,'documents'=>[]]), 'attachment parented to a different matter is denied');
srlc_assert(!$document_binding->invoke($portal, '999', ['post_id'=>400,'documents'=>[]]), 'missing document ID is denied when no document manifest exists');
srlc_assert($document_binding->invoke($portal, '601', ['post_id'=>400,'documents'=>[]]), 'private vault document bound to the exact matter is accepted');
srlc_assert(!$document_binding->invoke($portal, '602', ['post_id'=>400,'documents'=>[]]), 'private vault document bound to another matter is denied');
srlc_assert($document_binding->invoke($portal, 'vault-doc-1', ['post_id'=>400,'documents'=>[['id'=>'vault-doc-1']]]), 'explicitly listed non-numeric vault identifier is accepted');
srlc_assert(!$document_binding->invoke($portal, 'vault-doc-2', ['post_id'=>400,'documents'=>[['id'=>'vault-doc-1']]]), 'document absent from a non-empty matter manifest is denied');

echo "PASS: all legal access-control contract tests passed\n";
