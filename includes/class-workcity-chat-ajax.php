<?php
if (! defined('ABSPATH')) {
    exit;
}

class Workcity_Chat_AJAX
{
    public static function send_message()
    {
        check_ajax_referer('workcity_chat_nonce', 'nonce');

        $session_id = absint($_POST['session_id'] ?? 0);
        $product_id = absint($_POST['product_id'] ?? 0);
        $content    = sanitize_text_field($_POST['content'] ?? '');
        $author_id  = get_current_user_id();

        if (!$author_id || empty($content)) {
            wp_send_json_error(['message' => 'Invalid request']);
        }

        // ✅ if no session yet, create/find one
        if (!$session_id) {
            $session_id = Workcity_Chat_CPT::get_or_create_user_session($author_id, $product_id);
        }

        $message_id = Workcity_Chat_CPT::add_message($session_id, $author_id, $content);

        if (is_wp_error($message_id)) {
            wp_send_json_error(['message' => $message_id->get_error_message()]);
        }

        wp_send_json_success([
            'session_id' => $session_id,
            'message_id' => $message_id,
        ]);
    }

    public static function poll_messages()
    {
        check_ajax_referer('workcity_chat_nonce', 'nonce');

        $session_id = absint($_GET['session_id'] ?? 0);
        $since      = absint($_GET['since'] ?? 0);

        if (!$session_id) {
            wp_send_json_error(['message' => 'Invalid session']);
        }

        $messages = Workcity_Chat_CPT::fetch_messages($session_id, $since);

        foreach ($messages as $m) {
            update_post_meta($m['id'], '_workcity_read', 1);
        }

        wp_send_json_success([
            'messages' => $messages
        ]);
    }
}
