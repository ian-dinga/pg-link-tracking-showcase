<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$pglt_internal_types = [
    'campaign' => 'Campaign',
    'employee' => 'Employee',
];

// ── Handle form submissions ───────────────────────────────────────────────────
add_action( 'admin_init', function() {
    if ( ! current_user_can( 'manage_options' ) ) return;

    // Add
    if ( isset( $_POST['pglt_action'] ) && $_POST['pglt_action'] === 'add_internal_link' ) {
        check_admin_referer( 'pglt_add_internal_link' );
        $result = pglt_create_internal_link( $_POST );
        if ( is_wp_error( $result ) ) {
            set_transient( 'pglt_error', $result->get_error_message(), 30 );
            wp_redirect( admin_url( 'admin.php?page=pglt-add-internal-link' ) );
        } else {
            set_transient( 'pglt_success', 'Internal link added successfully.', 30 );
            wp_redirect( admin_url( 'admin.php?page=pglt-internal-links' ) );
        }
        exit;
    }

    // Edit
    if ( isset( $_POST['pglt_action'] ) && $_POST['pglt_action'] === 'edit_internal_link' ) {
        check_admin_referer( 'pglt_edit_internal_link' );
        $result = pglt_update_internal_link( intval( $_POST['internal_link_id'] ), $_POST );
        if ( is_wp_error( $result ) ) {
            set_transient( 'pglt_error', $result->get_error_message(), 30 );
        } else {
            set_transient( 'pglt_success', 'Internal link updated.', 30 );
        }
        wp_redirect( admin_url( 'admin.php?page=pglt-internal-links' ) );
        exit;
    }

    // Delete
    if ( isset( $_GET['pglt_delete_internal'] ) ) {
        check_admin_referer( 'pglt_delete_internal_' . $_GET['pglt_delete_internal'] );
        pglt_delete_internal_link( intval( $_GET['pglt_delete_internal'] ) );
        set_transient( 'pglt_success', 'Link deleted.', 30 );
        wp_redirect( admin_url( 'admin.php?page=pglt-internal-links' ) );
        exit;
    }
} );

