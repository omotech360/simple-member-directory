# Simple Member Directory

A WordPress plugin that adds a searchable member directory to any site. It is a small, self-contained example of how I build custom WordPress functionality: a custom post type, a custom MySQL table for fast lookups, a shortcode, a REST endpoint and secure admin forms.

## Features

- **Member custom post type** (`smd_member`) with profile fields for company, city, specialism, website and public visibility
- **Indexed lookup table** (`wp_smd_members`) created with `dbDelta`, kept in sync on save, status change and delete
- **`[member_directory]` shortcode** with keyword search, city and specialism filters, a results count and pagination
- **REST endpoint** `GET /wp-json/smd/v1/members` with the same filters, for JavaScript front ends
- **Clean uninstall** that drops the custom table and options but keeps member content

## Why a custom table?

Filtering members by several fields through `wp_postmeta` needs one JOIN per field, and the queries get slow as the directory grows. This plugin keeps the searchable fields in one row per member with a composite index on `(is_public, city, specialism)`, so filtered searches stay fast. Filter dropdown values are cached in transients and cleared whenever a member changes.

## Security

- Nonce check, capability check and autosave guard on every admin save
- All input sanitised (`sanitize_text_field`, `esc_url_raw`, `absint`) and all output escaped (`esc_html`, `esc_attr`, `esc_url`)
- Every database value passed through `$wpdb->prepare`, and LIKE searches escaped with `$wpdb->esc_like`
- Members marked as hidden are excluded at the query level, for both the shortcode and the REST API
- Direct file access blocked in every PHP file

## Usage

1. Copy the folder to `wp-content/plugins/` and activate **Simple Member Directory**.
2. Add members under **Members > Add New Member** and fill in the details box.
3. Put `[member_directory]` on any page. Use `[member_directory per_page="24"]` to change the page size.

### REST example

```
GET /wp-json/smd/v1/members?city=London&specialism=Buy%20to%20Let&page=1&per_page=12
```

The response is a JSON list of members, with `X-WP-Total` and `X-WP-TotalPages` headers for pagination.

## Structure

```
simple-member-directory/
├── simple-member-directory.php    Bootstrap, activation and hook wiring
├── uninstall.php                  Removes the custom table and options
├── assets/directory.css           Responsive grid and filter styles
└── includes/
    ├── class-smd-index.php        Custom table, sync and prepared search queries
    ├── class-smd-post-type.php    Post type, meta box, save handling
    ├── class-smd-shortcode.php    [member_directory] output and pagination
    └── class-smd-rest.php         /smd/v1/members endpoint
```

## Requirements

WordPress 6.0 or later and PHP 7.4 or later.

## Author

Sadiq Usman Omotizi, [omotech360.com](https://omotech360.com)

## License

GPL-2.0-or-later
