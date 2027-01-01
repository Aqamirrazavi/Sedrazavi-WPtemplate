<?php
/**
 * Plugin Name: SedRazavi Legal Core
 * Description: هسته مستقل و بومی خدمات حقوقی، پرونده‌های محرمانه و درخواست مشاوره؛ بدون وابستگی به شورت‌کد یا صفحه‌ساز.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 8.2
 * Text Domain: sedrazavi-legal-core
 * License: GPL-2.0-or-later
 */
if (!defined('ABSPATH')) { exit; }
// Allow explicitly provisioned private storage in PHP-FPM and WP-CLI processes.
if (!defined('SRLC_PRIVATE_STORAGE_DIR') && getenv('SRLC_PRIVATE_STORAGE_DIR')) {
    define('SRLC_PRIVATE_STORAGE_DIR', (string) getenv('SRLC_PRIVATE_STORAGE_DIR'));
}
define('SRLC_VERSION', '1.1.0');
require_once plugin_dir_path(__FILE__) . 'includes/class-access-control.php';
SRLC_Access_Control::boot();
require_once plugin_dir_path(__FILE__) . 'includes/class-document-vault.php';
SRLC_Document_Vault::boot();
require_once plugin_dir_path(__FILE__) . 'includes/class-domain-audit.php';
SRLC_Domain_Audit::boot();
require_once plugin_dir_path(__FILE__) . 'includes/class-migration-ledger.php';
SRLC_Migration_Ledger::boot();
final class SedRazavi_Legal_Core {
 private static $instance = null;
 public static function instance() { if (null === self::$instance) { self::$instance = new self(); } return self::$instance; }
 private function __construct() {
  add_action('init', [$this,'register_content_types']);
  add_action('wp_enqueue_scripts', [$this,'enqueue_assets']);
  add_action('init', [$this,'register_consultation_block']);
  add_action('rest_api_init', [$this,'register_security_routes']);
  add_action('elementor/elements/categories_registered', [$this,'register_elementor_category']);
  add_action('elementor/widgets/register', [$this,'register_elementor_widgets']);
  add_action('elementor/frontend/after_register_styles', [$this,'register_elementor_styles']);
  add_action('admin_post_nopriv_srlc_submit_consultation', [$this,'handle_consultation']);
  add_action('admin_post_srlc_submit_consultation', [$this,'handle_consultation']);
  add_action('add_meta_boxes', [$this,'register_meta_boxes']);
  add_action('save_post_sr_legal_case', [$this,'save_case_meta'], 10, 2);
  add_filter('manage_sr_legal_case_posts_columns', [$this,'case_columns']);
  add_action('manage_sr_legal_case_posts_custom_column', [$this,'render_case_column'], 10, 2);
 }
 private function create_form_token() {
  $token=bin2hex(random_bytes(24));
  $owner=hash_hmac('sha256',(string)($_SERVER['REMOTE_ADDR']??''),wp_salt('nonce'));
  set_transient('srlc_form_token_'.hash('sha256',$token),$owner,10*MINUTE_IN_SECONDS);
  return $token;
 }
 public function register_security_routes() {
  register_rest_route('srlc/v1','/refresh-nonce',[
   'methods'=>'GET','permission_callback'=>'__return_true',
   'callback'=>function(){
    $response=new WP_REST_Response(['nonce'=>wp_create_nonce('srlc_consultation'),'token'=>$this->create_form_token()],200);
    $response->header('Cache-Control','no-store, no-cache, must-revalidate, max-age=0');
    $response->header('Pragma','no-cache');
    $response->header('Vary','Cookie');
    return $response;
   },
  ]);
 }
 public function register_elementor_category($elements_manager) {
  $elements_manager->add_category('sedrazavi-legal',['title'=>__('ابزارک‌های حقوقی SedRazavi','sedrazavi-legal-core'),'icon'=>'fa fa-balance-scale']);
 }
 public function register_elementor_styles() {
  $relative='assets/css/elementor-legal-services.css'; $path=plugin_dir_path(__FILE__).$relative;
  if (is_readable($path)) { wp_register_style('srlc-elementor-legal-services',plugin_dir_url(__FILE__).$relative,[],(string)filemtime($path)); }
  $relative='assets/css/elementor-legal-widgets.css'; $path=plugin_dir_path(__FILE__).$relative;
  if (is_readable($path)) { wp_register_style('srlc-elementor-legal-widgets',plugin_dir_url(__FILE__).$relative,[],(string)filemtime($path)); }
 }
 public function register_elementor_widgets($widgets_manager) {
  if (!class_exists('Elementor\\Widget_Base')) { return; }
  require_once plugin_dir_path(__FILE__).'includes/class-elementor-legal-services-widget.php';
  require_once plugin_dir_path(__FILE__).'includes/class-elementor-legal-widgets.php';
  foreach(['SRLC_Elementor_Legal_Services_Widget','SRLC_Elementor_Attorney_Profile_Widget','SRLC_Elementor_Expertise_Grid_Widget','SRLC_Elementor_Legal_FAQ_Widget','SRLC_Elementor_Consultation_CTA_Widget'] as $class){if(class_exists($class)){$widgets_manager->register(new $class());}}
 }
 public function enqueue_assets() {
  $relative = 'assets/css/consultation-form.css';
  $path = plugin_dir_path(__FILE__) . $relative;
  if (is_readable($path)) { wp_enqueue_style('srlc-consultation-form', plugin_dir_url(__FILE__) . $relative, [], (string) filemtime($path)); }
  if (is_singular()) {
   $post_id=get_queried_object_id();
   $has_form=$post_id && (has_block('sedrazavi-legal-core/consultation-form',$post_id) || is_page('contact'));
   if ($has_form) {
    $js='assets/js/consultation-nonce.js'; $js_path=plugin_dir_path(__FILE__).$js;
    if (is_readable($js_path)) { wp_enqueue_script('srlc-consultation-nonce',plugin_dir_url(__FILE__).$js,[],(string)filemtime($js_path),true); wp_localize_script('srlc-consultation-nonce','SRLCNonce',['endpoint'=>esc_url_raw(rest_url('srlc/v1/refresh-nonce'))]); }
   }
  }
 }
 public function register_content_types() {
  register_post_type('sr_legal_service', [
   'labels'=>['name'=>__('خدمات حقوقی','sedrazavi-legal-core'),'singular_name'=>__('خدمت حقوقی','sedrazavi-legal-core')],
   'public'=>true,'show_in_rest'=>true,'has_archive'=>true,'menu_icon'=>'dashicons-hammer',
   'supports'=>['title','editor','excerpt','thumbnail','page-attributes','revisions'],'rewrite'=>['slug'=>'legal-services'],'menu_position'=>25,
  ]);
  register_post_type('sr_legal_case', [
   'labels'=>['name'=>__('پرونده‌های حقوقی','sedrazavi-legal-core'),'singular_name'=>__('پرونده حقوقی','sedrazavi-legal-core')],
   'public'=>false,'publicly_queryable'=>false,'exclude_from_search'=>true,'show_ui'=>true,'show_in_menu'=>true,
   'show_in_rest'=>false,'has_archive'=>false,'menu_icon'=>'dashicons-lock','supports'=>['title','editor','author','revisions'],
   'capability_type'=>['sr_legal_case','sr_legal_cases'],'map_meta_cap'=>true,'capabilities'=>['edit_post'=>'edit_sr_legal_case','read_post'=>'read_sr_legal_case','delete_post'=>'delete_sr_legal_case','edit_posts'=>'edit_sr_legal_cases','edit_others_posts'=>'edit_others_sr_legal_cases','publish_posts'=>'publish_sr_legal_cases','read_private_posts'=>'read_private_sr_legal_cases','delete_posts'=>'delete_sr_legal_cases','delete_private_posts'=>'delete_sr_legal_cases','delete_published_posts'=>'delete_sr_legal_cases','delete_others_posts'=>'delete_others_sr_legal_cases','edit_private_posts'=>'edit_sr_legal_cases','edit_published_posts'=>'edit_sr_legal_cases','create_posts'=>'edit_sr_legal_cases'],
  ]);
  register_post_type('sr_legal_consult', [
   'labels'=>['name'=>__('درخواست‌های مشاوره','sedrazavi-legal-core'),'singular_name'=>__('درخواست مشاوره','sedrazavi-legal-core')],
   'public'=>false,'publicly_queryable'=>false,'exclude_from_search'=>true,'show_ui'=>true,'show_in_menu'=>'edit.php?post_type=sr_legal_case',
   'show_in_rest'=>false,'has_archive'=>false,'supports'=>['title','editor'],'show_in_menu'=>true,'map_meta_cap'=>false,'capability_type'=>['srlc_consultation','srlc_consultations'],'capabilities'=>['edit_post'=>'manage_srlc_consultations','read_post'=>'manage_srlc_consultations','delete_post'=>'manage_srlc_consultations','edit_posts'=>'manage_srlc_consultations','edit_others_posts'=>'manage_srlc_consultations','publish_posts'=>'manage_srlc_consultations','read_private_posts'=>'manage_srlc_consultations','delete_posts'=>'manage_srlc_consultations','delete_private_posts'=>'manage_srlc_consultations','delete_published_posts'=>'manage_srlc_consultations','delete_others_posts'=>'manage_srlc_consultations','edit_private_posts'=>'manage_srlc_consultations','edit_published_posts'=>'manage_srlc_consultations','create_posts'=>'manage_srlc_consultations'],
  ]);
  register_taxonomy('sr_legal_expertise',['sr_legal_service'],[
   'labels'=>['name'=>__('حوزه‌های تخصصی','sedrazavi-legal-core'),'singular_name'=>__('حوزه تخصصی','sedrazavi-legal-core')],
   'public'=>true,'show_in_rest'=>true,'hierarchical'=>true,'rewrite'=>['slug'=>'legal-expertise'],
  ]);
 }
 public function register_consultation_block() {
  register_block_type('sedrazavi-legal-core/consultation-form',[
   'api_version'=>3,'title'=>__('فرم درخواست مشاوره حقوقی','sedrazavi-legal-core'),'category'=>'widgets','icon'=>'forms',
   'description'=>__('فرم امن ثبت درخواست مشاوره؛ بدون شورت‌کد.','sedrazavi-legal-core'),
   'supports'=>['html'=>false,'align'=>['wide','full']],'render_callback'=>[$this,'render_consultation_block'],
  ]);
 }
 public function render_consultation_block($attributes=[], $content='') {
  $form_token=$this->create_form_token();
  $success=isset($_GET['srlc_sent']) && '1'===sanitize_text_field(wp_unslash($_GET['srlc_sent']));
  ob_start(); ?>
  <section class="srlc-form-wrap" aria-labelledby="srlc-form-title">
   <h2 id="srlc-form-title"><?php esc_html_e('درخواست مشاوره حقوقی','sedrazavi-legal-core'); ?></h2>
   <?php if ($success) : ?><p role="status"><?php esc_html_e('درخواست شما ثبت شد. برای هماهنگی با شما تماس گرفته خواهد شد.','sedrazavi-legal-core'); ?></p><?php endif; ?>
   <form class="srlc-form" data-srlc-nonce-refresh="1" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <input type="hidden" name="action" value="srlc_submit_consultation"><?php wp_nonce_field('srlc_consultation','srlc_nonce'); ?><input type="hidden" name="srlc_form_token" value="<?php echo esc_attr($form_token); ?>">
    <p class="srlc-form-status" data-srlc-form-status aria-live="polite"></p>
    <p><label for="srlc-name"><?php esc_html_e('نام و نام خانوادگی','sedrazavi-legal-core'); ?></label><input id="srlc-name" name="fullname" type="text" autocomplete="name" maxlength="120" required></p>
    <p><label for="srlc-phone"><?php esc_html_e('شماره تماس','sedrazavi-legal-core'); ?></label><input id="srlc-phone" name="phone" type="tel" autocomplete="tel" maxlength="30" required></p>
    <p><label for="srlc-email"><?php esc_html_e('ایمیل (اختیاری)','sedrazavi-legal-core'); ?></label><input id="srlc-email" name="email" type="email" autocomplete="email" maxlength="190"></p>
    <p><label for="srlc-topic"><?php esc_html_e('موضوع درخواست','sedrazavi-legal-core'); ?></label><select id="srlc-topic" name="topic" required><option value=""><?php esc_html_e('انتخاب کنید','sedrazavi-legal-core'); ?></option><?php foreach (['مشاوره حقوقی','امور کیفری','قراردادها و امور تجاری','امور خانواده','املاک و مستغلات','سایر موضوعات'] as $topic) : ?><option value="<?php echo esc_attr($topic); ?>"><?php echo esc_html($topic); ?></option><?php endforeach; ?></select></p>
    <p><label for="srlc-message"><?php esc_html_e('شرح کوتاه موضوع (از درج اطلاعات بسیار محرمانه خودداری کنید)','sedrazavi-legal-core'); ?></label><textarea id="srlc-message" name="message" rows="5" maxlength="3000" required></textarea></p>
    <div class="srlc-honeypot" aria-hidden="true"><label for="srlc-website">Website</label><input id="srlc-website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
    <p><label><input type="checkbox" name="consent" value="1" required> <?php esc_html_e('با ثبت این فرم، با تماس دفتر برای بررسی درخواست موافقم.','sedrazavi-legal-core'); ?></label></p>
    <button type="submit"><?php esc_html_e('ثبت درخواست','sedrazavi-legal-core'); ?></button>
   </form>
  </section>
  <?php return ob_get_clean();
 }
 public function handle_consultation() {
  if (!isset($_POST['srlc_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['srlc_nonce'])),'srlc_consultation')) { wp_die(esc_html__('درخواست معتبر نیست.','sedrazavi-legal-core'),'', ['response'=>403]); }
  if (!empty($_POST['website'])) { wp_die(esc_html__('درخواست ثبت نشد.','sedrazavi-legal-core'),'', ['response'=>400]); }
  $form_token=isset($_POST['srlc_form_token'])?sanitize_text_field(wp_unslash($_POST['srlc_form_token'])):'';
  $token_key='srlc_form_token_'.hash('sha256',$form_token);
  $token_owner=$form_token?get_transient($token_key):false;
  $expected_owner=hash_hmac('sha256',(string)($_SERVER['REMOTE_ADDR']??''),wp_salt('nonce'));
  if (!$token_owner || !hash_equals((string)$token_owner,$expected_owner)) { wp_die(esc_html__('نشست فرم منقضی شده است. صفحه را تازه‌سازی و دوباره تلاش کنید.','sedrazavi-legal-core'),'', ['response'=>403]); }
  delete_transient($token_key);
  if (empty($_POST['consent'])) { wp_die(esc_html__('تأیید رضایت الزامی است.','sedrazavi-legal-core'),'', ['response'=>400]); }
  $name=isset($_POST['fullname'])?sanitize_text_field(wp_unslash($_POST['fullname'])):'';
  $phone=isset($_POST['phone'])?sanitize_text_field(wp_unslash($_POST['phone'])):'';
  $email=isset($_POST['email'])?sanitize_email(wp_unslash($_POST['email'])):'';
  $topic=isset($_POST['topic'])?sanitize_text_field(wp_unslash($_POST['topic'])):'';
  $message=isset($_POST['message'])?sanitize_textarea_field(wp_unslash($_POST['message'])):'';
  if (!$name || !$phone || !$topic || !$message || strlen(preg_replace('/\D/','',$phone))<8) { wp_die(esc_html__('لطفاً اطلاعات الزامی را به‌درستی تکمیل کنید.','sedrazavi-legal-core'),'', ['response'=>400]); }
  $rate_key='srlc_rate_'.hash('sha256',(string)($_SERVER['REMOTE_ADDR']??'').wp_salt('nonce'));
  if (get_transient($rate_key)) { wp_die(esc_html__('درخواست دیگری اخیراً ثبت شده است. کمی بعد تلاش کنید.','sedrazavi-legal-core'),'', ['response'=>429]); }
  set_transient($rate_key,1,10*MINUTE_IN_SECONDS);
  $post_id=wp_insert_post(['post_type'=>'sr_legal_consult','post_status'=>'private','post_title'=>sprintf(__('درخواست مشاوره: %s','sedrazavi-legal-core'),$name),'post_content'=>$message],true);
  if (is_wp_error($post_id)) { wp_die(esc_html__('ثبت درخواست با خطا روبه‌رو شد.','sedrazavi-legal-core'),'', ['response'=>500]); }
  update_post_meta($post_id,'_srlc_name',$name); update_post_meta($post_id,'_srlc_phone',$phone);
  update_post_meta($post_id,'_srlc_email',$email); update_post_meta($post_id,'_srlc_topic',$topic);
  update_post_meta($post_id,'_srlc_consent_at',current_time('mysql'));
  $admin_email=sanitize_email(get_option('admin_email'));
  if ($admin_email && is_email($admin_email)) { wp_mail($admin_email,__('درخواست مشاوره جدید','sedrazavi-legal-core'),sprintf("نام: %s\nتلفن: %s\nموضوع: %s\nبرای مشاهده جزئیات وارد پیشخوان شوید.",$name,$phone,$topic)); }
  $redirect=wp_get_referer()?wp_get_referer():home_url('/');
  wp_safe_redirect(add_query_arg('srlc_sent','1',$redirect)); exit;
 }
 public function register_meta_boxes() { add_meta_box('srlc_case_details',__('اطلاعات پرونده (محرمانه)','sedrazavi-legal-core'),[$this,'render_case_meta'],'sr_legal_case','normal','high'); }
 public function render_case_meta($post) {
  wp_nonce_field('srlc_save_case','srlc_case_nonce');
  $fields=['case_number'=>__('شماره پرونده','sedrazavi-legal-core'),'court_branch'=>__('مرجع رسیدگی','sedrazavi-legal-core'),'case_status'=>__('وضعیت پرونده','sedrazavi-legal-core')];
  if(current_user_can('manage_srlc_case_assignments')){$fields['client_user_id']=__('شناسه کاربری موکل','sedrazavi-legal-core');$fields['assigned_attorney_id']=__('شناسه وکیل مسئول','sedrazavi-legal-core');$fields['assistant_user_id']=__('شناسه دستیار پرونده','sedrazavi-legal-core');}
  foreach($fields as $key=>$label){$value=get_post_meta($post->ID,'_srlc_'.$key,true);echo '<p><label for="srlc_'.esc_attr($key).'">'.esc_html($label).'</label><br><input class="widefat" id="srlc_'.esc_attr($key).'" name="srlc_case['.esc_attr($key).']" value="'.esc_attr($value).'"></p>';}
  echo '<p>'.esc_html__('اطلاعات فقط در پیشخوان قابل مشاهده است.','sedrazavi-legal-core').'</p>';
 }
 public function save_case_meta($post_id,$post) {
  if (!isset($_POST['srlc_case_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['srlc_case_nonce'])),'srlc_save_case')) return;
  if ((defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE)||!current_user_can('edit_post',$post_id)||!isset($_POST['srlc_case'])||!is_array($_POST['srlc_case'])) return;
  foreach(['case_number','court_branch','case_status'] as $key){if(isset($_POST['srlc_case'][$key])) update_post_meta($post_id,'_srlc_'.$key,sanitize_text_field(wp_unslash($_POST['srlc_case'][$key])));}
  if(current_user_can('manage_srlc_case_assignments')){$role_map=['client_user_id'=>['legal_client'],'assigned_attorney_id'=>['senior_attorney','associate_attorney'],'assistant_user_id'=>['paralegal','legal_secretary']];foreach($role_map as $key=>$allowed_roles){if(!isset($_POST['srlc_case'][$key]))continue;$user_id=absint($_POST['srlc_case'][$key]);$assigned_user=$user_id?get_userdata($user_id):false;if(!$user_id||($assigned_user&&array_intersect($allowed_roles,(array)$assigned_user->roles))){update_post_meta($post_id,'_srlc_'.$key,$user_id);}}}
 }
 public function case_columns($columns){$columns['srlc_case_number']=__('شماره پرونده','sedrazavi-legal-core');$columns['srlc_case_status']=__('وضعیت','sedrazavi-legal-core');return $columns;}
 public function render_case_column($column,$post_id){if('srlc_case_number'===$column)echo esc_html(get_post_meta($post_id,'_srlc_case_number',true));if('srlc_case_status'===$column)echo esc_html(get_post_meta($post_id,'_srlc_case_status',true));}
}
SedRazavi_Legal_Core::instance();

register_activation_hook(__FILE__, function() {
    SRLC_Migration_Ledger::activate();
    $core = SedRazavi_Legal_Core::instance();
    $core->register_content_types();
    SRLC_Access_Control::sync_roles();
    $contact_page = get_page_by_path('contact');
    if (!$contact_page) {
        wp_insert_post([
            'post_type' => 'page',
            'post_status' => 'publish',
            'post_title' => __('درخواست مشاوره حقوقی', 'sedrazavi-legal-core'),
            'post_name' => 'contact',
            'post_content' => '<!-- wp:sedrazavi-legal-core/consultation-form /-->',
        ]);
    }
    flush_rewrite_rules();
});
register_deactivation_hook(__FILE__, function() {
    flush_rewrite_rules();
});

