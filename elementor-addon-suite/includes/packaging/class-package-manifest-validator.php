<?php
namespace UniversalElementorSuite\Packaging;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Package Manifest & Per-File SHA-256 Checksum Validator
 *
 * Validates package manifest structure, runtime environment compatibility,
 * and computes/verifies per-file SHA-256 checksums inside exported ZIP bundles.
 *
 * @package Universal_Elementor_Suite
 */
class Package_Manifest_Validator {

    /**
     * Validate a package manifest against schema rules and current runtime environment.
     *
     * @param array $manifest
     * @return array [ 'valid' => bool, 'errors' => array, 'warnings' => array ]
     */
    public function validate_manifest(array $manifest) {
        $errors   = [];
        $warnings = [];

        // Required keys
        $required_keys = ['id', 'name', 'version', 'package_type'];
        foreach ($required_keys as $key) {
            if (empty($manifest[$key])) {
                $errors[] = sprintf('کلید الزامی "%s" در فایل مانیفست پکیج یافت نشد.', $key);
            }
        }

        if (!empty($manifest['id']) && !preg_match('/^[a-z0-9][a-z0-9_-]{1,80}$/', (string) $manifest['id'])) {
            $errors[] = 'شناسه پکیج (id) باید تنها شامل حروف کوچک انگلیسی، اعداد، خط تیره یا زیرخط باشد.';
        }

        $allowed_types = ['ui', 'service', 'full_feature', 'custom-project-kit'];
        if (!empty($manifest['package_type']) && !in_array((string) $manifest['package_type'], $allowed_types, true)) {
            $errors[] = sprintf('نوع بسته "%s" پشتیبانی نمی‌شود.', sanitize_text_field((string) $manifest['package_type']));
        }

        // Checksum algorithm validation if file_checksums are present
        if (isset($manifest['file_checksums'])) {
            if (!is_array($manifest['file_checksums'])) {
                $errors[] = 'ساختار جدول چک‌سام فایل‌ها (file_checksums) در مانیفست معتبر نیست.';
            } elseif (!empty($manifest['checksum_algorithm']) && $manifest['checksum_algorithm'] !== 'sha256') {
                $errors[] = sprintf('الگوریتم هش پشتیبانی‌نشده: %s (فقط sha256 مجاز است).', sanitize_text_field((string) $manifest['checksum_algorithm']));
            }
        }

        // Requirements validation (supports both flat legacy keys and structured required/optional buckets)
        if (!empty($manifest['requirements']) && is_array($manifest['requirements'])) {
            $req = $manifest['requirements'];

            $required_reqs = [];
            if (!empty($req['required']) && is_array($req['required'])) {
                $required_reqs = $req['required'];
            }
            foreach (['php', 'wordpress', 'elementor'] as $core_req_key) {
                if (!empty($req[$core_req_key]) && !isset($required_reqs[$core_req_key])) {
                    $required_reqs[$core_req_key] = $req[$core_req_key];
                }
            }

            $optional_reqs = [];
            if (!empty($req['optional']) && is_array($req['optional'])) {
                $optional_reqs = $req['optional'];
            }
            foreach (['elementor_pro', 'woocommerce', 'gutenberg'] as $opt_req_key) {
                if (!empty($req[$opt_req_key]) && !isset($optional_reqs[$opt_req_key])) {
                    $optional_reqs[$opt_req_key] = $req[$opt_req_key];
                }
            }

            // PHP Check
            if (!empty($required_reqs['php'])) {
                $min_php = ltrim((string) $required_reqs['php'], '>=');
                if (version_compare(PHP_VERSION, $min_php, '<')) {
                    $errors[] = sprintf('نسخه PHP سرور (%s) پایین‌تر از حداقل نیازمندی این بسته (%s) است.', PHP_VERSION, $min_php);
                }
            }

            // WordPress Check
            if (!empty($required_reqs['wordpress']) && function_exists('get_bloginfo')) {
                $min_wp = ltrim((string) $required_reqs['wordpress'], '>=');
                $wp_version = get_bloginfo('version');
                if (version_compare($wp_version, $min_wp, '<')) {
                    $errors[] = sprintf('نسخه وردپرس (%s) با این بسته سازگار نیست (نیاز به %s دارد).', $wp_version, $min_wp);
                }
            }

            // Elementor Required Check (Fail-closed when package requires Elementor)
            if (!empty($required_reqs['elementor'])) {
                $min_el = ltrim((string) $required_reqs['elementor'], '>=');
                if (!defined('ELEMENTOR_VERSION') && !class_exists('\Elementor\Plugin')) {
                    $errors[] = sprintf('افزونه المنتور (Elementor %s+) روی سایت نصب یا فعال نیست؛ این بسته برای اجرا به المنتور نیاز دارد.', $min_el);
                } elseif (defined('ELEMENTOR_VERSION') && version_compare(ELEMENTOR_VERSION, $min_el, '<')) {
                    $errors[] = sprintf('نسخه المنتور فعلی (%s) قدیمی‌تر از حداقل نسخه مورد نیاز (%s) است.', ELEMENTOR_VERSION, $min_el);
                }
            }

            // Optional Dependency Notices (non-blocking)
            if (!empty($optional_reqs['elementor_pro']) && !defined('ELEMENTOR_PRO_VERSION')) {
                $warnings[] = 'این بسته از قابلیت‌های اختیاری المنتور پرو پشتیبانی می‌کند؛ در نسخه رایگان با پل جایگزین (Theme Builder Bridge) اجرا می‌شود.';
            }
            if (!empty($optional_reqs['woocommerce']) && !class_exists('WooCommerce')) {
                $warnings[] = 'افزونه WooCommerce فعال نیست؛ بخش‌های فروشگاهی اختیاری غیرفعال خواهند بود.';
            }
        }

        return [
            'valid'    => empty($errors),
            'errors'   => $errors,
            'warnings' => $warnings,
        ];
    }

