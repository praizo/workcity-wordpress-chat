<?php
if (! defined('ABSPATH')) exit;

class Workcity_Chat_Admin
{
    public function __construct()
    {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_head', [$this, 'styles']);
    }

    public function styles()
    {
        echo '<style>
            #workcity-chat-admin { display:flex; gap:20px; align-items:flex-start; }
            #workcity-chat-admin .sessions { width:40%; max-width:480px; }
            #workcity-chat-admin table { width:100%; border-collapse:collapse; }
            #workcity-chat-admin th, #workcity-chat-admin td { padding:8px; border:1px solid #ddd; text-align:left; vertical-align:middle; }
            #admin-messages .row { margin-bottom:6px; padding:6px; border-bottom:1px solid #eee; }
            #admin-messages .who { font-weight:600; margin-right:6px; }
            #admin-messages .time { color:#777; font-size:0.85em; margin-left:6px; }
            #session-info { margin-bottom:8px; font-weight:600; }
        </style>';
    }

    public function menu()
    {
        add_menu_page(
            'Workcity Chat',
            'Workcity Chat',
            'read',
            'workcity-chat',
            [$this, 'render_page'],
            'dashicons-format-chat',
            56
        );
    }

    public function render_page()
    {
        if (! current_user_can('read')) {
            wp_die('Insufficient permissions');
        }

        $q = new WP_Query([
            'post_type'      => 'wc_chat_session',
            'posts_per_page' => 50,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ]);
?>
        <div class="wrap">
            <h1>Workcity Chat Dashboard</h1>
            <div id="workcity-chat-admin">
                <div class="sessions">
                    <h2>Sessions</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Client</th>
                                <th>Assigned To</th>
                                <th>Product</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($q->have_posts()) :
                                foreach ($q->posts as $s) :
                                    $u1   = (int) get_post_meta($s->ID, '_workcity_user_1', true);
                                    $u2   = (int) get_post_meta($s->ID, '_workcity_user_2', true);
                                    $prod = get_post_meta($s->ID, '_workcity_product_id', true);

                                    // Resolve readable names
                                    $u1_display = 'Guest';
                                    if ($u1 && ($user = get_userdata($u1))) {
                                        $u1_display = $user->display_name ?: $user->user_login;
                                    }

                                    $u2_display = 'Admin';
                                    if ($u2 && ($user2 = get_userdata($u2))) {
                                        $u2_display = $user2->display_name ?: $user2->user_login;
                                    }

                                    // Product title (if WooCommerce available)
                                    $prod_title = '';
                                    if ($prod) {
                                        if (function_exists('wc_get_product')) {
                                            $pobj = wc_get_product((int) $prod);
                                            if ($pobj) $prod_title = $pobj->get_name();
                                        }
                                        if (empty($prod_title)) {
                                            $prod_title = esc_html($prod);
                                        }
                                    }
                            ?>
                                    <tr>
                                        <td><?php echo esc_html($s->ID); ?></td>
                                        <td><?php echo esc_html($u1_display); ?></td>
                                        <td><?php echo esc_html($u2_display); ?></td>
                                        <td><?php echo $prod_title ? esc_html($prod_title) : '-'; ?></td>
                                        <td>
                                            <button
                                                class="button open-session"
                                                data-session-id="<?php echo esc_attr($s->ID); ?>"
                                                data-client-name="<?php echo esc_attr($u1_display); ?>"
                                                data-product-name="<?php echo esc_attr($prod_title); ?>">
                                                View
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach;
                                wp_reset_postdata();
                            else: ?>
                                <tr>
                                    <td colspan="5">No sessions yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="panel" style="flex:1;">
                    <h2>Messages</h2>
                    <div id="session-info" aria-live="polite"></div>
                    <div id="admin-messages" style="border:1px solid #ccc; padding:12px; height:340px; overflow:auto; background:#fff;"></div>
                    <form id="admin-reply" style="margin-top:8px; display:flex; gap:8px;">
                        <input type="text" id="admin-reply-input" placeholder="Type a reply…" style="flex:1;" />
                        <button class="button button-primary" type="submit">Send</button>
                    </form>
                </div>
            </div>
        </div>
<?php
    }
}
new Workcity_Chat_Admin();
