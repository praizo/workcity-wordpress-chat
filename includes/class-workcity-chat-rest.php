<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Workcity_Chat_REST {
    public static function register_routes() {
        register_rest_route( 'workcity/v1', '/messages', [
            [
                'methods'  => WP_REST_Server::CREATABLE,
                'callback' => [ __CLASS__, 'rest_send_message' ],
                'permission_callback' => function() { return is_user_logged_in(); },
            ],
            [
                'methods'  => WP_REST_Server::READABLE,
                'callback' => [ __CLASS__, 'rest_get_messages' ],
                'permission_callback' => function() { return is_user_logged_in(); },
            ],
        ]);
    }

    public static function rest_send_message( WP_REST_Request $req ) {
        $user_id    = get_current_user_id();
        $session_id = absint( $req->get_param( 'session_id' ) );
        $product_id = absint( $req->get_param( 'product_id' ) );
        $content    = sanitize_text_field( $req->get_param( 'content' ) );

        if ( ! $session_id ) {
            $session_id = Workcity_Chat_CPT::get_or_create_user_session( $user_id, $product_id );
        }
        $message_id = Workcity_Chat_CPT::add_message( $session_id, $user_id, $content );
        return new WP_REST_Response( [ 'session_id' => $session_id, 'message_id' => $message_id ], 200 );
    }

    public static function rest_get_messages( WP_REST_Request $req ) {
        $user_id    = get_current_user_id();
        $session_id = absint( $req->get_param( 'session_id' ) );
        $since      = absint( $req->get_param( 'since' ) );

        if ( ! $session_id ) {
            return new WP_Error( 'no_session', 'Missing session_id', [ 'status' => 400 ] );
        }
        // Ensure user is participant
        $u1 = (int) get_post_meta( $session_id, '_workcity_user_1', true );
        $u2 = (int) get_post_meta( $session_id, '_workcity_user_2', true );
        if ( $user_id !== $u1 && $user_id !== $u2 && ! current_user_can( 'manage_woocommerce' ) ) {
            return new WP_Error( 'forbidden', 'You cannot view this chat.', [ 'status' => 403 ] );
        }
        $messages = Workcity_Chat_CPT::fetch_messages( $session_id, $since );
        return new WP_REST_Response( [ 'messages' => $messages ], 200 );
    }
}
