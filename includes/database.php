<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ── Table names ───────────────────────────────────────────────────────────────
function pglt_affiliates_table() {
    global $wpdb;
    return $wpdb->prefix . 'pg_affiliates';
}

function pglt_partners_table() {
    global $wpdb;
    return $wpdb->prefix . 'pg_partners';
}

function pglt_internal_links_table() {
    global $wpdb;
    return $wpdb->prefix . 'pg_internal_links';
}

// ── Create tables ─────────────────────────────────────────────────────────────
function pglt_create_tables() {
    global $wpdb;
    $charset = $wpdb->get_charset_collate();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    // Affiliates table
    $affiliates = pglt_affiliates_table();
    dbDelta( "CREATE TABLE IF NOT EXISTS {$affiliates} (
        id         INT(11)      NOT NULL AUTO_INCREMENT,
        name       VARCHAR(150) NOT NULL,
        email      VARCHAR(200)          DEFAULT NULL,
        phone      VARCHAR(50)           DEFAULT NULL,
        slug       VARCHAR(100) NOT NULL,
        url        VARCHAR(500) NOT NULL,
        created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY slug (slug)
    ) {$charset};" );

    // Partners table
    $partners = pglt_partners_table();
    dbDelta( "CREATE TABLE IF NOT EXISTS {$partners} (
        id         INT(11)      NOT NULL AUTO_INCREMENT,
        name       VARCHAR(150) NOT NULL,
        slug       VARCHAR(100) NOT NULL,
        url        VARCHAR(500) NOT NULL,
        created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY slug (slug)
    ) {$charset};" );

    // Internal links table (newsletter, event, employee)
    $internal = pglt_internal_links_table();
    dbDelta( "CREATE TABLE IF NOT EXISTS {$internal} (
        id         INT(11)      NOT NULL AUTO_INCREMENT,
        name       VARCHAR(150) NOT NULL,
        type       VARCHAR(50)  NOT NULL DEFAULT 'campaign',
        slug       VARCHAR(100) NOT NULL,
        url        VARCHAR(500) NOT NULL,
        created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY slug (slug)
    ) {$charset};" );
}

// ── Slug generation ───────────────────────────────────────────────────────────

/**
 * Generate a slug from a name.
 * "Ian Dinga" → "iandinga"
 */
function pglt_slug_from_name( $name ) {
    return strtolower( preg_replace( '/[^a-zA-Z0-9]/', '', $name ) );
}

/**
 * Generate a unique slug for affiliates.
 * If "iandinga" exists → try "iandinga2", "iandinga3" etc.
 */
function pglt_unique_affiliate_slug( $name, $exclude_id = null ) {
    global $wpdb;
    $table         = pglt_affiliates_table();
    $base          = pglt_slug_from_name( $name );
    $slug          = $base;
    $counter       = 2;

    while ( true ) {
        if ( $exclude_id ) {
            $exists = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE slug = %s AND id != %d",
                $slug, $exclude_id
            ) );
        } else {
            $exists = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE slug = %s", $slug
            ) );
        }
        if ( ! $exists ) break;
        $slug = $base . $counter;
        $counter++;
    }
    return $slug;
}

/**
 * Generate a unique slug for partners.
 */
function pglt_unique_partner_slug( $name, $exclude_id = null ) {
    global $wpdb;
    $table   = pglt_partners_table();
    $base    = pglt_slug_from_name( $name );
    $slug    = $base;
    $counter = 2;

    while ( true ) {
        if ( $exclude_id ) {
            $exists = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE slug = %s AND id != %d",
                $slug, $exclude_id
            ) );
        } else {
            $exists = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE slug = %s", $slug
            ) );
        }
        if ( ! $exists ) break;
        $slug = $base . $counter;
        $counter++;
    }
    return $slug;
}

// ── Affiliates CRUD ───────────────────────────────────────────────────────────

function pglt_get_all_affiliates() {
    global $wpdb;
    return $wpdb->get_results( "SELECT * FROM " . pglt_affiliates_table() . " ORDER BY created_at DESC" );
}

function pglt_get_affiliate_by_id( $id ) {
    global $wpdb;
    return $wpdb->get_row( $wpdb->prepare(
        "SELECT * FROM " . pglt_affiliates_table() . " WHERE id = %d", intval( $id )
    ) );
}

function pglt_get_affiliate_by_slug( $slug ) {
    global $wpdb;
    return $wpdb->get_row( $wpdb->prepare(
        "SELECT * FROM " . pglt_affiliates_table() . " WHERE slug = %s", $slug
    ) );
}

