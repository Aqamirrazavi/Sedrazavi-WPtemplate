<?php
/**
 * Legal roles and object-level authorization for confidential matters.
 *
 * @package SedRazavi_Legal_Core
 */
if (!defined('ABSPATH')) { exit; }

final class SRLC_Access_Control {
    const ROLE_VERSION = '1.0.0';

    public static function boot() {
        add_action('init', [__CLASS__, 'sync_roles'], 1);
        add_filter('map_meta_cap', [__CLASS__, 'map_case_capabilities'], 20, 4);
        add_action('pre_get_posts', [__CLASS__, 'restrict_case_queries'], 20);
        add_filter('posts_where', [__CLASS__, 'filter_case_owner_where'], 20, 2);
    }

    /**
     * Keep role grants deterministic across upgrades. Never grant manage_options
     * to operational legal roles.
     */
    public static function sync_roles() {
        $roles = [
            'senior_attorney' => [
                'read' => true, 'upload_files' => true,
                'sr_legal_manage_all_cases' => true,
                'edit_sr_legal_cases' => true, 'edit_others_sr_legal_cases' => true,
                'publish_sr_legal_cases' => true, 'read_private_sr_legal_cases' => true,
                'delete_sr_legal_cases' => true, 'delete_others_sr_legal_cases' => true,
                'manage_srlc_consultations' => true, 'manage_srlc_firm_settings' => true, 'manage_srlc_case_assignments' => true,
            ],
            'associate_attorney' => [
                'read' => true, 'upload_files' => true,
                'edit_sr_legal_cases' => true, 'read_private_sr_legal_cases' => true,
            ],
            'paralegal' => [
                'read' => true, 'upload_files' => true,
                'read_sr_legal_cases' => true, 'read_private_sr_legal_cases' => true, 'edit_sr_legal_cases' => true,
            ],
            'legal_client' => [
                'read' => true, 'read_sr_legal_cases' => true, 'read_private_sr_legal_cases' => true,
            ],
            'legal_secretary' => [
                'read' => true, 'manage_srlc_consultations' => true,
                'read_sr_legal_cases' => true, 'read_private_sr_legal_cases' => true,
            ],
        ];

        $controlled_caps = ['sr_legal_manage_all_cases','edit_sr_legal_cases','edit_others_sr_legal_cases','publish_sr_legal_cases','read_private_sr_legal_cases','read_sr_legal_cases','delete_sr_legal_cases','delete_others_sr_legal_cases','manage_srlc_consultations','manage_srlc_firm_settings','manage_srlc_case_assignments','manage_options','edit_others_posts','delete_others_posts','publish_posts'];
        foreach ($roles as $slug => $caps) {
            $role = get_role($slug);
            if (!$role) {
                add_role($slug, self::role_label($slug), $caps);
                $role = get_role($slug);
            }
            if (!$role) { continue; }
            foreach ($controlled_caps as $cap) {
                if (!empty($caps[$cap])) { $role->add_cap($cap); }
                else { $role->remove_cap($cap); }
            }
            foreach ($caps as $cap => $grant) {
                if ($grant) { $role->add_cap($cap); }
            }
        }

        $admin = get_role('administrator');
        if ($admin) {
            foreach ([
                'sr_legal_manage_all_cases', 'manage_srlc_consultations',
                'manage_srlc_firm_settings', 'manage_srlc_case_assignments', 'edit_sr_legal_cases',
                'edit_others_sr_legal_cases', 'publish_sr_legal_cases',
                'read_private_sr_legal_cases', 'delete_sr_legal_cases',
                'delete_others_sr_legal_cases', 'read_sr_legal_cases'
            ] as $cap) { $admin->add_cap($cap); }
        }
        update_option('srlc_role_version', self::ROLE_VERSION, false);
    }

    private static function role_label($slug) {
        $labels = [
            'senior_attorney' => __('وکیل سرپرست / شریک ارشد', 'sedrazavi-legal-core'),
            'associate_attorney' => __('وکیل همکار', 'sedrazavi-legal-core'),
            'paralegal' => __('کارآموز و دستیار حقوقی', 'sedrazavi-legal-core'),
            'legal_client' => __('موکل', 'sedrazavi-legal-core'),
            'legal_secretary' => __('دبیرخانه حقوقی', 'sedrazavi-legal-core'),
        ];
        return isset($labels[$slug]) ? $labels[$slug] : $slug;
    }

