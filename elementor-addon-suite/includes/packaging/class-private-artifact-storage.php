<?php
namespace UniversalElementorSuite\Packaging;
if (!defined('ABSPATH')) { exit; }

/** Private artifact storage. The configured root must resolve outside DOCUMENT_ROOT. */
class Private_Artifact_Storage {
    private $base_dir;
    public function __construct($base_dir = null) { $this->base_dir = is_string($base_dir) && $base_dir !== '' ? $base_dir : null; }

    private function root() {
        $webroot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
        if (!$webroot || !is_dir($webroot)) return new \WP_Error('document_root_unverifiable');
        $base = $this->base_dir ?: (defined('UAS_PRIVATE_ARTIFACT_DIR') ? UAS_PRIVATE_ARTIFACT_DIR : dirname($webroot) . DIRECTORY_SEPARATOR . '.uas-private-artifacts');
        if (is_link($base)) return new \WP_Error('private_storage_symlink_rejected');
        $parent = realpath(dirname($base));
        $webroot = rtrim($webroot, DIRECTORY_SEPARATOR);
        if (!$parent || $parent === $webroot || strpos($parent, $webroot . DIRECTORY_SEPARATOR) === 0) return new \WP_Error('private_storage_inside_document_root');
        if (!is_dir($base) && !@mkdir($base, 0700, true) && !is_dir($base)) return new \WP_Error('private_storage_create_failed');
        @chmod($base, 0700);
        $real = realpath($base);
        $webroot = rtrim($webroot, DIRECTORY_SEPARATOR);
        if (!$real || $real === $webroot || strpos($real, $webroot . DIRECTORY_SEPARATOR) === 0) return new \WP_Error('private_storage_inside_document_root');
        return $real;
    }

    private function site_scope() {
        $site = function_exists('home_url') ? home_url('/') : (defined('WP_HOME') ? WP_HOME : ABSPATH);
        return hash('sha256', strtolower(rtrim((string) $site, '/')));
    }

    /** Derive a site-secret key; the secret itself is never persisted in artifact metadata. */
    private function metadata_key() {
        if (!function_exists('wp_salt')) return new \WP_Error('artifact_signing_unavailable');
        $secret = wp_salt('auth');
        if (!is_string($secret) || strlen($secret) < 32) return new \WP_Error('artifact_signing_unavailable');
        return hash_hmac('sha256', 'uas-private-artifact-metadata-v1', $secret, true);
    }

    /** Canonicalize and authenticate metadata independently of the payload checksum. */
    private function sign_metadata(array $meta) {
        $key = $this->metadata_key();
        if (is_wp_error($key)) return $key;
        unset($meta['metadata_hmac']);
        ksort($meta);
        $canonical = wp_json_encode($meta);
        if (!is_string($canonical)) return new \WP_Error('artifact_metadata_encoding_failed');
        return hash_hmac('sha256', $canonical, $key);
    }

