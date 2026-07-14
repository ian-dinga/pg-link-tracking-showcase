<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ── Handle CSV import ─────────────────────────────────────────────────────────
add_action( 'admin_init', function() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    if ( ! isset( $_POST['pglt_action'] ) || $_POST['pglt_action'] !== 'import_csv' ) return;

    check_admin_referer( 'pglt_import_csv' );

    if ( empty( $_FILES['csv_file']['tmp_name'] ) ) {
        set_transient( 'pglt_error', 'Please select a CSV file to upload.', 30 );
        wp_redirect( admin_url( 'admin.php?page=pglt-import' ) );
        exit;
    }

    $file    = $_FILES['csv_file']['tmp_name'];
    $handle  = fopen( $file, 'r' );

    if ( ! $handle ) {
        set_transient( 'pglt_error', 'Could not read the CSV file.', 30 );
        wp_redirect( admin_url( 'admin.php?page=pglt-import' ) );
        exit;
    }

    $headers  = array_map( 'strtolower', array_map( 'trim', fgetcsv( $handle ) ) );
    $created  = 0;
    $skipped  = 0;
    $errors   = [];
    $warnings = [];
    $row_num  = 1;

    // Map column headers flexibly
    $col_name  = pglt_find_col( $headers, ['full name', 'name', 'full_name'] );
    $col_email = pglt_find_col( $headers, ['email', 'email address'] );
    $col_phone = pglt_find_col( $headers, ['phone', 'phone number', 'phone_number'] );
    $col_url   = pglt_find_col( $headers, ['url', 'link', 'affiliate url', 'affiliate_url'] );

    if ( $col_name === false ) {
        set_transient( 'pglt_error', 'CSV must have a "Full Name" column.', 30 );
        wp_redirect( admin_url( 'admin.php?page=pglt-import' ) );
        fclose( $handle );
        exit;
    }

    while ( ( $row = fgetcsv( $handle ) ) !== false ) {
        $row_num++;
        if ( empty( array_filter( $row ) ) ) continue; // skip blank rows

        $data = [
            'name'  => trim( $row[ $col_name ] ?? '' ),
            'email' => $col_email !== false ? trim( $row[ $col_email ] ?? '' ) : '',
            'phone' => $col_phone !== false ? trim( $row[ $col_phone ] ?? '' ) : '',
            'url'   => $col_url   !== false ? trim( $row[ $col_url ]   ?? '' ) : '',
        ];

        if ( empty( $data['name'] ) ) {
            $errors[] = "Row {$row_num}: Skipped — no name provided.";
            $skipped++;
            continue;
        }

        // Warn if no contact info
        if ( empty( $data['email'] ) && empty( $data['phone'] ) ) {
            $warnings[] = "Row {$row_num}: {$data['name']} — no email or phone. Added but flagged.";
        }

        $result = pglt_create_affiliate( $data );

        if ( is_wp_error( $result ) ) {
            $errors[] = "Row {$row_num}: {$data['name']} — " . $result->get_error_message();
            $skipped++;
        } else {
            $created++;
        }
    }

    fclose( $handle );

    // Build summary message
    $summary = "{$created} affiliate(s) imported successfully.";
    if ( $skipped ) $summary .= " {$skipped} skipped.";
    set_transient( 'pglt_success', $summary, 60 );

    if ( $errors || $warnings ) {
        $all = array_merge( $warnings, $errors );
        set_transient( 'pglt_import_notes', $all, 60 );
    }

    wp_redirect( admin_url( 'admin.php?page=pglt-import&imported=1' ) );
    exit;
} );

// ── Helper: find column index by possible names ───────────────────────────────
function pglt_find_col( $headers, $options ) {
    foreach ( $options as $opt ) {
        $idx = array_search( $opt, $headers );
        if ( $idx !== false ) return $idx;
    }
    return false;
}

// ── Import page UI ────────────────────────────────────────────────────────────
function pglt_import_page() {
    $notes = get_transient( 'pglt_import_notes' );
    delete_transient( 'pglt_import_notes' );
    ?>
    <div class="wrap pglt-wrap">
        <h1>Import Affiliates from CSV</h1>
        <?php pglt_notices(); ?>

        <?php if ( $notes ) : ?>
        <div class="notice notice-warning is-dismissible">
            <p><strong>Import Notes:</strong></p>
            <ul style="list-style:disc;margin-left:20px">
                <?php foreach ( $notes as $note ) : ?>
                    <li><?= esc_html( $note ) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <div class="pglt-card" style="max-width:700px">

            <p>Upload a CSV file with your affiliates. The file must have the following columns:</p>
            <table class="widefat" style="margin-bottom:20px">
                <thead>
                    <tr>
                        <th>Column Name</th>
                        <th>Required?</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td><code>Full Name</code></td><td>✅ Required</td><td>Used to auto-generate slug</td></tr>
                    <tr><td><code>Email</code></td><td>Optional</td><td>Used for duplicate detection</td></tr>
                    <tr><td><code>Phone</code></td><td>Optional</td><td>Used for duplicate detection</td></tr>
                    <tr><td><code>URL</code></td><td>Optional</td><td>Only needed for custom shortened URLs. Leave blank to auto-generate.</td></tr>
                </tbody>
            </table>

            <p style="color:#666;font-size:13px">
                💡 <strong>Tip:</strong> In Google Sheets go to <strong>File → Download → Comma Separated Values (.csv)</strong> to export your sheet.
            </p>

            <hr>

            <form method="post" enctype="multipart/form-data">
                <?php wp_nonce_field( 'pglt_import_csv' ); ?>
                <input type="hidden" name="pglt_action" value="import_csv">

                <div class="form-row">
                    <label>Select CSV File</label>
                    <input type="file" name="csv_file" accept=".csv" required>
                </div>

                <?php submit_button( 'Import Affiliates' ); ?>
            </form>
        </div>
    </div>
    <?php
}
