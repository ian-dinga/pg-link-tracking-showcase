<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ── Affiliate / Internal Link Redirect ───────────────────────────────────────
add_action( 'template_redirect', function() {
    $slug = get_query_var( 'pglt_affiliate' );
    if ( ! $slug ) return;

    // Check affiliates first
    $affiliate = pglt_get_affiliate_by_slug( $slug );
    if ( $affiliate ) {
        wp_redirect( home_url( '/contact/?referred_by=' . urlencode( $affiliate->name ) ), 302 );
        exit;
    }

    // Fall through to internal links (newsletter, event, employee)
    $internal = pglt_get_internal_link_by_slug( $slug );
    if ( $internal ) {
        wp_redirect( home_url( '/contact/?referred_by=' . urlencode( $internal->name ) ), 302 );
        exit;
    }

    global $wp_query;
    $wp_query->set_404();
    status_header( 404 );
} );

// ── Partner Redirect ──────────────────────────────────────────────────────────
add_action( 'template_redirect', function() {
    $slug = get_query_var( 'pglt_partner' );
    if ( ! $slug ) return;

    $partner = pglt_get_partner_by_slug( $slug );

    if ( ! $partner ) {
        global $wp_query;
        $wp_query->set_404();
        status_header( 404 );
        return;
    }

    // Set session cookie for partner attribution
    setcookie( 'referred_by', sanitize_text_field( $partner->name ), [
        'expires'  => 0,
        'path'     => '/',
        'secure'   => is_ssl(),
        'httponly' => false,
        'samesite' => 'Lax',
    ] );

    wp_redirect( home_url( '/' ), 302 );
    exit;
} );
