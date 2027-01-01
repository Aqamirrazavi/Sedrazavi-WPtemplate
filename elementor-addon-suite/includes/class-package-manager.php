<?php
namespace UniversalElementorSuite;

use UniversalElementorSuite\Packaging\Archive_Security_Validator;
use UniversalElementorSuite\Packaging\Dependency_Resolver;
use UniversalElementorSuite\Packaging\Package_Exporter;
use UniversalElementorSuite\Packaging\Package_Installer;
use UniversalElementorSuite\Packaging\Package_Manifest_Validator;
use UniversalElementorSuite\Packaging\Package_Registry;

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/packaging/class-package-registry.php';
require_once __DIR__ . '/packaging/class-package-manifest-validator.php';
require_once __DIR__ . '/packaging/class-dependency-resolver.php';
require_once __DIR__ . '/packaging/class-archive-security-validator.php';
require_once __DIR__ . '/packaging/class-package-exporter.php';
require_once __DIR__ . '/packaging/class-package-installer.php';
require_once __DIR__ . '/packaging/class-private-artifact-storage.php';

/**
 * Modular Capability Package Manager & Standalone ZIP Exporter (Facade / Orchestrator)
 *
 * Delegates package registry, manifest & SHA-256 checksum validation, dependency graph resolution,
 * archive security auditing, standalone bundle building, and atomic installation/rollback
 * to single-responsibility modules under includes/packaging/.
 *
 * @package Universal_Elementor_Suite
 * @author Seyyed Amir Hossein Razavi Fordoei (@sedrazavi)
 */
class Package_Manager {

    private static $_instance = null;

    /** @var Package_Registry */
    private $registry;

    /** @var Package_Manifest_Validator */
    private $manifest_validator;

    /** @var Dependency_Resolver */
    private $dependency_resolver;

    /** @var Archive_Security_Validator */
    private $security_validator;

    /** @var Package_Exporter */
    private $exporter;

    /** @var Package_Installer */
    private $installer;

