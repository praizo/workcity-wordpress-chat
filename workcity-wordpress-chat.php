<?php

/**
 * Plugin Name: Workcity WordPress Chat
 * Description: Simple role-aware chat system with WooCommerce context, shortcode widget, REST + AJAX, and an admin dashboard to respond to messages.
 * Version: 1.0.0
 * Author: Your Name
 * Text Domain: workcity-chat
 */

if (! defined('ABSPATH')) {
    exit;
}

define('WCITY_CHAT_VERSION', '1.0.0');
define('WCITY_CHAT_URL', plugin_dir_url(__FILE__));
define('WCITY_CHAT_PATH', plugin_dir_path(__FILE__));

// Autoload includes (very light "autoload").
require_once WCITY_CHAT_PATH . 'includes/class-workcity-chat-cpt.php';
require_once WCITY_CHAT_PATH . 'includes/class-workcity-chat-rest.php';
require_once WCITY_CHAT_PATH . 'includes/class-workcity-chat-ajax.php';
require_once WCITY_CHAT_PATH . 'includes/class-workcity-chat-admin.php';

// Register CPTs once, very early on init
add_action('init', function () {
    Workcity_Chat_CPT::register();
    error_log('[WorkcityChat] CPTs registered on init (priority 0)');
}, 0);


class Workcity_Chat_Plugin
{
    public function __construct()
    {
        register_activation_hook(__FILE__, [$this, 'activate']);
        add_action('init', ['Workcity_Chat_CPT', 'register']);
        add_action('init', [$this, 'register_roles']);
        add_action('rest_api_init', ['Workcity_Chat_REST', 'register_routes']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_public']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin']);
        add_shortcode('workcity_chat', [$this, 'render_chat_shortcode']);

        // AJAX (authenticated + unauthenticated for logged-in only guarded server-side).
        add_action('wp_ajax_workcity_send_message', ['Workcity_Chat_AJAX', 'send_message']);
        add_action('wp_ajax_nopriv_workcity_send_message', ['Workcity_Chat_AJAX', 'send_message']);

        add_action('wp_ajax_workcity_poll_messages', ['Workcity_Chat_AJAX', 'poll_messages']);
        add_action('wp_ajax_nopriv_workcity_poll_messages', ['Workcity_Chat_AJAX', 'poll_messages']);
    }

    public function activate()
    {
        Workcity_Chat_CPT::register();
        flush_rewrite_rules();
    }

    public function register_roles()
    {
        // Keep it simple: rely on WC "customer" and "shop_manager" + create two lightweight roles.
        add_role('designer', 'Designer', ['read' => true]);
        add_role('support_agent', 'Support Agent', ['read' => true, 'edit_posts' => true]);
    }

    public function enqueue_public()
    {
        wp_enqueue_style('workcity-chat', WCITY_CHAT_URL . 'assets/css/chat-widget.css', [], WCITY_CHAT_VERSION);
        wp_enqueue_script('workcity-chat', WCITY_CHAT_URL . 'assets/js/chat-widget.js', ['jquery'], WCITY_CHAT_VERSION, true);
        wp_localize_script('workcity-chat', 'WORKCITY_CHAT', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'rest_url' => esc_url_raw(rest_url('workcity/v1')),
            'nonce'    => wp_create_nonce('workcity_chat_nonce'),
            'user_id'  => get_current_user_id(),
        ]);
    }

    public function enqueue_admin()
    {
        wp_enqueue_script('workcity-chat-admin', WCITY_CHAT_URL . 'assets/js/admin-dashboard.js', ['jquery'], WCITY_CHAT_VERSION, true);
        wp_localize_script('workcity-chat-admin', 'WORKCITY_CHAT_ADMIN', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'rest_url' => esc_url_raw(rest_url('workcity/v1')),
            'nonce'    => wp_create_nonce('workcity_chat_nonce'),
            'user_id'  => get_current_user_id(),
        ]);
    }

    public function render_chat_shortcode($atts)
    {
        if (! is_user_logged_in()) {
            return '<div class="workcity-chat-widget"><p>Please log in to start a chat.</p></div>';
        }

        $atts = shortcode_atts([
            'product_id' => '',
        ], $atts);

        $product_name = '';
        // Auto-detect product ID when on a WooCommerce product page
        if (empty($atts['product_id']) && function_exists('is_product') && is_product()) {
            global $product;
            if ($product) {
                $atts['product_id'] = $product->get_id();
                $product_name = $product->get_name();
            }
        } elseif (!empty($atts['product_id']) && function_exists('wc_get_product')) {
            $p = wc_get_product((int) $atts['product_id']);
            if ($p) {
                $product_name = $p->get_name();
            }
        }

        ob_start();
?>
        <div class="workcity-chat-widget" data-product-id="<?php echo esc_attr($atts['product_id']); ?>">
            <div class="workcity-chat-header">
                <strong>Chat with Support</strong> <button id="wc-theme-toggle" style="background:none;border:0;cursor:pointer;font-size:14px;">
                    🌙
                </button>
                <button class="workcity-chat-toggle" type="button" aria-expanded="true">–</button>
            </div>
            <div class="workcity-chat-body">
                <div class="workcity-chat-messages" id="workcity-chat-messages">
                    <?php if ($product_name): ?>
                        <div class="system-message">
                            Interested in <strong><?php echo esc_html($product_name); ?></strong>? 👋
                            Feel free to ask us anything about this product.
                        </div>
                    <?php endif; ?>
                </div>
                <div class="workcity-chat-typing" style="display:none;">Support is typing…</div>
            </div>
            <form class="workcity-chat-form" id="workcity-chat-form">
                <input type="text" id="workcity-chat-input" placeholder="Type your message…" autocomplete="off" />
                <button type="submit">Send</button>
            </form>
        </div>
<?php
        return ob_get_clean();
    }
}

// Auto-inject chat widget in footer (simple option 1)
add_action('wp_footer', function () {
    if (is_user_logged_in()) {
        echo do_shortcode('[workcity_chat]');
    }
});

new Workcity_Chat_Plugin();
