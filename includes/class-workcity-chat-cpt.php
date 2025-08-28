<?php
if (! defined('ABSPATH')) {
    exit;
}

class Workcity_Chat_CPT
{
    public static function register()
    {
        register_post_type('wc_chat_message', [
            'labels' => [
                'name'          => 'Chat Messages',
                'singular_name' => 'Chat Message',
            ],
            'public'      => false,
            'show_ui'     => true,
            'supports'    => ['title', 'editor', 'author'],
        ]);


        register_post_type('wc_chat_session', [
            'labels' => [
                'name'          => 'Chat Sessions',
                'singular_name' => 'Chat Session',
            ],
            'public'   => false,
            'show_ui'  => true,
            'supports' => ['title'],
        ]);
    }


    public static function create_session($args)
    {
        error_log('[WorkcityChat] create_session called with: ' . print_r($args, true));
        $defaults = [
            'user_1'     => 0, // typically buyer
            'user_2'     => 0, // agent/designer/merchant
            'product_id' => 0,
            'context'    => '',
        ];


        $args = wp_parse_args($args, $defaults);
        $title = 'Chat: ' . (int) $args['user_1'] . ' ↔ ' . (int) $args['user_2'] . ' @ ' . current_time('mysql');

        $session_id = wp_insert_post([
            'post_type'   => 'wc_chat_session',
            'post_title'  => $title,
            'post_status' => 'publish',
        ], true); // ← pass true to return WP_Error on failure

        if (is_wp_error($session_id)) {
            error_log('[WorkcityChat] wp_insert_post error: ' . $session_id->get_error_message());
        } else {
            error_log('[WorkcityChat] wp_insert_post returned: ' . $session_id);
        }


        if ($session_id && ! is_wp_error($session_id)) {
            update_post_meta($session_id, '_workcity_user_1', (int) $args['user_1']);
            update_post_meta($session_id, '_workcity_user_2', (int) $args['user_2']);
            update_post_meta($session_id, '_workcity_product_id', (int) $args['product_id']);
            update_post_meta($session_id, '_workcity_context', sanitize_text_field($args['context']));
        }
        return $session_id;
    }

    public static function add_message($session_id, $author_id, $content)
    {
        $args = [
            'post_type'    => 'wc_chat_message',
            'post_title'   => 'Message',
            'post_content' => wp_kses_post($content),
            'post_status'  => 'publish',
            'post_author'  => (int) $author_id,
            'post_parent'  => (int) $session_id,
        ];

        $message_id = wp_insert_post($args, true);
        if ($message_id && ! is_wp_error($message_id)) {
            // get session participants
            $u1 = (int) get_post_meta($session_id, '_workcity_user_1', true); // client
            $u2 = (int) get_post_meta($session_id, '_workcity_user_2', true); // agent

            // if no agent assigned yet and a staff member sent the message, assign them
            if (!$u2 && user_can($author_id, 'edit_posts')) {
                update_post_meta($session_id, '_workcity_user_2', $author_id);
                $u2 = $author_id;
            }

            // decide role based on session participants first, then fallback to caps
            if ($author_id === $u1) {
                $role = 'client';
            } elseif ($u2 && $author_id === $u2) {
                $role = 'admin';
            } elseif (user_can($author_id, 'edit_posts')) {
                $role = 'admin';
            } else {
                $role = 'client';
            }

            update_post_meta($message_id, '_workcity_role', $role);
            update_post_meta($message_id, '_workcity_read', 0);
            update_post_meta($message_id, '_workcity_time', current_time('mysql'));
        }

        return $message_id;
    }


    public static function get_or_create_user_session($user_id, $product_id = 0)
    {
        // very simple: try to find an existing open session for user + product
        $q = new WP_Query([
            'post_type'      => 'wc_chat_session',
            'posts_per_page' => 1,
            'meta_query'     => [
                'relation' => 'AND',
                ['key' => '_workcity_user_1', 'value' => (int) $user_id, 'compare' => '='],
                ['key' => '_workcity_product_id', 'value' => (int) $product_id, 'compare' => '='],
            ]
        ]);
        if ($q->have_posts()) {
            return $q->posts[0]->ID;
        }
        // Assign to first available support_agent or shop_manager
        $agent = get_users(['role__in' => ['support_agent', 'shop_manager'], 'number' => 1]);
        $agent_id = ! empty($agent) ? $agent[0]->ID : 0;
        return self::create_session(['user_1' => $user_id, 'user_2' => $agent_id, 'product_id' => (int) $product_id]);
    }
    public static function fetch_messages($session_id, $since_id = 0)
    {
        $args = [
            'post_type'      => 'wc_chat_message',
            'posts_per_page' => 50,
            'post_parent'    => (int) $session_id,
            'orderby'        => 'ID',
            'order'          => 'ASC',
            'post_status'    => 'publish',
        ];

        $q   = new WP_Query($args);
        $u1  = (int) get_post_meta($session_id, '_workcity_user_1', true);
        $u2  = (int) get_post_meta($session_id, '_workcity_user_2', true);

        $items = [];
        foreach ($q->posts as $p) {
            if ($since_id && $p->ID <= $since_id) continue;

            // prefer stored role, fallback to session participants/caps
            $role = get_post_meta($p->ID, '_workcity_role', true);
            if (!$role) {
                if ((int)$p->post_author === $u1) {
                    $role = 'client';
                } elseif ($u2 && (int)$p->post_author === $u2) {
                    $role = 'admin';
                } elseif (user_can($p->post_author, 'edit_posts')) {
                    $role = 'admin';
                } else {
                    $role = 'client';
                }
            }

            $author = get_userdata($p->post_author);
            $author_name = ($role === 'admin')
                ? 'Admin'
                : ($author ? ($author->display_name ?: $author->user_login) : 'Guest');

            $items[] = [
                'id'          => $p->ID,
                'author'      => (int) $p->post_author,
                'author_name' => $author_name,
                'role'        => $role,
                'content'     => wpautop($p->post_content),
                'time'        => get_post_meta($p->ID, '_workcity_time', true),
                'read'        => (int) get_post_meta($p->ID, '_workcity_read', true),
            ];
        }
        return $items;
    }
}
