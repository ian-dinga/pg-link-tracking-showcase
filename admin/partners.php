<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ── Handle form submissions ───────────────────────────────────────────────────
add_action( 'admin_init', function() {
    if ( ! current_user_can( 'manage_options' ) ) return;

    // Add partner
    if ( isset( $_POST['pglt_action'] ) && $_POST['pglt_action'] === 'add_partner' ) {
        check_admin_referer( 'pglt_add_partner' );
        $result = pglt_create_partner( $_POST );
        if ( is_wp_error( $result ) ) {
            set_transient( 'pglt_error', $result->get_error_message(), 30 );
            wp_redirect( admin_url( 'admin.php?page=pglt-add-partner' ) );
        } else {
            set_transient( 'pglt_success', 'Partner added successfully.', 30 );
            wp_redirect( admin_url( 'admin.php?page=pglt-partners' ) );
        }
        exit;
    }

    // Edit partner
    if ( isset( $_POST['pglt_action'] ) && $_POST['pglt_action'] === 'edit_partner' ) {
        check_admin_referer( 'pglt_edit_partner' );
        $result = pglt_update_partner( intval( $_POST['partner_id'] ), $_POST );
        if ( is_wp_error( $result ) ) {
            set_transient( 'pglt_error', $result->get_error_message(), 30 );
        } else {
            set_transient( 'pglt_success', 'Partner updated.', 30 );
        }
        wp_redirect( admin_url( 'admin.php?page=pglt-partners' ) );
        exit;
    }

    // Delete partner
    if ( isset( $_GET['pglt_delete_partner'] ) ) {
        check_admin_referer( 'pglt_delete_partner_' . $_GET['pglt_delete_partner'] );
        pglt_delete_partner( intval( $_GET['pglt_delete_partner'] ) );
        set_transient( 'pglt_success', 'Partner deleted.', 30 );
        wp_redirect( admin_url( 'admin.php?page=pglt-partners' ) );
        exit;
    }
} );

// ── Partners list page ────────────────────────────────────────────────────────
function pglt_partners_page() {
    $partners = pglt_get_all_partners();
    ?>
    <div class="wrap pglt-wrap">
        <h1 class="wp-heading-inline">Partners</h1>
        <a href="<?= admin_url('admin.php?page=pglt-add-partner') ?>" class="page-title-action">Add New</a>
        <hr class="wp-header-end">

        <?php pglt_notices(); ?>

        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Partner URL</th>
                    <th style="width:120px">Date Added</th>
                    <th style="width:120px">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ( empty( $partners ) ) : ?>
                <tr><td colspan="4" style="text-align:center;padding:24px;color:#888">No partners yet. <a href="<?= admin_url('admin.php?page=pglt-add-partner') ?>">Add your first one →</a></td></tr>
            <?php else : ?>
                <?php foreach ( $partners as $p ) :
                    $edit_url   = admin_url( 'admin.php?page=pglt-add-partner&edit=' . $p->id );
                    $delete_url = wp_nonce_url( admin_url( 'admin.php?page=pglt-partners&pglt_delete_partner=' . $p->id ), 'pglt_delete_partner_' . $p->id );
                ?>
                <tr>
                    <td><strong><?= esc_html( $p->name ) ?></strong></td>
                    <td><a href="<?= esc_url( $p->url ) ?>" target="_blank" style="font-family:monospace;font-size:12px"><?= esc_html( $p->url ) ?></a></td>
                    <td><?= date( 'M j, Y', strtotime( $p->created_at ) ) ?></td>
                    <td>
                        <a href="<?= esc_url( $edit_url ) ?>">Edit</a> |
                        <a href="<?= esc_url( $delete_url ) ?>" style="color:#b32d2e" onclick="return confirm('Delete <?= esc_js( $p->name ) ?>?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}

// ── Add / Edit partner page ───────────────────────────────────────────────────
function pglt_add_partner_page() {
    $edit_id = isset( $_GET['edit'] ) ? intval( $_GET['edit'] ) : 0;
    $partner = $edit_id ? pglt_get_partner_by_id( $edit_id ) : null;
    $base_url = home_url( '/partners/' );
    ?>
    <div class="wrap pglt-wrap">
        <h1><?= $partner ? 'Edit Partner' : 'Add New Partner' ?></h1>
        <?php pglt_notices(); ?>

        <div class="pglt-card">
            <form method="post">
                <?php wp_nonce_field( $partner ? 'pglt_edit_partner' : 'pglt_add_partner' ); ?>
                <input type="hidden" name="pglt_action" value="<?= $partner ? 'edit_partner' : 'add_partner' ?>">
                <?php if ( $partner ) : ?>
                    <input type="hidden" name="partner_id" value="<?= $partner->id ?>">
                <?php endif; ?>

                <div class="form-row">
                    <label>Company Name <span style="color:red">*</span></label>
                    <input type="text" name="name" value="<?= esc_attr( $partner->name ?? '' ) ?>" required id="pglt-partner-name">
                    <div class="pglt-url-preview" id="pglt-partner-preview"></div>
                </div>

                <div class="form-row">
                    <label>Custom URL</label>
                    <input type="url" name="url" value="<?= esc_attr( $partner->url ?? '' ) ?>" placeholder="<?= esc_attr( $base_url ) ?>">
                    <div class="hint">Leave blank to auto-generate from company name.</div>
                </div>

                <?php submit_button( $partner ? 'Update Partner' : 'Add Partner' ); ?>
            </form>
        </div>
    </div>

    <script>
    (function() {
        var nameEl  = document.getElementById('pglt-partner-name');
        var preview = document.getElementById('pglt-partner-preview');
        var base    = '<?= esc_js( $base_url ) ?>';
        function toSlug(str) { return str.toLowerCase().replace(/[^a-z0-9]/g, ''); }
        nameEl.addEventListener('input', function() {
            var slug = toSlug(this.value);
            if (slug) {
                preview.style.display = 'block';
                preview.textContent   = '🔗 ' + base + slug;
            } else {
                preview.style.display = 'none';
            }
        });
    })();
    </script>
    <?php
}