// ── Internal links list page ──────────────────────────────────────────────────
function pglt_internal_links_page() {
    global $pglt_internal_types;
    $links = pglt_get_all_internal_links();
    $total = count( $links );

    $counts = [ 'campaign' => 0, 'employee' => 0 ];
    foreach ( $links as $l ) {
        if ( isset( $counts[ $l->type ] ) ) $counts[ $l->type ]++;
    }
    ?>
    <div class="wrap pglt-wrap">
        <h1 class="wp-heading-inline">Internal Links</h1>
        <a href="<?= admin_url('admin.php?page=pglt-add-internal-link') ?>" class="page-title-action">Add New</a>
        <hr class="wp-header-end">

        <?php pglt_notices(); ?>

        <div style="display:flex;gap:16px;margin:16px 0 24px;flex-wrap:wrap;">
            <div style="background:#fff;border:1px solid #e0e0e0;border-radius:8px;padding:16px 24px;min-width:120px;">
                <div style="font-size:28px;font-weight:700"><?= $total ?></div>
                <div style="font-size:12px;color:#666">Total Links</div>
            </div>
            <?php foreach ( $pglt_internal_types as $key => $label ) : ?>
            <div style="background:#fff;border:1px solid #e0e0e0;border-radius:8px;padding:16px 24px;min-width:120px;">
                <div style="font-size:28px;font-weight:700"><?= $counts[ $key ] ?></div>
                <div style="font-size:12px;color:#666"><?= $label ?>s</div>
            </div>
            <?php endforeach; ?>
        </div>

        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Name</th>
                    <th style="width:120px">Type</th>
                    <th>Link URL</th>
                    <th style="width:150px">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ( empty( $links ) ) : ?>
                <tr><td colspan="4" style="text-align:center;padding:24px;color:#888">No internal links yet. <a href="<?= admin_url('admin.php?page=pglt-add-internal-link') ?>">Add your first one →</a></td></tr>
            <?php else : ?>
                <?php foreach ( $links as $l ) :
                    $type_label = $pglt_internal_types[ $l->type ] ?? ucfirst( $l->type );
                    $edit_url   = admin_url( 'admin.php?page=pglt-add-internal-link&edit=' . $l->id );
                    $delete_url = wp_nonce_url( admin_url( 'admin.php?page=pglt-internal-links&pglt_delete_internal=' . $l->id ), 'pglt_delete_internal_' . $l->id );

                    $badge_colors = [
                        'campaign' => '#1d6b99',
                        'employee' => '#1d6b3b',
                    ];
                    $badge_color = $badge_colors[ $l->type ] ?? '#555';
                ?>
                <tr>
                    <td><strong><?= esc_html( $l->name ) ?></strong></td>
                    <td>
                        <span style="background:<?= $badge_color ?>;color:#fff;border-radius:4px;padding:2px 8px;font-size:11px;font-weight:600;">
                            <?= esc_html( $type_label ) ?>
                        </span>
                    </td>
                    <td><a href="<?= esc_url( $l->url ) ?>" target="_blank" style="font-family:monospace;font-size:12px"><?= esc_html( $l->url ) ?></a></td>
                    <td>
                        <a href="<?= esc_url( $edit_url ) ?>">Edit</a> |
                        <a href="<?= esc_url( $delete_url ) ?>" style="color:#b32d2e" onclick="return confirm('Delete <?= esc_js( $l->name ) ?>?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}

// ── Add / Edit page ───────────────────────────────────────────────────────────
function pglt_add_internal_link_page() {
    global $pglt_internal_types;
    $edit_id  = isset( $_GET['edit'] ) ? intval( $_GET['edit'] ) : 0;
    $link     = $edit_id ? pglt_get_internal_link_by_id( $edit_id ) : null;
    $base_url = home_url( '/contact/' );
    ?>
    <div class="wrap pglt-wrap">
        <h1><?= $link ? 'Edit Internal Link' : 'Add New Internal Link' ?></h1>
        <?php pglt_notices(); ?>

        <div class="pglt-card">
            <form method="post">
                <?php wp_nonce_field( $link ? 'pglt_edit_internal_link' : 'pglt_add_internal_link' ); ?>
                <input type="hidden" name="pglt_action" value="<?= $link ? 'edit_internal_link' : 'add_internal_link' ?>">
                <?php if ( $link ) : ?>
                    <input type="hidden" name="internal_link_id" value="<?= $link->id ?>">
                <?php endif; ?>

                <div class="form-row">
                    <label>Type <span style="color:red">*</span></label>
                    <select name="type" id="pglt-type">
                        <?php foreach ( $pglt_internal_types as $key => $label ) : ?>
                            <option value="<?= $key ?>" <?= selected( $link->type ?? 'newsletter', $key, false ) ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <label>Name <span style="color:red">*</span></label>
                    <input type="text" name="name" value="<?= esc_attr( $link->name ?? '' ) ?>" required id="pglt-name"
                           placeholder="e.g. Spring Newsletter, Golf Expo 2025, John Smith">
                    <div class="pglt-url-preview" id="pglt-preview"></div>
                    <div class="hint">This name will appear as the <code>referred_by</code> value in HubSpot.</div>
                </div>

                <div class="form-row">
                    <label>Custom URL</label>
                    <input type="url" name="url" value="<?= esc_attr( $link->url ?? '' ) ?>" placeholder="<?= esc_attr( $base_url ) ?>">
                    <div class="hint">Leave blank to auto-generate from name. Edit only if you need a specific slug (e.g. <code><?= esc_html( $base_url ) ?>newsletter</code>).</div>
                </div>

                <?php submit_button( $link ? 'Update Link' : 'Add Link' ); ?>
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
        <?php if ( $link ) : ?>
        // Show preview for existing URL on load
        var existing = '<?= esc_js( $link->url ) ?>';
        if (existing) { preview.style.display = 'block'; preview.textContent = '🔗 ' + existing; }
        <?php endif; ?>
    })();
    </script>
    <?php
}
