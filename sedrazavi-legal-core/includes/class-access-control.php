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
        $case_caps = ['read_post' => 'read', 'edit_post' => 'edit', 'delete_post' => 'delete', 'read_sr_legal_case' => 'read', 'edit_sr_legal_case' => 'edit', 'delete_sr_legal_case' => 'delete'];
        if (!isset($case_caps[$cap]) || empty($args[0])) {
            return $caps;
        }
        $post = get_post((int) $args[0]);
        if (!$post || 'sr_legal_case' !== $post->post_type) { return $caps; }

        $user = get_userdata((int) $user_id);
        if (!$user) { return ['do_not_allow']; }

        if (user_can($user, 'manage_options') || user_can($user, 'sr_legal_manage_all_cases')) {
            if ('read' === $case_caps[$cap]) { return ['read']; }
            if ('edit' === $case_caps[$cap]) { return ['edit_sr_legal_cases']; }
            if ('delete' === $case_caps[$cap]) { return ['delete_sr_legal_cases']; }
        }

        $client_id = (int) (get_post_meta($post->ID, '_srlc_client_user_id', true) ?: get_post_meta($post->ID, '_sedrazavi_client_user_id', true) ?: get_post_meta($post->ID, '_client_user_id', true));
        $attorney_id = (int) (get_post_meta($post->ID, '_srlc_assigned_attorney_id', true) ?: get_post_meta($post->ID, '_sedrazavi_assigned_lawyer_id', true));
        $assistant_id = (int) get_post_meta($post->ID, '_srlc_assistant_user_id', true);
        $is_client = ($client_id > 0 && $client_id === (int) $user_id);
        $is_assigned_attorney = ($attorney_id > 0 && $attorney_id === (int) $user_id);
        $is_assigned_assistant = ($assistant_id > 0 && $assistant_id === (int) $user_id);

        if ('read' === $case_caps[$cap]) {
            if ($is_client || $is_assigned_attorney || $is_assigned_assistant) {
                return ['read'];
            }
            return ['do_not_allow'];
        }

        if ('edit' === $case_caps[$cap]) {
            if ($is_assigned_attorney && user_can($user, 'edit_sr_legal_cases')) {
                return ['edit_sr_legal_cases'];
            }
            if ($is_assigned_assistant && user_can($user, 'edit_sr_legal_cases')) {
                return ['edit_sr_legal_cases'];
            }
            return ['do_not_allow'];
        }

        if ('delete' === $case_caps[$cap]) {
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
        $post_type = $query->get('post_type');
        $types = (array) $post_type;
        $is_explicit_case_query = in_array('sr_legal_case', $types, true) || 'sr_legal_case' === $post_type;
        $may_include_case_rows = $is_explicit_case_query || empty($post_type) || 'any' === $post_type;
        if (!$may_include_case_rows) { return; }

        // The posts_where isolation is mandatory for these queries; callers must
        // not be able to opt out with WP_Query's suppress_filters flag.
        $query->set('suppress_filters', false);
        if (property_exists($query, 'suppress_filters')) { $query->suppress_filters = false; }

        $user_id = get_current_user_id();
        if (!$user_id) {
            // Also protect broad "any post type" queries from private CPT leakage.
            $query->set('_srlc_deny_case_rows', true);
            return;
        }
        if (current_user_can('manage_options') || current_user_can('sr_legal_manage_all_cases')) { return; }

        // Do not skip secondary wp-admin queries: list tables, dashboard widgets,
        // search and plugin-generated queries must receive the same row isolation.
        $query->set('_srlc_owner_filter_user', (int) $user_id);
    }

    /**
     * Enforce row-level isolation for explicit, mixed and broad post queries.
     */
    public static function filter_case_owner_where($where, $query) {
        global $wpdb;
        if ($query->get('_srlc_deny_case_rows')) {
            return $where . $wpdb->prepare(" AND {$wpdb->posts}.post_type <> %s", 'sr_legal_case');
        }

        $user_id = (int) $query->get('_srlc_owner_filter_user');
        if ($user_id <= 0) { return $where; }

        $post_type = $query->get('post_type');
        $types = (array) $post_type;
        $explicit_types = !empty($post_type) && 'any' !== $post_type;
        $only_cases = $explicit_types && 1 === count($types) && in_array('sr_legal_case', $types, true);
        if ($explicit_types && !in_array('sr_legal_case', $types, true)) { return $where; }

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
        // Query visibility must match map_meta_cap: post_author alone is NOT
        // an assignment and must never reveal a confidential case title.
        $ownership_sql = $wpdb->prepare(
            "EXISTS (SELECT 1 FROM {$wpdb->postmeta} srlc_owner_meta WHERE srlc_owner_meta.post_id = {$wpdb->posts}.ID AND srlc_owner_meta.meta_key IN ({$placeholders}) AND srlc_owner_meta.meta_value = %s)",
            ...array_slice($meta_values, 1)
        );

        if ($only_cases) {
            $where .= " AND {$ownership_sql}";
        } else {
            // Mixed, "any", and implicit post-type queries retain other content
            // while restricting every sr_legal_case row to its authorized owner.
            $where .= $wpdb->prepare(" AND ({$wpdb->posts}.post_type <> %s OR {$ownership_sql})", 'sr_legal_case');
        }
        return $where;
    }

    public static function user_can_view_case($user_id, $post) {
        if (!$post || 'sr_legal_case' !== $post->post_type) { return false; }
        return user_can((int) $user_id, 'read_post', $post->ID);
    }

    /**
     * Permit evidence uploads only for an explicitly assigned case participant.
     * Viewing a case is necessary but a secretary or unrelated read-only account
     * must not gain document-write access merely through a broad read capability.
     */
    public static function user_can_upload_to_case($user_id, $post) {
        if (!$post || 'sr_legal_case' !== $post->post_type || !self::user_can_view_case($user_id, $post)) {
            return false;
        }
        $user = get_userdata((int) $user_id);
        if (!$user) { return false; }
        if (user_can($user, 'manage_options') || user_can($user, 'sr_legal_manage_all_cases')) { return true; }
        $allowed_roles = ['legal_client', 'associate_attorney', 'senior_attorney', 'paralegal'];
        return (bool) array_intersect($allowed_roles, (array) $user->roles);
    }
}
