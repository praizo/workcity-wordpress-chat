# Workcity WordPress Chat

A simple, role‑aware chat system for WooCommerce stores. Includes:
- Custom Post Types: `workcity_chat_session` and `workcity_chat_message`
- Shortcode: `[workcity_chat product_id="123"]`
- REST endpoints: `POST/GET /wp-json/workcity/v1/messages`
- AJAX endpoints for real-time polling/sending
- Admin Dashboard page: **Workcity Chat** → respond to customer messages
- Read/unread timestamps (basic), product context saved on sessions

## Quick Start
1. Zip and install this folder as a plugin, or copy to `wp-content/plugins/workcity-wordpress-chat`.
2. Activate **Workcity WordPress Chat**.
3. (Optional) Create users with roles **support_agent**, **designer**, or rely on **shop_manager** as agents.
4. Embed on any page: `[workcity_chat product_id="123"]`.
5. Go to **Workcity Chat** in wp-admin to view sessions and reply.


## Security
- Logged-in users only. Nonces checked for AJAX.
- Permission checks ensure only participants (or managers) can read a session.

## Notes
This is intentionally minimal but clean and extensible. You can add typing indicators, uploads, notifications, and better read receipts later.
