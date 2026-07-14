<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ── Handle form submissions ───────────────────────────────────────────────────
add_action( 'admin_init', function() {
    if ( ! current_user_can( 'manage_options' ) ) return;

    // Add affiliate
    if ( isset( $_POST['pglt_action'] ) && $_POST['pglt_action'] === 'add_affiliate' ) {
        check_admin_referer( 'pglt_add_affiliate' );
        $result = pglt_create_affiliate( $_POST );
        if ( is_wp_error( $result ) ) {
            set_transient( 'pglt_error', $result->get_error_message(), 30 );
            wp_redirect( admin_url( 'admin.php?page=pglt-add-affiliate' ) );
        } else {
            set_transient( 'pglt_success', 'Affiliate added successfully.', 30 );
            wp_redirect( admin_url( 'admin.php?page=pglt-affiliates' ) );
        }
        exit;
    }

    // Edit affiliate
    if ( isset( $_POST['pglt_action'] ) && $_POST['pglt_action'] === 'edit_affiliate' ) {
        check_admin_referer( 'pglt_edit_affiliate' );
        $result = pglt_update_affiliate( intval( $_POST['affiliate_id'] ), $_POST );
        if ( is_wp_error( $result ) ) {
            set_transient( 'pglt_error', $result->get_error_message(), 30 );
        } else {
            set_transient( 'pglt_success', 'Affiliate updated.', 30 );
        }
        wp_redirect( admin_url( 'admin.php?page=pglt-affiliates' ) );
        exit;
    }

    // Delete affiliate
    if ( isset( $_GET['pglt_delete_affiliate'] ) ) {
        check_admin_referer( 'pglt_delete_' . $_GET['pglt_delete_affiliate'] );
        pglt_delete_affiliate( intval( $_GET['pglt_delete_affiliate'] ) );
        set_transient( 'pglt_success', 'Affiliate deleted.', 30 );
        wp_redirect( admin_url( 'admin.php?page=pglt-affiliates' ) );
        exit;
    }
} );

// ── Affiliates list page ──────────────────────────────────────────────────────
function pglt_affiliates_page() {
    $affiliates = pglt_get_all_affiliates();
    $total      = count( $affiliates );
    $missing    = count( array_filter( $affiliates, fn($a) => empty($a->email) && empty($a->phone) ) );
    ?>
    <div class="wrap pglt-wrap">
        <h1 class="wp-heading-inline">Affiliates</h1>
        <a href="<?= admin_url('admin.php?page=pglt-add-affiliate') ?>" class="page-title-action">Add New</a>
        <a href="<?= admin_url('admin.php?page=pglt-import') ?>" class="page-title-action">Import CSV</a>
        <hr class="wp-header-end">

        <?php pglt_notices(); ?>

        <div style="display:flex;gap:16px;margin:16px 0 24px;flex-wrap:wrap;">
            <div style="background:#fff;border:1px solid #e0e0e0;border-radius:8px;padding:16px 24px;min-width:140px;">
                <div style="font-size:28px;font-weight:700"><?= $total ?></div>
                <div style="font-size:12px;color:#666">Total Affiliates</div>
            </div>
            <?php if ( $missing > 0 ) : ?>
            <div style="background:#fff;border:1px solid #e0e0e0;border-radius:8px;padding:16px 24px;min-width:140px;">
                <div style="font-size:28px;font-weight:700;color:#8a1010"><?= $missing ?></div>
                <div style="font-size:12px;color:#666">Missing Contact Info</div>
            </div>
            <?php endif; ?>
        </div>

        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Affiliate URL</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th style="width:110px">Status</th>
                    <th style="width:150px">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ( empty( $affiliates ) ) : ?>
                <tr><td colspan="6" style="text-align:center;padding:24px;color:#888">No affiliates yet. <a href="<?= admin_url('admin.php?page=pglt-add-affiliate') ?>">Add your first one →</a></td></tr>
            <?php else : ?>
                <?php foreach ( $affiliates as $a ) :
                    $edit_url   = admin_url( 'admin.php?page=pglt-add-affiliate&edit=' . $a->id );
                    $delete_url = wp_nonce_url( admin_url( 'admin.php?page=pglt-affiliates&pglt_delete_affiliate=' . $a->id ), 'pglt_delete_' . $a->id );
                ?>
                <tr>
                    <td><strong><?= esc_html( $a->name ) ?></strong></td>
                    <td><a href="<?= esc_url( $a->url ) ?>" target="_blank" style="font-family:monospace;font-size:12px"><?= esc_html( $a->url ) ?></a></td>
                    <td><?= $a->email ? esc_html( $a->email ) : '—' ?></td>
                    <td><?= $a->phone ? esc_html( $a->phone ) : '—' ?></td>
                    <td>
                        <?php if ( empty( $a->email ) && empty( $a->phone ) ) : ?>
                            <span class="pglt-badge-warn">⚠ Missing</span>
                        <?php else : ?>
                            <span class="pglt-badge-ok">✓ Complete</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="<?= esc_url( $edit_url ) ?>">Edit</a> |
                        <a href="<?= esc_url( $delete_url ) ?>" style="color:#b32d2e" onclick="return confirm('Delete <?= esc_js( $a->name ) ?>?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}

// ── Add / Edit affiliate page ─────────────────────────────────────────────────
function pglt_add_affiliate_page() {
    $edit_id   = isset( $_GET['edit'] ) ? intval( $_GET['edit'] ) : 0;
    $affiliate = $edit_id ? pglt_get_affiliate_by_id( $edit_id ) : null;
    $base_url  = home_url( '/contact/' );
    ?>
    <div class="wrap pglt-wrap">
        <h1><?= $affiliate ? 'Edit Affiliate' : 'Add New Affiliate' ?></h1>
        <?php pglt_notices(); ?>

        <div class="pglt-card">
            <form method="post">
                <?php wp_nonce_field( $affiliate ? 'pglt_edit_affiliate' : 'pglt_add_affiliate' ); ?>
                <input type="hidden" name="pglt_action" value="<?= $affiliate ? 'edit_affiliate' : 'add_affiliate' ?>">
                <?php if ( $affiliate ) : ?>
                    <input type="hidden" name="affiliate_id" value="<?= $affiliate->id ?>">
                <?php endif; ?>

                <div class="form-row">
                    <label>Full Name <span style="color:red">*</span></label>
                    <input type="text" name="name" value="<?= esc_attr( $affiliate->name ?? '' ) ?>" required id="pglt-name">
                    <div class="pglt-url-preview" id="pglt-preview"></div>
                </div>

                <div class="form-row">
                    <label>Email</label>
                    <input type="text" name="email" value="<?= esc_attr( $affiliate->email ?? '' ) ?>">
                </div>

                <div class="form-row">
                    <label>Phone</label>
                    <input type="text" name="phone" value="<?= esc_attr( $affiliate->phone ?? '' ) ?>">
                </div>

                <div class="form-row">
                    <label>Custom URL</label>
                    <input type="url" name="url" value="<?= esc_attr( $affiliate->url ?? '' ) ?>" placeholder="<?= esc_attr( $base_url ) ?>">
                    <div class="hint">Leave blank to auto-generate from name. Only edit if you need a shorter URL.</div>
                </div>

                <?php submit_button( $affiliate ? 'Update Affiliate' : 'Add Affiliate' ); ?>
            </form>
        </div>
    </div>

    <script>
    (function() {
        var nameEl  = document.getElementById('pglt-name');
        var preview = document.getElementById('pglt-preview');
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