    /**
     * Apply per-record authorization; knowing a post ID is never sufficient.
     */
    public static function map_case_capabilities($caps, $cap, $user_id, $args) {
        if (!in_array($cap, ['read_post', 'edit_post', 'delete_post'], true) || empty($args[0])) {
            return $caps;
        }
        $post = get_post((int) $args[0]);
        if (!$post || 'sr_legal_case' !== $post->post_type) { return $caps; }

        $user = get_userdata((int) $user_id);
        if (!$user) { return ['do_not_allow']; }

        if (user_can($user, 'manage_options') || user_can($user, 'sr_legal_manage_all_cases')) {
            if ('read_post' === $cap) { return ['read']; }
            if ('edit_post' === $cap) { return ['edit_sr_legal_cases']; }
            if ('delete_post' === $cap) { return ['delete_sr_legal_cases']; }
        }

        $client_id = (int) (get_post_meta($post->ID, '_srlc_client_user_id', true) ?: get_post_meta($post->ID, '_sedrazavi_client_user_id', true) ?: get_post_meta($post->ID, '_client_user_id', true));
        $attorney_id = (int) (get_post_meta($post->ID, '_srlc_assigned_attorney_id', true) ?: get_post_meta($post->ID, '_sedrazavi_assigned_lawyer_id', true));
        $assistant_id = (int) get_post_meta($post->ID, '_srlc_assistant_user_id', true);
        $is_client = ($client_id > 0 && $client_id === (int) $user_id);
        $is_assigned_attorney = ($attorney_id > 0 && $attorney_id === (int) $user_id);
        $is_assigned_assistant = ($assistant_id > 0 && $assistant_id === (int) $user_id);
        $is_author = ((int) $post->post_author === (int) $user_id);

        if ('read_post' === $cap) {
            if ($is_client || $is_assigned_attorney || $is_assigned_assistant || $is_author) {
                return ['read'];
            }
            return ['do_not_allow'];
        }

        if ('edit_post' === $cap) {
            if ($is_assigned_attorney && user_can($user, 'edit_sr_legal_cases')) {
                return ['edit_sr_legal_cases'];
            }
            if ($is_assigned_assistant && user_can($user, 'edit_sr_legal_cases')) {
                return ['edit_sr_legal_cases'];
            }
            if ($is_author && user_can($user, 'edit_sr_legal_cases')) {
                return ['edit_sr_legal_cases'];
            }
            return ['do_not_allow'];
        }

        if ('delete_post' === $cap) {
            if ($is_assigned_attorney && user_can($user, 'delete_sr_legal_cases')) {
                return ['delete_sr_legal_cases'];
            }
            return ['do_not_allow'];
        }

        return ['do_not_allow'];
    }

    /**
     * Restrict list queries as well as singular reads; never expose all private
     * case titles merely because a role can query private post statuses.
     */
    public static function restrict_case_queries($query) {
        if (is_admin() && !$query->is_main_query()) { return; }
        $post_type = $query->get('post_type');
        $types = (array) $post_type;
        if (!in_array('sr_legal_case', $types, true) && 'sr_legal_case' !== $post_type) { return; }

        $user_id = get_current_user_id();
        if (!$user_id) {
            // Fail closed even when a caller explicitly requests private statuses.
            $query->set('post__in', [0]);
            return;
        }
        if (current_user_can('manage_options') || current_user_can('sr_legal_manage_all_cases')) { return; }

        // Include both explicit ownership/assignment and the canonical post author.
        // The SQL clause is scoped to sr_legal_case so mixed post-type queries do
        // not accidentally expose unrelated records.
        $query->set('_srlc_owner_filter_user', (int) $user_id);
    }

    /**
     * Enforce owner filtering for list/search queries, including post_author.
     * This complements map_meta_cap, which protects singular object operations.
     */
    public static function filter_case_owner_where($where, $query) {
        global $wpdb;
        $user_id = (int) $query->get('_srlc_owner_filter_user');
        if ($user_id <= 0) { return $where; }

        $types = (array) $query->get('post_type');
        if (!in_array('sr_legal_case', $types, true) && 'sr_legal_case' !== $query->get('post_type')) {
            return $where;
        }

        $meta_keys = [
            '_srlc_client_user_id',
            '_srlc_assigned_attorney_id',
            '_srlc_assistant_user_id',
            '_sedrazavi_client_user_id',
            '_client_user_id',
            '_sedrazavi_assigned_lawyer_id',
        ];
        $placeholders = implode(',', array_fill(0, count($meta_keys), '%s'));
        $meta_values = array_merge([$user_id], $meta_keys, [(string) $user_id]);
        $ownership_sql = $wpdb->prepare(
            "({$wpdb->posts}.post_author = %d OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} srlc_owner_meta WHERE srlc_owner_meta.post_id = {$wpdb->posts}.ID AND srlc_owner_meta.meta_key IN ({$placeholders}) AND srlc_owner_meta.meta_value = %s))",
            ...$meta_values
        );

        if (count($types) > 1) {
            $where .= $wpdb->prepare(" AND ({$wpdb->posts}.post_type <> %s OR {$ownership_sql})", 'sr_legal_case');
        } else {
            $where .= " AND {$ownership_sql}";
        }
        return $where;
    }

    public static function user_can_view_case($user_id, $post) {
        if (!$post || 'sr_legal_case' !== $post->post_type) { return false; }
        return user_can((int) $user_id, 'read_post', $post->ID);
    }
}