    public static function instance() {
        if (is_null(self::$_instance)) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    public function __construct() {
        $this->registry            = new Package_Registry();
        $this->manifest_validator  = new Package_Manifest_Validator();
        $this->dependency_resolver = new Dependency_Resolver();
        $this->security_validator  = new Archive_Security_Validator();
        $this->exporter            = new Package_Exporter();
        $this->installer           = new Package_Installer();

        add_action('rest_api_init', [$this, 'register_rest_routes']);
        add_action('admin_post_uas_download_package', [$this, 'handle_package_download']);
        add_action('admin_post_uas_download_custom_bundle', [$this, 'handle_custom_bundle_download']);
        add_action('admin_post_uas_download_artifact', [$this, 'handle_private_artifact_download']);
        add_action('wp_ajax_uas_export_package', [$this, 'ajax_export_package']);
        add_action('wp_ajax_uas_build_custom_bundle', [$this, 'ajax_build_custom_bundle']);
    }

    /**
     * Register REST API routes for package management
     */
    public function register_rest_routes() {
        register_rest_route('sedrazavi/v1', '/packages', [
            'methods'             => 'GET',
            'callback'            => [$this, 'rest_get_packages'],
            'permission_callback' => [$this, 'check_admin_permission'],
        ]);

        register_rest_route('sedrazavi/v1', '/packages/export', [
            'methods'             => 'POST',
            'callback'            => [$this, 'rest_export_package'],
            'permission_callback' => [$this, 'check_admin_permission'],
        ]);

        register_rest_route('sedrazavi/v1', '/packages/build-custom-bundle', [
            'methods'             => 'POST',
            'callback'            => [$this, 'rest_build_custom_bundle'],
            'permission_callback' => [$this, 'check_admin_permission'],
        ]);

        register_rest_route('sedrazavi/v1', '/packages/preflight', [
            'methods'             => 'POST',
            'callback'            => [$this, 'rest_preflight_check'],
            'permission_callback' => [$this, 'check_admin_permission'],
        ]);

        register_rest_route('sedrazavi/v1', '/packages/import', [
            'methods'             => 'POST',
            'callback'            => [$this, 'rest_import_package'],
            'permission_callback' => [$this, 'check_admin_permission'],
        ]);

        register_rest_route('sedrazavi/v1', '/packages/rollback', [
            'methods'             => 'POST',
            'callback'            => [$this, 'rest_rollback_package'],
            'permission_callback' => [$this, 'check_admin_permission'],
        ]);
    }

    public function check_admin_permission() {
        return current_user_can('manage_options');
    }

    public function get_portable_packages() {
        return $this->registry->get_portable_packages();
    }

    public function validate_manifest(array $manifest) {
        return $this->manifest_validator->validate_manifest($manifest);
    }

    public function export_standalone_package($package_id) {
        return $this->exporter->export_standalone_package(
            $package_id,
            $this->get_portable_packages(),
            $this->manifest_validator
        );
    }

    public function resolve_package_dependencies($package_id, array &$resolved = [], array &$unresolved = []) {
        return $this->dependency_resolver->resolve_package_dependencies(
            $package_id,
            $this->get_portable_packages(),
            $resolved,
            $unresolved
        );
    }

    public function check_package_conflicts($package_id) {
        return $this->dependency_resolver->check_package_conflicts(
            $package_id,
            $this->get_portable_packages()
        );
    }

    public function build_custom_project_bundle(array $params) {
        return $this->exporter->build_custom_project_bundle(
            $params,
            $this->registry->get_widget_catalog(),
            $this->dependency_resolver,
            $this->manifest_validator,
            $this->registry
        );
    }

    public function get_gutenberg_blocks_catalog() {
        return $this->registry->get_gutenberg_blocks_catalog();
    }

    public function get_cpt_schemas_catalog() {
        return $this->registry->get_cpt_schemas_catalog();
    }

    public function verify_archive_security($zip_filepath) {
        return $this->security_validator->verify_archive_security(
            $zip_filepath,
            $this->manifest_validator
        );
    }

    public function preflight_check($target) {
        return $this->installer->preflight_check(
            $target,
            $this->registry,
            $this->manifest_validator,
            $this->dependency_resolver
        );
    }

    public function import_package_archive($zip_filepath, $dry_run = false, $target_dir = null, $overwrite = false) {
        return $this->installer->import_package_archive(
            $zip_filepath,
            $dry_run,
            $target_dir,
            $this->security_validator,
            $this->manifest_validator,
            [$this, 'preflight_check'],
            $overwrite
        );
    }

    public function rollback_package_installation($package_id) {
        return $this->installer->rollback_package_installation($package_id);
    }

    /**
     * Create an authenticated, opaque download URL for a private artifact.
     */
    private function add_artifact_download_url(array $result) {
        if (empty($result['success']) || empty($result['artifact_id'])) return $result;
        $id = $result['artifact_id'];
        $result['download_url'] = add_query_arg([
            'action' => 'uas_download_artifact',
            'artifact_id' => rawurlencode($id),
            '_wpnonce' => wp_create_nonce('uas_download_artifact_' . $id),
        ], admin_url('admin-post.php'));
        return $result;
    }

    /**
     * Stream a private artifact only to its authenticated owner.
     */
    private function stream_private_artifact($artifact_id) {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('شما مجوز دسترسی به این فایل را ندارید.', 'universal-elementor-suite'), '', ['response'=>403]);
        }
        $storage = new \UniversalElementorSuite\Packaging\Private_Artifact_Storage();
        $artifact = $storage->resolve($artifact_id, get_current_user_id());
        if (is_wp_error($artifact)) {
            wp_die(esc_html__('فایل خصوصی یافت نشد یا اعتبار دسترسی آن پایان یافته است.', 'universal-elementor-suite'), '', ['response'=>404]);
        }
        nocache_headers();
        header('Content-Type: application/zip');
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="' . sanitize_file_name($artifact['filename']) . '"');
        header('Content-Length: ' . (int) $artifact['size']);
        $handle = fopen($artifact['path'], 'rb');
        if (!$handle) wp_die(esc_html__('خواندن فایل خصوصی ممکن نیست.', 'universal-elementor-suite'), '', ['response'=>500]);
        while (!feof($handle)) {
            echo fread($handle, 1024 * 1024);
            if (function_exists('flush')) flush();
        }
        fclose($handle);
        $storage->delete($artifact_id, get_current_user_id());
        exit;
    }

    public function handle_private_artifact_download() {
        $id = isset($_GET['artifact_id']) ? sanitize_text_field(wp_unslash($_GET['artifact_id'])) : '';
        check_admin_referer('uas_download_artifact_' . $id);
        $this->stream_private_artifact($id);
    }

    /**
     * Handle direct admin download of a standalone capability package
     */
    public function handle_package_download() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('شما مجوز دسترسی به این بخش را ندارید.', 'universal-elementor-suite'));
        }

        check_admin_referer('uas_download_package_nonce');

        $package_id = isset($_GET['package_id']) ? sanitize_key($_GET['package_id']) : '';
        if (empty($package_id)) {
            wp_die(esc_html__('شناسه بسته مشخص نشده است.', 'universal-elementor-suite'));
        }

        $res = $this->export_standalone_package($package_id);
        if (empty($res['success']) || empty($res['artifact_id'])) {
            wp_die(esc_html__('خطا در تولید بسته مستقل ZIP.', 'universal-elementor-suite'));
        }
        $this->stream_private_artifact($res['artifact_id']);
    }

    /**
     * AJAX handler for exporting a standalone package
     */
    public function ajax_export_package() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'سطح دسترسی ناکافی است.']);
        }

        check_ajax_referer('uas_admin_nonce', 'nonce');

        $package_id = isset($_POST['package_id']) ? sanitize_key($_POST['package_id']) : '';
        $res = $this->export_standalone_package($package_id);

        if ($res['success']) {
            wp_send_json_success($this->add_artifact_download_url($res));
        } else {
            wp_send_json_error(['message' => $res['error'] ?? 'خطا در خروجی بسته.']);
        }
    }

    /**
     * REST endpoint: Export a package
     */
    public function rest_export_package($request) {
        $package_id = sanitize_key($request->get_param('package_id'));
        $res = $this->export_standalone_package($package_id);
        return rest_ensure_response($this->add_artifact_download_url($res));
    }

    /**
     * AJAX handler to build custom project bundle from user selections
     */
    public function ajax_build_custom_bundle() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'سطح دسترسی ناکافی است.']);
        }

        check_ajax_referer('uas_admin_nonce', 'nonce');

        $params = [
            'project_name'         => isset($_POST['project_name']) ? sanitize_text_field($_POST['project_name']) : 'پروژه سفارشی',
            'project_slug'         => isset($_POST['project_slug']) ? sanitize_title($_POST['project_slug']) : 'custom-project-kit',
            'selected_widgets'     => isset($_POST['widgets']) && is_array($_POST['widgets']) ? array_map('sanitize_key', $_POST['widgets']) : [],
            'selected_templates'   => isset($_POST['templates']) && is_array($_POST['templates']) ? array_map('sanitize_key', $_POST['templates']) : [],
            'selected_blocks'      => isset($_POST['blocks']) && is_array($_POST['blocks']) ? array_map('sanitize_text_field', $_POST['blocks']) : [],
            'selected_cpts'        => isset($_POST['cpts']) && is_array($_POST['cpts']) ? array_map('sanitize_key', $_POST['cpts']) : [],
            'design_tokens'        => isset($_POST['design_tokens']) && is_array($_POST['design_tokens']) ? array_map('sanitize_text_field', $_POST['design_tokens']) : [],
            'niche'                => isset($_POST['niche']) ? sanitize_key($_POST['niche']) : 'general',
            'include_theme_bridge' => !empty($_POST['include_theme_bridge']),
            'include_query_engine' => !empty($_POST['include_query_engine']),
        ];

        $res = $this->build_custom_project_bundle($params);

        if ($res['success']) {
            wp_send_json_success($this->add_artifact_download_url($res));
        } else {
            wp_send_json_error(['message' => $res['error'] ?? 'خطا در کامپایل بسته سفارشی.']);
        }
    }

    /**
     * Handle direct admin download of custom compiled bundle
     */
    public function handle_custom_bundle_download() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('شما مجوز دسترسی به این بخش را ندارید.', 'universal-elementor-suite'));
        }

        check_admin_referer('uas_download_custom_bundle_nonce');

        $artifact_id = isset($_GET['artifact_id']) ? sanitize_text_field(wp_unslash($_GET['artifact_id'])) : '';
        check_admin_referer('uas_download_artifact_' . $artifact_id);
        $this->stream_private_artifact($artifact_id);
    }

    /**
     * REST endpoint to build custom bundle
     */
    public function rest_build_custom_bundle($request) {
        $params = $request->get_json_params() ?: $request->get_params();
        $res = $this->build_custom_project_bundle($params);
        return rest_ensure_response($this->add_artifact_download_url($res));
    }

    /**
     * REST endpoint: Get packages index
     */
    public function rest_get_packages($request) {
        $packages = $this->get_portable_packages();
        return rest_ensure_response([
            'success'  => true,
            'total'    => count($packages),
            'packages' => $packages,
        ]);
    }

    /**
     * REST endpoint: Run Preflight Check
     */
    public function rest_preflight_check($request) {
        $params = $request->get_json_params() ?: $request->get_params();
        $target = $params['package_id'] ?? ($params['manifest'] ?? '');
        $res = $this->preflight_check($target);
        return rest_ensure_response($res);
    }

    /**
     * REST endpoint: Import package archive
     */
    public function rest_import_package($request) {
        $params = $request->get_json_params() ?: $request->get_params();
        $dry_run = !empty($params['dry_run']);
        $overwrite = !empty($params['overwrite']);
        $owner_id = get_current_user_id();
        $storage = new \UniversalElementorSuite\Packaging\Private_Artifact_Storage();
        $artifact_id = isset($params['artifact_id']) ? sanitize_text_field($params['artifact_id']) : '';
        $temporary_artifact_id = '';

        // Legacy server filesystem paths are never accepted from REST clients.
        if (isset($params['zip_path'])) {
            return new \WP_Error('legacy_zip_path_rejected', 'ارسال مسیر فایل از طریق API مجاز نیست.', ['status' => 400]);
        }

        if ($artifact_id === '') {
            $files = $request->get_file_params();
            $upload = isset($files['package']) && is_array($files['package']) ? $files['package'] : null;
            $upload_size = isset($upload['size']) ? (int) $upload['size'] : 0;
            $upload_tmp  = isset($upload['tmp_name']) ? (string) $upload['tmp_name'] : '';
            $upload_name = isset($upload['name']) ? (string) $upload['name'] : '';
            if (!$upload || !isset($upload['error'])
                || (int) $upload['error'] !== UPLOAD_ERR_OK
                || $upload_tmp === '' || !is_uploaded_file($upload_tmp) || !is_file($upload_tmp)
                || $upload_size < 1 || $upload_size > 50 * 1024 * 1024
                || strtolower(pathinfo($upload_name, PATHINFO_EXTENSION)) !== 'zip'
                || (int) @filesize($upload_tmp) !== $upload_size) {
                return new \\WP_Error('private_package_upload_required', 'فایل ZIP باید معتبر، کامل و حداکثر ۵۰ مگابایت باشد و با فیلد multipart با نام package ارسال شود.', ['status' => 400]);
            }
            // The browser-provided MIME type is untrusted; inspect the actual temporary file.
            if (class_exists('finfo')) {
                $finfo = new \\finfo(FILEINFO_MIME_TYPE);
                $detected_mime = $finfo->file($upload_tmp);
                if (!in_array($detected_mime, ['application/zip', 'application/x-zip-compressed', 'application/octet-stream'], true)) {
                    return new \\WP_Error('invalid_package_mime', 'محتوای فایل ارسالی ZIP تشخیص داده نشد.', ['status' => 400]);
                }
            }
            $stored = $storage->store($upload_tmp, $upload_name, $owner_id, 900);
            if (empty($stored['success']) || empty($stored['artifact_id'])) {
                return new \\WP_Error('private_package_staging_failed', 'انتقال فایل به فضای خصوصی ناموفق بود.', ['status' => 500]);
            }
            $artifact_id = $stored['artifact_id'];
            $temporary_artifact_id = $artifact_id;
        }

        $artifact = $storage->resolve($artifact_id, $owner_id);
        if (is_wp_error($artifact)) {
            if ($temporary_artifact_id !== '') $storage->delete($temporary_artifact_id, $owner_id);
            return new \WP_Error('private_artifact_unavailable', 'فایل خصوصی معتبر یا متعلق به این کاربر نیست.', ['status' => 404]);
        }

        try {
            $res = $this->import_package_archive($artifact['path'], $dry_run, null, $overwrite);
        } finally {
            // Uploaded imports are one-shot; pre-existing export artifacts remain available.
            if ($temporary_artifact_id !== '') $storage->delete($temporary_artifact_id, $owner_id);
        }
        return rest_ensure_response($res);
    }

    /**
     * REST endpoint: Rollback package
     */
    public function rest_rollback_package($request) {
        $params = $request->get_json_params() ?: $request->get_params();
        $package_id = sanitize_key($params['package_id'] ?? '');
        $res = $this->rollback_package_installation($package_id);
        return rest_ensure_response($res);
    }
}
