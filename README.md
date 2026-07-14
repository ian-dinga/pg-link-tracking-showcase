# PG Link Tracking — WordPress Attribution Plugin

A WordPress plugin I built for [Platform Golf](https://platformgolf.com) that tracks which affiliate, partner, ambassador, or internal campaign a lead came from — using clean vanity URLs instead of UTM query strings — and feeds that attribution into HubSpot forms automatically.

> This is a sanitized copy of the production plugin, published to show the approach and code. HubSpot portal/form IDs have been replaced with placeholders.

## The Problem

Platform Golf runs lead generation through several channels — affiliates, business partners, brand ambassadors, and internal campaigns (newsletters, events, employee referrals). Marketing wanted every lead to arrive at HubSpot pre-tagged with *who* referred them, without:

- Asking affiliates/partners to manually append UTM parameters to links they share
- Maintaining that mapping by hand as people were added or removed
- Breaking when two people shared the same name, or when a link needed to be clean (e.g. `/ambassador/brad-faxon/` with no query string at all)

## The Solution

The plugin registers custom rewrite rules for three URL patterns (`/contact/{slug}`, `/partners/{slug}`, and ambassador pages) and resolves each slug against custom database tables it manages entirely through its own WP admin screens — no manual UTM building required.

**Architecture:**

- **Custom rewrite + redirect layer** (`includes/rewrite.php`, `includes/redirect.php`) — maps a vanity slug to a `referred_by` query param and 302-redirects into the real contact page, so HubSpot's native form can auto-populate the hidden field from the URL.
- **Custom DB tables via `dbDelta`** (`includes/database.php`) — affiliates, partners, and internal links (campaign/employee) each get their own table, versioned so schema changes apply automatically on plugin update (`pglt_maybe_create_tables`).
- **Auto-slug generation with duplicate detection** — slugs are derived from the person's name and de-duplicated (`iandinga`, `iandinga2`, ...); a true duplicate (same name *and* matching email/phone) is rejected outright instead of silently creating a second record.
- **Admin CRUD + CSV import/export** (`admin/*.php`) — non-technical staff manage affiliates/partners/campaigns from the WP dashboard, and can bulk-import or export any list as CSV.
- **HubSpot forms via shortcode** (`includes/hubspot-form.php`) — `[pglt_hubspot_form form="contact"]` queues the form config and renders HubSpot's embed script in `wp_footer`, avoiding enqueue-timing issues with page builders.
- **Attribution on pages with no query string** (`pg-link-tracking.php`) — ambassador pages are clean URLs by design, so HubSpot has nothing to read attribution from. A small JS snippet (`MutationObserver`) watches for HubSpot's dynamically-injected form, fills the hidden `referred_by` field with the page's title, and hides it from the visitor.

## Key Features

- Vanity URL redirects for affiliates, partners, and internal campaigns
- Duplicate-safe auto-slug generation
- CSV import/export for bulk management
- HubSpot form embedding via shortcode, decoupled from page-builder enqueue order
- Automatic attribution injection on URLs with no query parameters
- Schema migrations run automatically on plugin update, no manual DB steps

## Tech Stack

PHP · WordPress hooks/`dbDelta`/`$wpdb` · MySQL · vanilla JS · HubSpot Forms API v2

## Notes

- Real HubSpot portal ID and form GUIDs have been replaced with placeholders — swap in your own from HubSpot's *Marketing → Forms* before use.
- This plugin assumes a `contact` page and (optionally) an `ambassador` custom post type already exist in the WordPress install.