function pglt_create_affiliate( $data ) {
    global $wpdb;
    $table = pglt_affiliates_table();

    $name  = sanitize_text_field( $data['name'] );
    $email = ! empty( $data['email'] ) ? sanitize_email( $data['email'] ) : null;
    $phone = ! empty( $data['phone'] ) ? sanitize_text_field( $data['phone'] ) : null;

    // Check for duplicate — same name + same email or phone
    if ( $email || $phone ) {
        $existing = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$table} WHERE name = %s", $name
        ) );
        foreach ( $existing as $row ) {
            $email_match = $email && $row->email && $email === $row->email;
            $phone_match = $phone && $row->phone && $phone === $row->phone;
            if ( $email_match || $phone_match ) {
                return new WP_Error( 'duplicate', "Duplicate affiliate: {$name} already exists." );
            }
        }
    }

    // Use provided slug/url or auto-generate
    if ( ! empty( $data['url'] ) ) {
        $url  = esc_url_raw( $data['url'] );
        $slug = basename( rtrim( parse_url( $url, PHP_URL_PATH ), '/' ) );

        // Check slug uniqueness
        $exists = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE slug = %s", $slug
        ) );
        if ( $exists ) {
            return new WP_Error( 'duplicate_url', "URL already in use: {$url}" );
        }
    } else {
        $slug = pglt_unique_affiliate_slug( $name );
        $url  = home_url( '/contact/' . $slug );
    }

    $result = $wpdb->insert( $table, [
        'name'  => $name,
        'email' => $email,
        'phone' => $phone,
        'slug'  => $slug,
        'url'   => $url,
    ] );

    if ( false === $result ) {
        return new WP_Error( 'db_error', $wpdb->last_error );
    }

    return $wpdb->insert_id;
}

function pglt_update_affiliate( $id, $data ) {
    global $wpdb;
    $table = pglt_affiliates_table();

    $update = [];

    if ( isset( $data['name'] ) )  $update['name']  = sanitize_text_field( $data['name'] );
    if ( isset( $data['email'] ) ) $update['email'] = sanitize_email( $data['email'] );
    if ( isset( $data['phone'] ) ) $update['phone'] = sanitize_text_field( $data['phone'] );

    if ( isset( $data['url'] ) ) {
        $url  = esc_url_raw( $data['url'] );
        $slug = basename( rtrim( parse_url( $url, PHP_URL_PATH ), '/' ) );

        // Check slug uniqueness excluding current record
        $exists = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE slug = %s AND id != %d", $slug, intval( $id )
        ) );
        if ( $exists ) {
            return new WP_Error( 'duplicate_url', 'This URL is already in use.' );
        }

        $update['slug'] = $slug;
        $update['url']  = $url;
    }

    $wpdb->update( $table, $update, [ 'id' => intval( $id ) ] );
    return true;
}

function pglt_delete_affiliate( $id ) {
    global $wpdb;
    $wpdb->delete( pglt_affiliates_table(), [ 'id' => intval( $id ) ] );
}

// ── Partners CRUD ─────────────────────────────────────────────────────────────

function pglt_get_all_partners() {
    global $wpdb;
    return $wpdb->get_results( "SELECT * FROM " . pglt_partners_table() . " ORDER BY created_at DESC" );
}

function pglt_get_partner_by_id( $id ) {
    global $wpdb;
    return $wpdb->get_row( $wpdb->prepare(
        "SELECT * FROM " . pglt_partners_table() . " WHERE id = %d", intval( $id )
    ) );
}

function pglt_get_partner_by_slug( $slug ) {
    global $wpdb;
    return $wpdb->get_row( $wpdb->prepare(
        "SELECT * FROM " . pglt_partners_table() . " WHERE slug = %s", $slug
    ) );
}

function pglt_create_partner( $data ) {
    global $wpdb;
    $table = pglt_partners_table();

    $name = sanitize_text_field( $data['name'] );

    if ( ! empty( $data['url'] ) ) {
        $url  = esc_url_raw( $data['url'] );
        $slug = basename( rtrim( parse_url( $url, PHP_URL_PATH ), '/' ) );

        $exists = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE slug = %s", $slug
        ) );
        if ( $exists ) {
            return new WP_Error( 'duplicate_url', "URL already in use: {$url}" );
        }
    } else {
        $slug = pglt_unique_partner_slug( $name );
        $url  = home_url( '/partners/' . $slug );
    }

    $result = $wpdb->insert( $table, [
        'name' => $name,
        'slug' => $slug,
        'url'  => $url,
    ] );

    if ( false === $result ) {
        return new WP_Error( 'db_error', $wpdb->last_error );
    }

    return $wpdb->insert_id;
}