    /**
     * Compute deterministic per-file SHA-256 checksums for bundled files.
     *
     * @param array $file_contents_map Associative array [ 'relative/path' => string $bytes ]
     * @return array Associative array [ 'relative/path' => string $sha256_hex ]
     */
    public function compute_file_checksums(array $file_contents_map) {
        $checksums = [];
        foreach ($file_contents_map as $rel_path => $content) {
            if (!is_string($content)) {
                continue;
            }
            $normalized_path = ltrim(str_replace('\\', '/', (string) $rel_path), '/');
            $checksums[$normalized_path] = hash('sha256', $content);
        }
        ksort($checksums);
        return $checksums;
    }

    /**
     * Verify all per-file SHA-256 checksums declared in manifest['file_checksums'] against a ZipArchive.
     *
     * @param array       $manifest
     * @param \ZipArchive $zip
     * @param string      $root_prefix Optional leading folder prefix inside ZIP
     * @param bool        $strict      When true, missing file_checksums fails closed
     * @return array [ 'valid' => bool, 'verified_count' => int, 'errors' => array ]
     */
    public function verify_manifest_checksums(array $manifest, \ZipArchive $zip, $root_prefix = '', $strict = true) {
        $errors = [];
        $verified = 0;

        if (empty($manifest['file_checksums']) || !is_array($manifest['file_checksums'])) {
            if ($strict) {
                return [
                    'valid'          => false,
                    'verified_count' => 0,
                    'errors'         => ['جدول امضای SHA-256 فایل‌ها (file_checksums) در مانیفست وجود ندارد.'],
                ];
            }
            return [
                'valid'          => true,
                'verified_count' => 0,
                'errors'         => [],
            ];
        }

        $zip_index_map = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = str_replace('\\', '/', (string) $zip->getNameIndex($i));
            $zip_index_map[$name] = $i;
        }

        $prefix = $root_prefix ? rtrim(str_replace('\\', '/', $root_prefix), '/') . '/' : '';

        foreach ($manifest['file_checksums'] as $rel_path => $expected_hash) {
            $norm_rel = ltrim(str_replace('\\', '/', (string) $rel_path), '/');
            if ($norm_rel === 'manifest.json') {
                continue;
            }

            if (!is_string($expected_hash) || !preg_match('/^[a-f0-9]{64}$/', strtolower($expected_hash))) {
                $errors[] = sprintf('فرمت هش SHA-256 برای فایل «%s» نامعتبر است.', $norm_rel);
                continue;
            }

            $lookup_idx = null;
            if ($prefix !== '' && isset($zip_index_map[$prefix . $norm_rel])) {
                $lookup_idx = $zip_index_map[$prefix . $norm_rel];
            } elseif (isset($zip_index_map[$norm_rel])) {
                $lookup_idx = $zip_index_map[$norm_rel];
            }

            if ($lookup_idx === null) {
                $errors[] = sprintf('فایل ثبت‌شده در مانیفست «%s» درون آرشیو زیپ یافت نشد.', $norm_rel);
                continue;
            }

            $bytes = $zip->getFromIndex($lookup_idx);
            if ($bytes === false) {
                $errors[] = sprintf('امکان خواندن بایت‌های فایل «%s» برای تطبیق هش وجود ندارد.', $norm_rel);
                continue;
            }

            $actual_hash = hash('sha256', $bytes);
            if (!hash_equals(strtolower($expected_hash), $actual_hash)) {
                $errors[] = sprintf('عدم تطابق امضای SHA-256 در فایل «%s» (احتمال دستکاری یا خرابی بسته).', $norm_rel);
                continue;
            }

            $verified++;
        }

        // Every non-manifest file in the archive must be covered by the checksum map.
        // Otherwise an attacker could append an unverified executable file to a valid package.
        $declared_paths = [];
        foreach (array_keys($manifest['file_checksums']) as $declared_path) {
            $declared_paths[ltrim(str_replace('\\\\', '/', (string) $declared_path), '/')] = true;
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $archive_name = str_replace('\\\\', '/', (string) $zip->getNameIndex($i));
            if ($archive_name === '' || substr($archive_name, -1) === '/') continue;
            $relative_name = $prefix !== '' && strpos($archive_name, $prefix) === 0
                ? substr($archive_name, strlen($prefix))
                : $archive_name;
            if ($relative_name === 'manifest.json') continue;
            if (!isset($declared_paths[$relative_name])) {
                $errors[] = sprintf('فایل «%s» در آرشیو وجود دارد اما در جدول چک‌سام مانیفست ثبت نشده است.', $relative_name);
            }
        }

        return [
            'valid'          => empty($errors),
            'verified_count' => $verified,
            'errors'         => $errors,
        ];
    }
}