    /**
     * Allocate an exclusive temporary archive file inside the verified private root.
     * Exporters must build ZIPs here, never in uploads or a public temp directory.
     *
     * @return string|\WP_Error Internal filesystem path; never expose to clients.
     */
    public function create_staging_file() {
        $root = $this->root();
        if (is_wp_error($root)) return $root;
        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                $name = 'uas-stage-' . bin2hex(random_bytes(24)) . '.tmp';
            } catch (\Exception $e) {
                return new \WP_Error('secure_random_unavailable');
            }
            $path = $root . DIRECTORY_SEPARATOR . $name;
            $handle = @fopen($path, 'x+b');
            if ($handle) {
                @chmod($path, 0600);
                fclose($handle);
                return $path;
            }
        }
        return new \WP_Error('private_staging_unavailable');
    }

    /**
     * Create an installation staging directory outside the web root but on the
     * same filesystem as the final plugin destination, so promotion can use rename().
     *
     * @param string $destination_root Existing destination parent directory.
     * @return string|\\WP_Error
     */
    public function create_install_staging_directory($destination_root) {
        $root = $this->root();
        if (is_wp_error($root)) return $root;
        if (!is_string($destination_root) || $destination_root === '' || is_link($destination_root)) {
            return new \\WP_Error('install_destination_unverifiable');
        }
        $destination = realpath($destination_root);
        $private_stat = @stat($root);
        $destination_stat = $destination ? @stat($destination) : false;
        if (!$destination || !is_dir($destination) || !$private_stat || !$destination_stat
            || !isset($private_stat['dev'], $destination_stat['dev'])
            || $private_stat['dev'] !== $destination_stat['dev']) {
            return new \\WP_Error('private_install_staging_filesystem_mismatch');
        }
        try {
            $name = 'uas-install-stage-' . bin2hex(random_bytes(16));
        } catch (\\Throwable $e) {
            return new \\WP_Error('secure_random_unavailable');
        }
        $path = $root . DIRECTORY_SEPARATOR . $name;
        if (!@mkdir($path, 0700) || is_link($path)) return new \\WP_Error('private_install_staging_unavailable');
        $real = realpath($path);
        if (!$real || dirname($real) !== $root || !is_dir($real)) {
            @rmdir($path);
            return new \\WP_Error('private_install_staging_invalid');
        }
        return $real;
    }

    /**
     * Remove only a verified private install staging directory created by this service.
     */
    public function discard_install_staging_directory($path) {
        if (!is_string($path) || $path === '' || is_link($path) || !is_dir($path)) return false;
        $root = $this->root();
        if (is_wp_error($root)) return false;
        $real = realpath($path);
        if (!$real || dirname($real) !== $root || strpos(basename($real), 'uas-install-stage-') !== 0) return false;
        $iterator = new \\RecursiveIteratorIterator(
            new \\RecursiveDirectoryIterator($real, \\FilesystemIterator::SKIP_DOTS),
            \\RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $item_path = $item->getPathname();
            if ($item->isLink() || !$item->isDir()) {
                @unlink($item_path);
            } else {
                @rmdir($item_path);
            }
        }
        return @rmdir($real);
    }

    /**
     * Remove only a staging file created directly inside the verified root.
     */
    public function discard_staging_file($path) {
        if (!is_string($path) || $path === '' || is_link($path) || !is_file($path)) return false;
        $root = $this->root();
        if (is_wp_error($root)) return false;
        $real_root = realpath($root);
        $real_file = realpath($path);
        if (!$real_root || !$real_file
            || dirname($real_file) !== $real_root
            || strpos(basename($real_file), 'uas-stage-') !== 0) return false;
        return @unlink($real_file);
    }

    public function store($source, $filename, $owner_id, $ttl = 86400) {
        if (!is_file($source) || !is_readable($source)) return ['success'=>false, 'error'=>'artifact_source_unavailable'];
        $root = $this->root();
        if (is_wp_error($root)) return ['success'=>false, 'error'=>'private_storage_unavailable'];
        try { $id = bin2hex(random_bytes(24)); } catch (\Exception $e) { return ['success'=>false, 'error'=>'secure_random_unavailable']; }
        $dir = $root . DIRECTORY_SEPARATOR . $id;
        if (!@mkdir($dir, 0700) || is_link($dir)) return ['success'=>false, 'error'=>'artifact_directory_unavailable'];
        $tmp = $dir . DIRECTORY_SEPARATOR . '.payload-' . bin2hex(random_bytes(8)) . '.tmp';
        $file = $dir . DIRECTORY_SEPARATOR . 'artifact.zip';
        if (!@copy($source, $tmp)) { @rmdir($dir); return ['success'=>false, 'error'=>'artifact_write_failed']; }
        @chmod($tmp, 0600);
        if (!@rename($tmp, $file)) { @unlink($tmp); @rmdir($dir); return ['success'=>false, 'error'=>'artifact_commit_failed']; }
        $size = filesize($file); $sha = hash_file('sha256', $file);
        if (!$size || !$sha) { @unlink($file); @rmdir($dir); return ['success'=>false, 'error'=>'artifact_integrity_failed']; }
        $meta = [
            'schema_version'=>1, 'key_version'=>'wp-auth-v1',
            'artifact_id'=>$id, 'owner_id'=>absint($owner_id), 'site_scope'=>$this->site_scope(),
            'filename'=>sanitize_file_name(basename((string)$filename)), 'created_at'=>time(),
            'expires_at'=>time()+max(60,min((int)$ttl,604800)), 'size'=>(int)$size, 'sha256'=>$sha
        ];
        $meta['metadata_hmac'] = $this->sign_metadata($meta);
        if (is_wp_error($meta['metadata_hmac'])) {
            @unlink($file); @rmdir($dir); return ['success'=>false, 'error'=>'artifact_signing_unavailable'];
        }
        $meta_tmp = $dir . DIRECTORY_SEPARATOR . '.metadata-' . bin2hex(random_bytes(8)) . '.tmp';
        if (file_put_contents($meta_tmp, wp_json_encode($meta), LOCK_EX) === false) {
            @unlink($file); @unlink($meta_tmp); @rmdir($dir); return ['success'=>false, 'error'=>'artifact_metadata_write_failed'];
        }
        @chmod($meta_tmp, 0600);
        if (!@rename($meta_tmp, $dir . DIRECTORY_SEPARATOR . 'metadata.json')) {
            @unlink($file); @unlink($meta_tmp); @rmdir($dir); return ['success'=>false, 'error'=>'artifact_metadata_commit_failed'];
        }
        return ['success'=>true, 'artifact_id'=>$id, 'filename'=>$meta['filename'], 'size'=>$meta['size'], 'sha256'=>$sha, 'expires_at'=>$meta['expires_at']];
    }

    /** Internal path only; never expose this return value to a client. */
    public function resolve($id, $owner_id) {
        if (!is_string($id) || !preg_match('/^[a-f0-9]{48}$/', $id)) return new \WP_Error('artifact_not_found');
        $root = $this->root();
        if (is_wp_error($root)) return new \WP_Error('private_storage_unavailable');
        $dir = $root . DIRECTORY_SEPARATOR . $id;
        $meta_file = $dir . DIRECTORY_SEPARATOR . 'metadata.json';
        $file = $dir . DIRECTORY_SEPARATOR . 'artifact.zip';
        if (is_link($dir) || is_link($meta_file) || is_link($file) || !is_file($meta_file) || !is_file($file)) return new \WP_Error('artifact_not_found');
        $m = json_decode((string)file_get_contents($meta_file), true);
        if (!is_array($m) || (int)($m['schema_version'] ?? 0) !== 1
            || (string)($m['key_version'] ?? '') !== 'wp-auth-v1'
            || !isset($m['metadata_hmac']) || !is_string($m['metadata_hmac'])) {
            return new \WP_Error('artifact_metadata_invalid');
        }
        $provided_hmac = $m['metadata_hmac'];
        $expected_hmac = $this->sign_metadata($m);
        if (is_wp_error($expected_hmac) || !hash_equals($expected_hmac, $provided_hmac)) {
            return new \WP_Error('artifact_metadata_integrity_failed');
        }
        if (!hash_equals((string)($m['artifact_id']??''), $id)
            || (int)($m['owner_id']??0)!==absint($owner_id)
            || !hash_equals((string)($m['site_scope']??''), $this->site_scope())
            || (int)($m['expires_at']??0)<time()) return new \WP_Error('artifact_not_found');
        $real_root=realpath($root); $real_dir=realpath($dir); $real_file=realpath($file);
        if (!$real_root || !$real_dir || !$real_file || strpos($real_dir,$real_root.DIRECTORY_SEPARATOR)!==0
            || strpos($real_file,$real_dir.DIRECTORY_SEPARATOR)!==0 || filesize($real_file)!==(int)($m['size']??-1)
            || !hash_equals((string)($m['sha256']??''),(string)hash_file('sha256',$real_file))) return new \WP_Error('artifact_integrity_failed');
        return ['path'=>$real_file,'filename'=>sanitize_file_name((string)($m['filename']??'package.zip')),'size'=>(int)$m['size'],'sha256'=>$m['sha256'],'expires_at'=>(int)$m['expires_at']];
    }

    public function delete($id, $owner_id) {
        if (!is_string($id) || !preg_match('/^[a-f0-9]{48}$/', $id)) return false;
        $root = $this->root();
        if (is_wp_error($root)) return false;

        $dir = $root . DIRECTORY_SEPARATOR . $id;
        $meta_file = $dir . DIRECTORY_SEPARATOR . 'metadata.json';
        if (is_link($dir) || is_link($meta_file) || !is_dir($dir) || !is_file($meta_file)) return false;
        $real_root = realpath($root);
        $real_dir = realpath($dir);
        $real_meta = realpath($meta_file);
        if (!$real_root || !$real_dir || !$real_meta
            || dirname($real_meta) !== $real_dir
            || strpos($real_dir, $real_root . DIRECTORY_SEPARATOR) !== 0) return false;

        $meta = json_decode((string) @file_get_contents($real_meta), true);
        if (!is_array($meta) || !isset($meta['metadata_hmac']) || !is_string($meta['metadata_hmac'])) return false;
        $provided_hmac = $meta['metadata_hmac'];
        $expected_hmac = $this->sign_metadata($meta);
        if (is_wp_error($expected_hmac) || !hash_equals($expected_hmac, $provided_hmac)
            || !hash_equals((string) ($meta['artifact_id'] ?? ''), $id)
            || (int) ($meta['owner_id'] ?? 0) !== absint($owner_id)
            || !hash_equals((string) ($meta['site_scope'] ?? ''), $this->site_scope())) return false;

        // Expiry and payload checksum are intentionally not required for deletion:
        // authenticated expired/corrupt artifacts must remain cleanable by their owner.
        foreach (new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($real_dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        ) as $item) {
            $item->isDir() && !$item->isLink()
                ? @rmdir($item->getPathname())
                : @unlink($item->getPathname());
        }
        return @rmdir($real_dir);
    }
}
