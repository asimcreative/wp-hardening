# Changelog

All notable changes to this project are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project follows [Semantic Versioning](https://semver.org/).

## [1.0.0] - 2026-12-16

### Added

- Disable XML-RPC: `xmlrpc_enabled` and `xmlrpc_methods` filters, X-Pingback header and RSD link removal.
- Hide the WordPress version from the generator tag, feeds and core asset URLs (replaced with a site-specific hash to keep cache busting).
- Block user enumeration: 404 for `?author=N` from visitors who are not logged in, users sitemap removal, oEmbed author stripping.
- Restrict `/wp/v2/users` and `/wp/v2/users/{id}` to logged-in users with `list_users` (filterable).
- Disable the file editor: `DISALLOW_FILE_EDIT` when not already defined, editor menu removal and 403 on the editor screens.
- Generic login error messages for unknown usernames, unknown emails and wrong passwords.
- Security headers: X-Content-Type-Options, X-Frame-Options, Referrer-Policy, Permissions-Policy, optional HSTS with max-age, includeSubDomains and preload.
- Optional: disable application passwords, hide the admin bar for non-editors.
- Settings → Hardening screen with Settings and Status tabs.
- Must-use plugin support.
- Filters: `wphardening_settings`, `wphardening_headers`, `wphardening_rest_users_capability`, `wphardening_admin_bar_capability`, `wphardening_asset_version`.
- PHPUnit tests for the header builder, settings sanitizer, asset version filter, REST route filter and uninstall cleanup.

[1.0.0]: https://github.com/asimcreative/wp-hardening/releases/tag/v1.0.0