function pglt_update_partner( $id, $data ) {
    global $wpdb;
    $table = pglt_partners_table();

    $update = [];
    if ( isset( $data['name'] ) ) $update['name'] = sanitize_text_field( $data['name'] );

    if ( isset( $data['url'] ) ) {
        $url  = esc_url_raw( $data['url'] );
        $slug = basename( rtrim( parse_url( $url, PHP_URL_PATH ), '/' ) );

        $exists = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE slug = %s AND id != %d", $slug, intval( $id )
        ) );
        if ( $exists ) {
            return new WP_Error( 'duplicate_url', 'This URL is already in use.' );
        }

        $update['slug'] = $slug;
        $update['url']  = $url;
    }

    $wpdb->update( $table, $update, [ 'id' => intval( $id ) ] );
    return true;
}

function pglt_delete_partner( $id ) {
    global $wpdb;
    $wpdb->delete( pglt_partners_table(), [ 'id' => intval( $id ) ] );
}

// ── Internal Links CRUD ───────────────────────────────────────────────────────

function pglt_get_all_internal_links() {
    global $wpdb;
    return $wpdb->get_results( "SELECT * FROM " . pglt_internal_links_table() . " ORDER BY type ASC, name ASC" );
}

function pglt_get_internal_link_by_id( $id ) {
    global $wpdb;
    return $wpdb->get_row( $wpdb->prepare(
        "SELECT * FROM " . pglt_internal_links_table() . " WHERE id = %d", intval( $id )
    ) );
}

function pglt_get_internal_link_by_slug( $slug ) {
    global $wpdb;
    return $wpdb->get_row( $wpdb->prepare(
        "SELECT * FROM " . pglt_internal_links_table() . " WHERE slug = %s", $slug
    ) );
}

function pglt_unique_internal_slug( $name, $exclude_id = null ) {
    global $wpdb;
    $table   = pglt_internal_links_table();
    $base    = pglt_slug_from_name( $name );
    $slug    = $base;
    $counter = 2;

    while ( true ) {
        $query  = $exclude_id
            ? $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE slug = %s AND id != %d", $slug, $exclude_id )
            : $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE slug = %s", $slug );
        if ( ! $wpdb->get_var( $query ) ) break;
        $slug = $base . $counter;
        $counter++;
    }
    return $slug;
}

function pglt_create_internal_link( $data ) {
    global $wpdb;
    $table = pglt_internal_links_table();

    $name = sanitize_text_field( $data['name'] ?? '' );
    $type = sanitize_text_field( $data['type'] ?? 'newsletter' );

    if ( empty( $name ) ) {
        return new WP_Error( 'missing_name', 'Name is required.' );
    }

    $allowed_types = [ 'campaign', 'employee' ];
    if ( ! in_array( $type, $allowed_types, true ) ) {
        $type = 'campaign';
    }

    if ( ! empty( $data['url'] ) ) {
        $url  = esc_url_raw( $data['url'] );
        $slug = basename( rtrim( parse_url( $url, PHP_URL_PATH ), '/' ) );

        $exists = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE slug = %s", $slug
        ) );
        if ( $exists ) {
            return new WP_Error( 'duplicate_url', "URL already in use: {$url}" );
        }
    } else {
        $slug = pglt_unique_internal_slug( $name );
        $url  = home_url( '/contact/' . $slug );
    }

    // Also check affiliates table — slugs must be unique across both
    $affiliate_exists = $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM " . pglt_affiliates_table() . " WHERE slug = %s", $slug
    ) );
    if ( $affiliate_exists ) {
        return new WP_Error( 'duplicate_slug', "The slug '{$slug}' is already used by an affiliate." );
    }

    $result = $wpdb->insert( $table, [
        'name' => $name,
        'type' => $type,
        'slug' => $slug,
        'url'  => $url,
    ] );

    if ( false === $result ) {
        return new WP_Error( 'db_error', $wpdb->last_error );
    }

    return $wpdb->insert_id;
}

function pglt_update_internal_link( $id, $data ) {
    global $wpdb;
    $table  = pglt_internal_links_table();
    $update = [];

    if ( isset( $data['name'] ) ) $update['name'] = sanitize_text_field( $data['name'] );
    if ( isset( $data['type'] ) ) {
        $allowed = [ 'campaign', 'employee' ];
        $update['type'] = in_array( $data['type'], $allowed, true ) ? $data['type'] : 'campaign';
    }

    if ( isset( $data['url'] ) && ! empty( $data['url'] ) ) {
        $url  = esc_url_raw( $data['url'] );
        $slug = basename( rtrim( parse_url( $url, PHP_URL_PATH ), '/' ) );

        $exists = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE slug = %s AND id != %d", $slug, intval( $id )
        ) );
        if ( $exists ) {
            return new WP_Error( 'duplicate_url', 'This URL is already in use.' );
        }

        $update['slug'] = $slug;
        $update['url']  = $url;
    }

    $wpdb->update( $table, $update, [ 'id' => intval( $id ) ] );
    return true;
}

function pglt_delete_internal_link( $id ) {
    global $wpdb;
    $wpdb->delete( pglt_internal_links_table(), [ 'id' => intval( $id ) ] );
}
