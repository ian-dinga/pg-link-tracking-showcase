<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ── Handle CSV download requests ──────────────────────────────────────────────
add_action( 'admin_init', function() {
    if ( ! isset( $_GET['pglt_export'] ) ) return;
    if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Not allowed.' );
    check_admin_referer( 'pglt_export' );

    $type = sanitize_key( $_GET['pglt_export'] );

    switch ( $type ) {
        case 'affiliates':
            $rows    = pglt_get_all_affiliates();
            $headers = [ 'ID', 'Name', 'Email', 'Phone', 'Slug', 'URL', 'Created At' ];
            $file    = 'pg-affiliates';
            break;

        case 'partners':
            $rows    = pglt_get_all_partners();
            $headers = [ 'ID', 'Name', 'Slug', 'URL', 'Created At' ];
            $file    = 'pg-partners';
            break;

        case 'internal':
            $rows    = pglt_get_all_internal_links();
            $headers = [ 'ID', 'Name', 'Type', 'Slug', 'URL', 'Created At' ];
            $file    = 'pg-internal-links';
            break;

        default:
            wp_die( 'Unknown export type.' );
    }

    $filename = $file . '-' . date( 'Y-m-d' ) . '.csv';

    header( 'Content-Type: text/csv; charset=UTF-8' );
    header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
    header( 'Pragma: no-cache' );
    header( 'Expires: 0' );

    $out = fopen( 'php://output', 'w' );
    fprintf( $out, chr(0xEF) . chr(0xBB) . chr(0xBF) ); // UTF-8 BOM for Excel
    fputcsv( $out, $headers );

    foreach ( $rows as $row ) {
        switch ( $type ) {
            case 'affiliates':
                fputcsv( $out, [
                    $row->id,
                    $row->name,
                    $row->email ?? '',
                    $row->phone ?? '',
                    $row->slug,
                    $row->url,
                    $row->created_at,
                ] );
                break;

            case 'partners':
                fputcsv( $out, [
                    $row->id,
                    $row->name,
                    $row->slug,
                    $row->url,
                    $row->created_at,
                ] );
                break;

            case 'internal':
                fputcsv( $out, [
                    $row->id,
                    $row->name,
                    $row->type,
                    $row->slug,
                    $row->url,
                    $row->created_at,
                ] );
                break;
        }
    }

    fclose( $out );
    exit;
} );

// ── Export page ───────────────────────────────────────────────────────────────
function pglt_export_page() {
    $nonce = wp_create_nonce( 'pglt_export' );

    $counts = [
        'affiliates' => count( pglt_get_all_affiliates() ),
        'partners'   => count( pglt_get_all_partners() ),
        'internal'   => count( pglt_get_all_internal_links() ),
    ];
    ?>
    <div class="wrap pglt-wrap">
        <h1>Export Data</h1>
        <p>Download a CSV backup of each table. Open in Excel or Google Sheets. To restore, use the Import CSV page.</p>

        <table class="widefat" style="max-width:600px;margin-top:20px;">
            <thead>
                <tr>
                    <th>Table</th>
                    <th>Records</th>
                    <th>Download</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Affiliates</strong></td>
                    <td><?php echo esc_html( $counts['affiliates'] ); ?></td>
                    <td>
                        <a class="button button-primary"
                           href="<?php echo esc_url( admin_url( 'admin.php?page=pglt-affiliates&pglt_export=affiliates&_wpnonce=' . $nonce ) ); ?>">
                            Download CSV
                        </a>
                    </td>
                </tr>
                <tr>
                    <td><strong>Partners</strong></td>
                    <td><?php echo esc_html( $counts['partners'] ); ?></td>
                    <td>
                        <a class="button button-primary"
                           href="<?php echo esc_url( admin_url( 'admin.php?page=pglt-affiliates&pglt_export=partners&_wpnonce=' . $nonce ) ); ?>">
                            Download CSV
                        </a>
                    </td>
                </tr>
                <tr>
                    <td><strong>Internal Links</strong></td>
                    <td><?php echo esc_html( $counts['internal'] ); ?></td>
                    <td>
                        <a class="button button-primary"
                           href="<?php echo esc_url( admin_url( 'admin.php?page=pglt-affiliates&pglt_export=internal&_wpnonce=' . $nonce ) ); ?>">
                            Download CSV
                        </a>
                    </td>
                </tr>
            </tbody>
        </table>

        <p style="margin-top:24px;color:#555;">
            <strong>Tip:</strong> Download all three before any database maintenance. The CSV format matches the Import CSV page so you can restore records easily if anything gets wiped.
        </p>
    </div>
    <?php
}
