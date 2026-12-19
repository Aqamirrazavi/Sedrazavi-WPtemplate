<?php
/**
 * SedRazavi Theme GitHub updater.
 *
 * @package SedRazavi
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('SedRazavi_Theme_GitHub_Updater', false)) {
    class SedRazavi_Theme_GitHub_Updater {
        /** WordPress theme stylesheet directory (not the display name). */
        private $theme_slug = 'sedrazavi-theme';
        private $github_username = 'Aqamirrazavi';
        private $github_repo = 'Sedrazavi-WPtemplate';
        private $github_response = null;

        public function __construct() {
            add_filter('site_transient_update_themes', array($this, 'check_for_theme_update'));
            add_filter('themes_api', array($this, 'theme_popup_information'), 10, 3);
            add_filter('upgrader_post_install', array($this, 'post_install_cleanup'), 10, 3);
        }

        /**
         * Add the latest compatible GitHub release to the WordPress theme update transient.
         *
         * @param object $transient Update transient.
         * @return object
         */
        public function check_for_theme_update($transient) {
            if (!is_object($transient) || empty($transient->checked) || !isset($transient->checked[$this->theme_slug])) {
                return $transient;
            }

            $remote_data = $this->get_github_release_info();
            if (!$remote_data || empty($remote_data->tag_name)) {
                return $transient;
            }

            $current_theme = wp_get_theme($this->theme_slug);
            if (!$current_theme || $current_theme->errors()) {
                return $transient;
            }

            $current_version = (string) $current_theme->get('Version');
            $remote_version = ltrim((string) $remote_data->tag_name, 'v');
            $download_link = '';

            if (!empty($remote_data->assets) && is_array($remote_data->assets)) {
                foreach ($remote_data->assets as $asset) {
                    if (!empty($asset->browser_download_url) && preg_match('/\\.zip(?:$|[?#])/i', $asset->browser_download_url)) {
                        $download_link = esc_url_raw($asset->browser_download_url);
                        break;
                    }
                }
            }
            if (!$download_link && !empty($remote_data->zipball_url)) {
                $download_link = esc_url_raw($remote_data->zipball_url);
            }

            if ($download_link && $remote_version && version_compare($current_version, $remote_version, '<')) {
                $transient->response[$this->theme_slug] = array(
                    'theme'       => $this->theme_slug,
                    'new_version' => $remote_version,
                    'url'         => !empty($remote_data->html_url) ? esc_url_raw($remote_data->html_url) : '',
                    'package'     => $download_link,
                );
            }

            return $transient;
        }

        /**
         * Supply the information popup for this theme only.
         *
         * @param mixed  $result Existing API result.
         * @param string $action API action.
         * @param object $args   API arguments.
         * @return mixed
         */
        public function theme_popup_information($result, $action, $args) {
            if ('theme_information' !== $action || empty($args->slug) || $this->theme_slug !== $args->slug) {
                return $result;
            }

            $release = $this->get_github_release_info();
            if (!$release || empty($release->tag_name)) {
                return $result;
            }

            $info = new stdClass();
            $info->name = 'SedRazavi';
            $info->slug = $this->theme_slug;
            $info->version = ltrim((string) $release->tag_name, 'v');
            $info->author = '<a href="https://github.com/Aqamirrazavi">Aqamirrazavi</a>';
            $info->homepage = 'https://github.com/Aqamirrazavi/Sedrazavi-WPtemplate';
            $info->download_link = !empty($release->zipball_url) ? esc_url_raw($release->zipball_url) : '';
            $info->requires = '6.0';
            $info->requires_php = '7.4';
            $info->tested = '6.8';
            $info->sections = array(
                'description' => 'The SedRazavi modular WordPress theme.',
                'changelog' => !empty($release->body) ? wp_kses_post($release->body) : '',
            );

            if (!empty($release->assets) && is_array($release->assets)) {
                foreach ($release->assets as $asset) {
                    if (!empty($asset->browser_download_url) && preg_match('/\\.zip(?:$|[?#])/i', $asset->browser_download_url)) {
                        $info->download_link = esc_url_raw($asset->browser_download_url);
                        break;
                    }
                }
            }

            return $info;
        }

        /**
         * Fetch and cache the latest release metadata for this request.
         *
         * @return object|false
         */
        private function get_github_release_info() {
            if (null !== $this->github_response) {
                return $this->github_response;
            }

            $api_url = sprintf(
                'https://api.github.com/repos/%s/%s/releases/latest',
                rawurlencode($this->github_username),
                rawurlencode($this->github_repo)
            );
            $response = wp_remote_get($api_url, array(
                'headers' => array(
                    'User-Agent' => 'SedRazavi-WordPress-Updater/' . get_bloginfo('version'),
                    'Accept' => 'application/vnd.github+json',
                ),
                'timeout' => 10,
            ));

            if (is_wp_error($response) || 200 !== (int) wp_remote_retrieve_response_code($response)) {
                $this->github_response = false;
                return false;
            }

            $decoded = json_decode(wp_remote_retrieve_body($response));
            $this->github_response = (is_object($decoded) && !empty($decoded->tag_name)) ? $decoded : false;
            return $this->github_response;
        }

        /**
         * Normalize the extracted folder only for this theme's own update.
         *
         * @param mixed $response Installer result.
         * @param array $hook_extra Upgrade context.
         * @param array $result Filesystem result.
         * @return mixed
         */
        public function post_install_cleanup($response, $hook_extra, $result) {
            if (is_wp_error($response) || empty($hook_extra['theme']) || $this->theme_slug !== $hook_extra['theme']) {
                return $response;
            }
            if (!is_array($result) || empty($result['destination']) || !is_dir($result['destination'])) {
                return $response;
            }

            global $wp_filesystem;
            if (!$wp_filesystem || !is_object($wp_filesystem)) {
                return new WP_Error('sedrazavi_theme_update_filesystem', __('The WordPress filesystem is not available.', 'sedrazavi'));
            }

            $proper_destination = trailingslashit(WP_CONTENT_DIR) . 'themes/' . $this->theme_slug;
            if (untrailingslashit($result['destination']) !== untrailingslashit($proper_destination)) {
                $parent = dirname(untrailingslashit($result['destination']));
                $entries = $wp_filesystem->dirlist($result['destination']);
                if (is_array($entries) && 1 === count($entries)) {
                    $first = key($entries);
                    $nested = trailingslashit($result['destination']) . $first;
                    if (is_dir($nested)) {
                        $wp_filesystem->move($nested, $proper_destination, true);
                        $wp_filesystem->delete($result['destination'], true);
                    }
                }
            }

            return $response;
        }
    }

    new SedRazavi_Theme_GitHub_Updater();
}
