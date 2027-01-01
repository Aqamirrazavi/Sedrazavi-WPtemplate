<?php
namespace UniversalElementorSuite\Packaging;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Archive Security Validator (P0-03)
 *
 * Enforces Anti-Zip-Slip traversal protection, extension allowlisting,
 * Zip Bomb decompression limits, manifest schema validation, and
 * per-file SHA-256 checksum verification before package extraction.
 *
 * @package Universal_Elementor_Suite
 */
class Archive_Security_Validator {

    /**
     * Verify package archive security before preflight or extraction.
     *
     * @param string                          $zip_filepath
     * @param Package_Manifest_Validator|null $manifest_validator
     * @return array
     */
    public function verify_archive_security($zip_filepath, $manifest_validator = null) {
        if (!file_exists($zip_filepath) || !is_readable($zip_filepath)) {
            return ['safe' => false, 'error' => 'فایل بسته وجود ندارد یا قابل خواندن نیست.'];
        }

        if (!class_exists('\ZipArchive')) {
            return ['safe' => false, 'error' => 'ماژول ZipArchive در تنظیمات PHP سرور فعال نیست.'];
        }

        $zip = new \ZipArchive();
        $open_res = $zip->open($zip_filepath);
        if ($open_res !== true) {
            return ['safe' => false, 'error' => sprintf('قالب فایل فشرده معتبر نیست یا باز نشد (کد: %s).', (string) $open_res)];
        }

        $allowed_extensions = ['php', 'json', 'css', 'js', 'png', 'jpg', 'jpeg', 'svg', 'webp', 'woff', 'woff2', 'ttf', 'eot', 'txt', 'md'];
        $max_entries = 500;
        $max_total_size = 50 * 1024 * 1024; // 50MB
        $total_size = 0;
        $seen_names = [];
        $num_files = $zip->numFiles;

        if ($num_files > $max_entries) {
            $zip->close();
            return ['safe' => false, 'error' => sprintf('تعداد فایل‌های داخل بسته (%d) بیش از حد مجاز (%d) است.', $num_files, $max_entries)];
        }

        $manifest_content = null;
        $manifest_root_prefix = '';

        for ($i = 0; $i < $num_files; $i++) {
            $stat = $zip->statIndex($i);
            if (!$stat) {
                continue;
            }

            $filename = (string) $stat['name'];
            $size = (int) ($stat['size'] ?? 0);
            $compressed_size = (int) ($stat['comp_size'] ?? 0);
            $total_size += $size;

            // Reject ambiguous names, NUL bytes, absolute paths and Windows drive/UNC paths.
            $normalized_name = str_replace('\\', '/', $filename);
            if ($filename === '' || strpos($filename, "\0") !== false
                || strpos($normalized_name, '/') === 0
                || preg_match('/^[a-zA-Z]:/', $normalized_name)
                || strpos($normalized_name, '//') === 0) {
                $zip->close();
                return ['safe' => false, 'error' => 'نام یا مسیر فایل در آرشیو نامعتبر است.'];
            }
            $canonical_name = strtolower(rtrim($normalized_name, '/'));
            if (isset($seen_names[$canonical_name])) {
                $zip->close();
                return ['safe' => false, 'error' => 'آرشیو شامل نام فایل تکراری یا دارای تفاوت حروف بزرگ و کوچک است.'];
            }
            $seen_names[$canonical_name] = true;

            $segments = explode('/', rtrim($normalized_name, '/'));
            foreach ($segments as $segment) {
                if ($segment === '' || $segment === '.' || $segment === '..') {
                    $zip->close();
                    return ['safe' => false, 'error' => 'مسیر نسبی آرشیو شامل مؤلفه غیرمجاز است.'];
                }
            }
            if ($compressed_size > 0 && $size > 1024 * 1024 && ($size / $compressed_size) > 100) {
                $zip->close();
                return ['safe' => false, 'error' => 'نسبت فشرده‌سازی آرشیو از حد مجاز بیشتر است.'];
            }
            if ($size < 0 || $compressed_size < 0) {
                $zip->close();
                return ['safe' => false, 'error' => 'اندازه فایل آرشیو نامعتبر است.'];
            }
            if (method_exists($zip, 'getExternalAttributesIndex')) {
                $opsys = 0;
                $attributes = 0;
                if ($zip->getExternalAttributesIndex($i, $opsys, $attributes)
                    && $opsys === \ZipArchive::OPSYS_UNIX) {
                    $file_type = ($attributes >> 16) & 0170000;
                    if ($file_type === 0120000 || ($file_type !== 0 && $file_type !== 0100000 && $file_type !== 0040000)) {
                        $zip->close();
                        return ['safe' => false, 'error' => 'آرشیو شامل symlink یا فایل ویژه غیرمجاز است.'];
                    }
                }
            }

            if ($total_size > $max_total_size) {
                $zip->close();
                return ['safe' => false, 'error' => 'حجم مجموع فایل‌های بازشده بیش از حد مجاز (۵۰ مگابایت) است (Zero Zip Bomb protection).'];
            }

            // Anti Zip-Slip: prevent path traversal attacks
            if (
                strpos($filename, '../') !== false ||
                strpos($filename, '..\\') !== false ||
                strpos($filename, '/..') !== false ||
                strpos($filename, '\\..') !== false ||
                strpos($filename, ':/') !== false ||
                strpos($filename, ':\\') !== false ||
                strpos($filename, '/') === 0 ||
                strpos($filename, '\\') === 0
            ) {
                $zip->close();
                return ['safe' => false, 'error' => sprintf('نقض امنیتی: پیمایش مسیر غیرمجاز (Zip Slip Traversal) در ورودی «%s» شناسایی شد.', $filename)];
            }

            // Skip directory entries
            if (substr($filename, -1) === '/' || substr($filename, -1) === '\\') {
                continue;
            }

            // Extension Whitelist check
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed_extensions, true)) {
                $zip->close();
                return ['safe' => false, 'error' => sprintf('فرمت فایل غیرمجاز «%s» در بسته شناسایی گردید.', $filename)];
            }

