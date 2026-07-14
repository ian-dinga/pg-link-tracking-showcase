<?php
/**
 * Plugin Name: Platform Golf Link Tracking
 * Description: Manages affiliate and partner URLs with UTM tracking for lead attribution
 * Version:     2.3.0
 * Author:      PlatformGolf
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'PGLT_VERSION',   '2.3.0' );
define( 'PGLT_DIR',       plugin_dir_path( __FILE__ ) );
define( 'PGLT_URL',       plugin_dir_url( __FILE__ ) );

require_once PGLT_DIR . 'includes/database.php';
require_once PGLT_DIR . 'includes/rewrite.php';
require_once PGLT_DIR . 'includes/redirect.php';
require_once PGLT_DIR . 'admin/menu.php';
require_once PGLT_DIR . 'admin/affiliates.php';
require_once PGLT_DIR . 'admin/partners.php';
require_once PGLT_DIR . 'admin/internal-links.php';
require_once PGLT_DIR . 'admin/import.php';
require_once PGLT_DIR . 'admin/export.php';
require_once PGLT_DIR . 'includes/hubspot-form.php';

// ---------------------------------------------------------------------------
// Ambassador referred_by injection
// On ambassador pages, HubSpot cannot auto-populate referred_by from the URL
// because the URL is /ambassador/brad-faxon/ with no query params.
// We inject a JS snippet that waits for HubSpot's form to render and sets
// the referred_by hidden field to the post title (e.g. "Brad Faxon").
// ---------------------------------------------------------------------------
add_action( 'wp_footer', 'pglt_ambassador_referred_by' );

function pglt_ambassador_referred_by() {
    if ( ! is_singular( 'ambassador' ) ) {
        return;
    }

    $referred_by = esc_js( get_the_title() );
    ?>
    <script>
    (function () {
        var REFERRED_BY = '<?php echo $referred_by; ?>';

        function setReferredBy() {
            var inputs = document.querySelectorAll('input[name="referred_by"]');
            if ( ! inputs.length ) return;

            inputs.forEach(function (input) {
                // Set the value
                input.value = REFERRED_BY;

                // Hide the field and its HubSpot wrapper so it's invisible to the user
                var wrapper = input.closest('.hs-form-field, .hs_referred_by, .field');
                if (wrapper) {
                    wrapper.style.display = 'none';
                } else {
                    input.style.display = 'none';
                }
            });
        }

        // Observe for HubSpot's dynamically injected form
        var observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(m) {
                if (m.addedNodes.length) setReferredBy();
            });
        });
        observer.observe(document.body, { childList: true, subtree: true });

        // Also try immediately and after short delays in case form is already present
        setReferredBy();
        setTimeout(setReferredBy, 500);
        setTimeout(setReferredBy, 1500);
    })();
    </script>
    <?php
}

register_activation_hook( __FILE__, 'pglt_activate' );
function pglt_activate() {
    pglt_create_tables();
    pglt_register_rewrite_rules();
    flush_rewrite_rules();
}

// Run table creation on every load so new tables are created even on plugin updates
add_action( 'plugins_loaded', 'pglt_maybe_create_tables' );
function pglt_maybe_create_tables() {
    if ( get_option( 'pglt_db_version' ) !== PGLT_VERSION ) {
        pglt_create_tables();
        update_option( 'pglt_db_version', PGLT_VERSION );
    }
}

register_deactivation_hook( __FILE__, function() {
    flush_rewrite_rules();
});
