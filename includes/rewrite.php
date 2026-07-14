<?php
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'init', 'pglt_register_rewrite_rules' );
function pglt_register_rewrite_rules() {
    // Affiliate vanity URLs: /contact/{slug}
    add_rewrite_rule(
        '^contact/([^/]+)/?$',
        'index.php?pagename=contact&pglt_affiliate=$matches[1]',
        'top'
    );
    add_rewrite_tag( '%pglt_affiliate%', '([^&]+)' );

    // Partner URLs: /partners/{slug}
    add_rewrite_rule(
        '^partners/([^/]+)/?$',
        'index.php?pglt_partner=$matches[1]',
        'top'
    );
    add_rewrite_tag( '%pglt_partner%', '([^&]+)' );
}
