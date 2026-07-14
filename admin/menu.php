<?php
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_menu', function() {

    // Parent menu
    add_menu_page(
        'Link Tracking',
        'Link Tracking',
        'manage_options',
        'pglt-affiliates',
        'pglt_affiliates_page',
        'dashicons-admin-links',
        25
    );

    // Affiliates submenu
    add_submenu_page(
        'pglt-affiliates',
        'Affiliates',
        'Affiliates',
        'manage_options',
        'pglt-affiliates',
        'pglt_affiliates_page'
    );

    // Add New Affiliate
    add_submenu_page(
        'pglt-affiliates',
        'Add Affiliate',
        'Add New Affiliate',
        'manage_options',
        'pglt-add-affiliate',
        'pglt_add_affiliate_page'
    );

    // Partners submenu
    add_submenu_page(
        'pglt-affiliates',
        'Partners',
        'Partners',
        'manage_options',
        'pglt-partners',
        'pglt_partners_page'
    );

    // Add New Partner
    add_submenu_page(
        'pglt-affiliates',
        'Add Partner',
        'Add New Partner',
        'manage_options',
        'pglt-add-partner',
        'pglt_add_partner_page'
    );

    // Internal Links submenu
    add_submenu_page(
        'pglt-affiliates',
        'Internal Links',
        'Internal Links',
        'manage_options',
        'pglt-internal-links',
        'pglt_internal_links_page'
    );

    // Add New Internal Link
    add_submenu_page(
        'pglt-affiliates',
        'Add Internal Link',
        'Add New Internal Link',
        'manage_options',
        'pglt-add-internal-link',
        'pglt_add_internal_link_page'
    );

    // Import
    add_submenu_page(
        'pglt-affiliates',
        'Import Affiliates',
        'Import CSV',
        'manage_options',
        'pglt-import',
        'pglt_import_page'
    );

    // Export
    add_submenu_page(
        'pglt-affiliates',
        'Export Data',
        'Export CSV',
        'manage_options',
        'pglt-export',
        'pglt_export_page'
    );

} );

// ── Shared admin styles ───────────────────────────────────────────────────────
add_action( 'admin_enqueue_scripts', function( $hook ) {
    if ( strpos( $hook, 'pglt' ) === false ) return;
    wp_add_inline_style( 'wp-admin', '
        .pglt-wrap { max-width: 1100px; }
        .pglt-card { background:#fff; border:1px solid #e0e0e0; border-radius:8px; padding:24px 28px; max-width:640px; margin-top:16px; }
        .pglt-card .form-row { margin-bottom:16px; }
        .pglt-card label { display:block; font-weight:600; margin-bottom:4px; }
        .pglt-card input[type=text],
        .pglt-card input[type=email],
        .pglt-card input[type=url] { width:100%; }
        .pglt-card .hint { font-size:12px; color:#777; margin-top:3px; }
        .pglt-badge-ok  { color:#0a6b35; font-weight:600; }
        .pglt-badge-warn { color:#8a1010; font-weight:600; }
        .pglt-url-preview { font-family:monospace; font-size:12px; background:#f0f4ff; border:1px solid #c5d0f0; border-radius:4px; padding:5px 10px; margin-top:5px; display:none; }
    ' );
} );

// ── Helper: show transient notices ────────────────────────────────────────────
function pglt_notices() {
    if ( $msg = get_transient( 'pglt_success' ) ) {
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
        delete_transient( 'pglt_success' );
    }
    if ( $msg = get_transient( 'pglt_error' ) ) {
        echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
        delete_transient( 'pglt_error' );
    }
}