            // Locate manifest.json and detect optional root prefix
            if (basename($filename) === 'manifest.json') {
                $manifest_content = $zip->getFromIndex($i);
                $dir = dirname(str_replace('\\', '/', $filename));
                $manifest_root_prefix = ($dir && $dir !== '.') ? $dir : '';
            }
        }

        if (!$manifest_content) {
            $zip->close();
            return ['safe' => false, 'error' => 'فایل مانیفست استاندارد (manifest.json) در بسته یافت نشد.'];
        }

        $manifest = json_decode($manifest_content, true);
        if (!is_array($manifest) || empty($manifest['id'])) {
            $zip->close();
            return ['safe' => false, 'error' => 'فرمت داده‌های JSON درون manifest.json معتبر نیست.'];
        }

        // Enforce mandatory per-file SHA-256 checksum verification (fail-closed)
        if (empty($manifest['file_checksums']) || !is_array($manifest['file_checksums'])) {
            $zip->close();
            return [
                'safe'  => false,
                'error' => 'مانیفست بسته فاقد جدول امضای SHA-256 فایل‌ها (file_checksums) است و امکان تأیید اصالت آن وجود ندارد.',
            ];
        }

        $validator = $manifest_validator instanceof Package_Manifest_Validator
            ? $manifest_validator
            : new Package_Manifest_Validator();

        $cs_res = $validator->verify_manifest_checksums($manifest, $zip, $manifest_root_prefix, true);
        if (!$cs_res['valid']) {
            $zip->close();
            return [
                'safe'  => false,
                'error' => 'تأیید یکپارچگی چک‌سام فایل‌های بسته ناموفق بود: ' . implode(' | ', $cs_res['errors']),
            ];
        }
        $checksum_verified_count = $cs_res['verified_count'];

        $zip->close();

        return [
            'safe'                    => true,
            'manifest'                => $manifest,
            'files_count'             => $num_files,
            'total_size'              => $total_size,
            'checksum_verified_count' => $checksum_verified_count,
        ];
    }
}
