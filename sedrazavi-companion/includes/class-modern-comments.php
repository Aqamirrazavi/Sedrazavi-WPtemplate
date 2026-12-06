<?php
/**
 * SedRazavi OS - Modern AJAX Comments, Reviews & Social Proof Hub
 * Location: sedrazavi-companion/includes/class-modern-comments.php
 *
 * @package SedRazavi_Companion
 * @version 6.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class SedRazavi_Modern_Comments {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_action('rest_api_init', [$this, 'register_rest_routes']);
        add_action('wp_ajax_sr_submit_comment', [$this, 'ajax_submit_comment']);
        add_action('wp_ajax_nopriv_sr_submit_comment', [$this, 'ajax_submit_comment']);
        add_action('wp_ajax_sr_vote_helpful', [$this, 'ajax_vote_helpful']);
        add_action('wp_ajax_nopriv_sr_vote_helpful', [$this, 'ajax_vote_helpful']);
        add_shortcode('sedrazavi_reviews_hub', [$this, 'render_reviews_hub_shortcode']);
    }

    /**
     * Check if a commenter is a verified buyer/client
     */
    public static function is_verified_client($email_or_user_id) {
        if (is_numeric($email_or_user_id) && $email_or_user_id > 0) {
            $user_id = absint($email_or_user_id);
            // Check WooCommerce customer orders if active
            if (function_exists('wc_get_orders')) {
                $orders = wc_get_orders(['customer_id' => $user_id, 'limit' => 1, 'status' => ['completed', 'processing']]);
                if (!empty($orders)) {
                    return true;
                }
            }
            // Check booking/leads meta
            $user = get_userdata($user_id);
            if ($user && in_array('sr_client', (array)$user->roles, true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Apply a conservative public-comment throttle. Use the theme limiter when loaded,
     * otherwise fall back to a short-lived privacy-preserving transient key.
     */
    private function allow_public_action($action, $max = 5, $window = 300) {
        if (class_exists('SedRazavi_Rate_Limiter')) {
            return SedRazavi_Rate_Limiter::check_rate_limit('comment_' . $action, $max, $window);
        }

        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : 'unknown';
        $key = 'sr_comment_rl_' . substr(hash('sha256', $action . '|' . $ip . '|' . wp_salt('auth')), 0, 32);
        $count = (int) get_transient($key);
        if ($count >= $max) {
            return false;
        }
        set_transient($key, $count + 1, $window);
        return true;
    }

    /**
     * Register REST API routes
     */
    public function register_rest_routes() {
        register_rest_route('sedrazavi/v1', '/comments/(?P<post_id>\d+)', [
            'methods'             => 'GET',
            'callback'            => [$this, 'rest_get_comments'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('sedrazavi/v1', '/comments', [
            'methods'             => 'POST',
            'callback'            => [$this, 'rest_submit_comment'],
            'permission_callback' => '__return_true',
        ]);
    }

    public function rest_get_comments($request) {
        $post_id = absint($request->get_param('post_id'));
        $post = $post_id ? get_post($post_id) : null;
        if (!$post || $post->post_status !== 'publish' || !comments_open($post_id)) {
            return new WP_Error('comments_unavailable', __('دیدگاه‌های این نوشته در دسترس نیست.', 'sedrazavi-companion'), ['status' => 404]);
        }

        $comments = get_comments([
            'post_id' => $post_id,
            'status'  => 'approve',
            'type'    => 'comment',
            'orderby' => 'comment_date_gmt',
            'order'   => 'DESC',
            'number'  => 100,
        ]);

        $formatted = [];
        foreach ($comments as $c) {
            $rating_quality = get_comment_meta($c->comment_ID, 'sr_rating_quality', true);
            $rating_speed   = get_comment_meta($c->comment_ID, 'sr_rating_speed', true);
            $helpful_votes  = absint(get_comment_meta($c->comment_ID, 'sr_helpful_count', true));
            $is_verified    = self::is_verified_client($c->user_id);

            $formatted[] = [
                'id'         => $c->comment_ID,
                'author'     => $c->comment_author,
                'date'       => mysql2date('Y/m/d', $c->comment_date),
                'content'    => $c->comment_content,
                'isVerified' => $is_verified,
                'ratingQuality' => $rating_quality ? floatval($rating_quality) : 5,
                'ratingSpeed'   => $rating_speed ? floatval($rating_speed) : 5,
                'helpfulCount'  => $helpful_votes,
            ];
        }

        return rest_ensure_response([
            'success'  => true,
            'comments' => $formatted,
            'total'    => count($formatted),
        ]);
    }

    public function rest_submit_comment($request) {
        // Anti-spam Honeypot Check
        $honeypot = $request->get_param('website_url_hp');
        if (!empty($honeypot)) {
            return new WP_Error('spam_detected', __('اسپم شناسایی شد.', 'sedrazavi-companion'), ['status' => 403]);
        }

        $post_id = absint($request->get_param('postId'));
        $author  = sanitize_text_field($request->get_param('author') ?? 'کاربر ناشناس');
        $email   = sanitize_email($request->get_param('email') ?? '');
        $content = sanitize_textarea_field($request->get_param('content') ?? '');
        $rating  = (float) ($request->get_param('rating') ?? 5);

        if (empty($content) || strlen($content) > 10000 || $post_id <= 0
            || !get_post($post_id) || !comments_open($post_id)
            || !in_array(get_post_status($post_id), array('publish'), true)
            || $rating < 1 || $rating > 5
            || ($email !== '' && !is_email($email))) {
            return new WP_Error('invalid_data', __('اطلاعات دیدگاه معتبر نیست یا امکان ثبت نظر برای این نوشته وجود ندارد.', 'sedrazavi-companion'), ['status' => 400]);
        }

        if (!$this->allow_public_action('submit', 5, 300)) {
            return new WP_Error('comment_rate_limited', __('تعداد ارسال دیدگاه بیش از حد مجاز است. لطفاً کمی بعد تلاش کنید.', 'sedrazavi-companion'), ['status' => 429]);
        }

        $comment_id = wp_new_comment([
            'comment_post_ID'      => $post_id,
            'comment_author'       => $author ?: 'کاربر ناشناس',
            'comment_author_email' => $email,
            'comment_content'      => $content,
            'user_id'              => get_current_user_id(),
            'comment_type'         => 'comment',
        ], true);

        if (is_wp_error($comment_id) || !$comment_id) {
            return new WP_Error('save_failed', __('دیدگاه ثبت نشد؛ لطفاً اطلاعات را بررسی کنید.', 'sedrazavi-companion'), ['status' => 400]);
        }

        update_comment_meta($comment_id, 'sr_rating_quality', $rating);
        update_comment_meta($comment_id, 'sr_helpful_count', 0);

        return rest_ensure_response([
            'success'   => true,
            'message'   => __('دیدگاه شما ثبت شد و پس از بررسی/مطابق تنظیمات دیدگاه‌ها نمایش داده می‌شود.', 'sedrazavi-companion'),
            'commentId' => $comment_id,
            'status'    => wp_get_comment_status($comment_id),
        ]);
    }

    public function ajax_submit_comment() {
        check_ajax_referer('sedrazavi_nonce', 'nonce');
        $hp = sanitize_text_field($_POST['extra_hp'] ?? '');
        if (!empty($hp)) {
            wp_send_json_error(['message' => 'Spam detected']);
        }

        $post_id = absint($_POST['post_id'] ?? 0);
        $content = sanitize_textarea_field($_POST['content'] ?? '');
        $author  = sanitize_text_field($_POST['author'] ?? 'کاربر مهمان');

        if (empty($content) || strlen($content) > 10000 || !$post_id || !get_post($post_id)
            || !comments_open($post_id) || get_post_status($post_id) !== 'publish') {
            wp_send_json_error(['message' => 'اطلاعات نظر معتبر نیست یا ثبت نظر برای این نوشته بسته است.'], 400);
        }
        if (!$this->allow_public_action('submit', 5, 300)) {
            wp_send_json_error(['message' => 'تعداد ارسال دیدگاه بیش از حد مجاز است.'], 429);
        }

        $id = wp_new_comment([
            'comment_post_ID' => $post_id,
            'comment_author' => $author ?: 'کاربر مهمان',
            'comment_content' => $content,
            'user_id' => get_current_user_id(),
            'comment_type' => 'comment',
        ], true);

        if (is_wp_error($id) || !$id) {
            wp_send_json_error(['message' => 'ثبت نظر انجام نشد.'], 400);
        }
        wp_send_json_success(['comment_id' => $id, 'message' => 'نظر ثبت شد و مطابق تنظیمات دیدگاه‌ها بررسی می‌شود.', 'status' => wp_get_comment_status($id)]);
    }

    public function ajax_vote_helpful() {
        check_ajax_referer('sedrazavi_nonce', 'nonce');

        $cid = absint($_POST['comment_id'] ?? 0);
        $comment = $cid ? get_comment($cid) : null;
        if (!$comment || (string) $comment->comment_approved !== '1') {
            wp_send_json_error(['message' => 'دیدگاه معتبر نیست.'], 404);
        }

        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : 'unknown';
        $vote_key = 'sr_helpful_vote_' . substr(hash('sha256', $cid . '|' . $ip . '|' . wp_salt('auth')), 0, 32);
        if (get_transient($vote_key)) {
            wp_send_json_error(['message' => 'رأی شما قبلاً ثبت شده است.'], 429);
        }

        set_transient($vote_key, 1, DAY_IN_SECONDS);
        $count = absint(get_comment_meta($cid, 'sr_helpful_count', true)) + 1;
        update_comment_meta($cid, 'sr_helpful_count', $count);
        wp_send_json_success(['count' => $count]);
    }

    public function render_reviews_hub_shortcode($atts) {
        ob_start();
        ?>
        <div class="sr-modern-reviews-hub p-6 rounded-2xl bg-sr-surface border border-sr-border" dir="rtl">
            <h3 class="text-lg font-bold text-sr-primary mb-4">دیدگاه‌ها و تجربیات همراهان</h3>
            <div id="sr-comments-list" class="space-y-4">
                <!-- Comments rendered dynamically -->
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
