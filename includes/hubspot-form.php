<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ── HubSpot form constants ────────────────────────────────────────────────────
// Replace with your own HubSpot portal ID and form GUIDs (Marketing > Forms in HubSpot).
define( 'PGLT_HS_PORTAL',          'YOUR_HUBSPOT_PORTAL_ID' );
define( 'PGLT_HS_FORM_CONTACT',    'YOUR_HUBSPOT_CONTACT_FORM_GUID' );
define( 'PGLT_HS_FORM_AMBASSADOR', 'YOUR_HUBSPOT_AMBASSADOR_FORM_GUID' );

// ── Shortcodes ────────────────────────────────────────────────────────────────
// Usage: [pglt_hubspot_form form="contact"]
//        [pglt_hubspot_form form="ambassador"]

global $pglt_form_queue;
$pglt_form_queue = [];

add_shortcode( 'pglt_hubspot_form', function( $atts ) {
    global $pglt_form_queue;

    $atts = shortcode_atts( [ 'form' => 'contact' ], $atts );
    $form = $atts['form'];
    $uid  = 'pglt-hs-form-' . $form;

    $pglt_form_queue[ $uid ] = $form;

    return '<div id="' . esc_attr( $uid ) . '"></div>';
} );

// Output scripts in wp_footer — no enqueue timing issues
add_action( 'wp_footer', function() {
    global $pglt_form_queue;
    if ( empty( $pglt_form_queue ) ) return;

    foreach ( $pglt_form_queue as $uid => $form ) {
        $form_id = ( $form === 'ambassador' ) ? PGLT_HS_FORM_AMBASSADOR : PGLT_HS_FORM_CONTACT;

        $config = wp_json_encode( [
            'portalId' => PGLT_HS_PORTAL,
            'formId'   => $form_id,
            'targetId' => $uid,
        ] );

        echo "\n<!-- Platform Golf HubSpot Form: {$form} -->\n";
        ?>
        <script src="https://js.hsforms.net/forms/embed/v2.js"></script>
        <script>
        (function() {
            var cfg = <?php echo $config; ?>;
            function tryCreate() {
                if (typeof hbspt === 'undefined') { setTimeout(tryCreate, 100); return; }
                hbspt.forms.create({
                    region:   'na1',
                    portalId: cfg.portalId,
                    formId:   cfg.formId,
                    target:   '#' + cfg.targetId,
                });
            }
            tryCreate();
        })();
        </script>
        <?php
    }
}, 99 );
