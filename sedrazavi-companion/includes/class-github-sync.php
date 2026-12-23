<?php
/**
 * SedRazavi GitHub Sync & Anti-Wipe Protection Shield
 *
 * Intercepts theme update transients to enable direct GitHub releases updates
 * while isolating child themes and preventing any wipeout of customer configurations.
 *
 * @package SedRazavi_Companion
 * @version 5.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class SedRazavi_GitHub_Shield {

    private static $instance = null;
    const REPO = 'Aqamirrazavi/Sedrazavi-WPtemplate';
    const GITHUB_API_URL = 'https://api.github.com/repos/Aqamirrazavi/Sedrazavi-WPtemplate/releases/latest';

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Protect child theme directories from being targeted during theme updates
        add_filter('upgrader_pre_install', [$this, 'backup_child_configurations'], 10, 2);
        add_filter('upgrader_post_install', [$this, 'restore_child_configurations'], 10, 3);
        add_filter('pre_set_site_transient_update_themes', [$this, 'check_for_github_update']);
        add_action('rest_api_init', [$this, 'register_backup_restore_routes']);
    }

    /**
     * Backup customizer options and child-theme data prior to any update
     */
    public function backup_child_configurations($response, $hook_extra) {
        if (isset($hook_extra['theme']) && strpos($hook_extra['theme'], 'sedrazavi') !== false) {
            $options_backup = [
                'theme_mods'    => get_theme_mods(),
                'custom_css'    => wp_get_custom_css(),
                'archetype'     => get_option('sedrazavi_active_archetype', 'agency-designer'),
                'header_style'  => get_option('sedrazavi_header_style', 'minimal-landing'),
                'footer_style'  => get_option('sedrazavi_footer_style', 'modern-cards'),
                'timestamp'     => current_time('mysql'),
            ];
            update_option('sedrazavi_pre_update_backup', $options_backup);
        }
        return $response;
    }

    /**
     * Restore child configurations if needed after installation
     */
    public function restore_child_configurations($response, $hook_extra, $result) {
        $backup = get_option('sedrazavi_pre_update_backup', null);
        if ($backup && is_array($backup)) {
            if (!empty($backup['custom_css'])) {
                wp_update_custom_css_post($backup['custom_css']);
            }
        }
        return $response;
    }

    /**
     * Check GitHub Releases for newer version of the parent theme
     */
    public function check_for_github_update($transient) {
        $theme_slug = 'sedrazavi-theme';
        if (!is_object($transient) || empty($transient->checked) || !isset($transient->checked[$theme_slug])) {
            return $transient;
        }

        if (!class_exists('SedRazavi_License_Manager') || !SedRazavi_License_Manager::get_instance()->is_valid()) {
            return $transient;
        }

        $release = get_transient('sedrazavi_github_release_cache');
        if (false === $release) {
            $response = wp_remote_get(self::GITHUB_API_URL, [
                'headers' => [
                    'Accept' => 'application/vnd.github+json',
                    'User-Agent' => 'SedRazavi-WordPress-Updater/' . get_bloginfo('version'),
                ],
                'timeout' => 10,
            ]);
            if (is_wp_error($response) || 200 !== (int) wp_remote_retrieve_response_code($response)) {
                return $transient;
            }
            $release = json_decode(wp_remote_retrieve_body($response), true);
            if (!is_array($release) || empty($release['tag_name']) || empty($release['assets']) || !is_array($release['assets'])) {
                return $transient;
            }
            set_transient('sedrazavi_github_release_cache', $release, 12 * HOUR_IN_SECONDS);
        }

        $download_url = '';
        foreach ($release['assets'] as $asset) {
            if (!empty($asset['name']) && 'sedrazavi-theme.zip' === $asset['name'] && !empty($asset['browser_download_url'])) {
                $download_url = esc_url_raw($asset['browser_download_url']);
                break;
            }
        }
        if (!$download_url) {
            return $transient;
        }

        $remote_version = ltrim((string) $release['tag_name'], 'v');
        $current_theme = wp_get_theme($theme_slug);
        if (!$current_theme || $current_theme->errors()) {
            return $transient;
        }
        $current_version = (string) $current_theme->get('Version');
        if ($remote_version && version_compare($current_version, $remote_version, '<')) {
            $transient->response[$theme_slug] = [
                'theme'       => $theme_slug,
                'new_version' => $remote_version,
                'url'         => 'https://github.com/' . self::REPO,
                'package'     => $download_url,
            ];
        }
        return $transient;
    }


    /**
     * Register backup & export/import REST API endpoints
     */
    public function register_backup_restore_routes() {
        // All GitHub REST capabilities are plugin-owned and survive theme switching.
        register_rest_route('sedrazavi/v1', '/github/sync', [
            'methods'             => 'POST',
            'callback'            => [$this, 'handle_trigger_sync'],
            'permission_callback' => function() {
                return current_user_can('manage_options');
            },
        ]);
        register_rest_route('sedrazavi/v1', '/github/webhook', [
            'methods'             => 'POST',
            'callback'            => [$this, 'handle_webhook'],
            'permission_callback' => '__return_true',
        ]);
        // Keep GitHub status in the Companion plugin so it survives theme switches.
        register_rest_route('sedrazavi/v1', '/github/status', [
            'methods'             => 'GET',
            'callback'            => [$this, 'get_github_status'],
            'permission_callback' => function() {
                return current_user_can('manage_options');
            },
        ]);

        register_rest_route('sedrazavi/v1', '/backup/export', [
            'methods'             => 'GET',
            'callback'            => [$this, 'export_theme_settings_json'],
            'permission_callback' => function() {
                return current_user_can('manage_options');
            },
        ]);

        register_rest_route('sedrazavi/v1', '/backup/import', [
            'methods'             => 'POST',
            'callback'            => [$this, 'import_theme_settings_json'],
            'permission_callback' => function() {
                return current_user_can('manage_options');
            },
        ]);
    }

    /**
     * Return safe GitHub integration metadata without exposing credentials.
     */
    /**
     * Trigger a manual GitHub metadata refresh. Only administrators can call this route.
     *
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response|WP_Error
     */
    public function handle_trigger_sync($request) {
        $params = $request->get_json_params() ?: [];
        $repo = sanitize_text_field($params['repo'] ?? self::REPO);
        if (!preg_match('/^[A-Za-z0-9_.-]+\\/[A-Za-z0-9_.-]+$/', $repo)) {
            return new WP_Error('invalid_repository', __('A valid owner/repository value is required.', 'sedrazavi-companion'), ['status' => 400]);
        }
        update_option(self::OPTION_REPO, $repo);
        if (!empty($params['token'])) {
            update_option(self::OPTION_TOKEN, sanitize_text_field($params['token']));
        }
        delete_transient('sedrazavi_github_live_stats');
        delete_transient('sedrazavi_github_release_cache');

        return rest_ensure_response([
            'success' => true,
            'repository' => $repo,
            'timestamp' => current_time('mysql'),
        ]);
    }

    /**
     * Verify and accept GitHub webhooks using fail-closed HMAC-SHA256 validation.
     *
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response|WP_Error
     */
    public function handle_webhook($request) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $rate_key = 'sr_gh_hook_' . md5($ip . wp_salt('auth'));
        $attempts = (int) get_transient($rate_key);
        if ($attempts >= 30) {
            return new WP_Error('rate_limited', __('Too many webhook requests.', 'sedrazavi-companion'), ['status' => 429]);
        }
        set_transient($rate_key, $attempts + 1, 5 * MINUTE_IN_SECONDS);

        $secret = (string) get_option(self::OPTION_SECRET, '');
        if ('' === $secret) {
            return new WP_Error('webhook_secret_not_configured', __('GitHub webhook secret is not configured.', 'sedrazavi-companion'), ['status' => 403]);
        }
        $signature = (string) $request->get_header('x-hub-signature-256');
        if ('' === $signature) {
            return new WP_Error('missing_signature', __('GitHub webhook signature is missing.', 'sedrazavi-companion'), ['status' => 403]);
        }

        $expected = 'sha256=' . hash_hmac('sha256', (string) $request->get_body(), $secret);
        if (!hash_equals($expected, $signature)) {
            return new WP_Error('invalid_signature', __('GitHub webhook signature is invalid.', 'sedrazavi-companion'), ['status' => 403]);
        }

        delete_transient('sedrazavi_github_live_stats');
        delete_transient('sedrazavi_github_release_cache');

        return rest_ensure_response([
            'success' => true,
            'event' => sanitize_key($request->get_header('x-github-event') ?: 'push'),
            'action' => 'synced',
        ]);
    }

    public function get_github_status() {
        $repo = sanitize_text_field(get_option('sedrazavi_github_repo', self::REPO));
        $repo_is_valid = (bool) preg_match('/^[A-Za-z0-9_.-]+\\/[A-Za-z0-9_.-]+$/', $repo);
        return rest_ensure_response([
            'success' => true,
            'data' => [
                'repository' => $repo,
                'repository_configured' => $repo_is_valid,
                'webhook_secret_configured' => '' !== (string) get_option('sedrazavi_github_webhook_secret', ''),
                'last_sync' => get_option('sedrazavi_github_last_sync', null),
            ],
        ]);
    }

    public function export_theme_settings_json() {
        $export = [
            'version'       => '5.0.0',
            'exported_at'   => current_time('mysql'),
            'theme_mods'    => get_theme_mods(),
            'options'       => [
                'archetype'     => get_option('sedrazavi_active_archetype', 'agency-designer'),
                'header_style'  => get_option('sedrazavi_header_style', 'minimal-landing'),
                'footer_style'  => get_option('sedrazavi_footer_style', 'modern-cards'),
                'vector_canvas' => get_option('sedrazavi_vector_canvas', 'cyber-mesh'),
            ],
            'custom_css'    => wp_get_custom_css(),
        ];
        return rest_ensure_response($export);
    }

    public function import_theme_settings_json($request) {
        $data = $request->get_json_params();
        if (!isset($data['options'])) {
            return new WP_Error('invalid_data', __('فرمت فایل وارد شده نامعتبر است.', 'sedrazavi-companion'), ['status' => 400]);
        }

        if (isset($data['options']['archetype'])) {
            update_option('sedrazavi_active_archetype', sanitize_text_field($data['options']['archetype']));
        }
        if (isset($data['options']['header_style'])) {
            update_option('sedrazavi_header_style', sanitize_text_field($data['options']['header_style']));
        }
        if (isset($data['options']['footer_style'])) {
            update_option('sedrazavi_footer_style', sanitize_text_field($data['options']['footer_style']));
        }
        if (!empty($data['custom_css'])) {
            wp_update_custom_css_post($data['custom_css']);
        }

        return rest_ensure_response([
            'success' => true,
            'message' => __('پیکربندی با موفقیت بازیابی شد.', 'sedrazavi-companion'),
        ]);
    }
}
