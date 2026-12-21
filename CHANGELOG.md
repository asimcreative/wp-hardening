# Changelog

All notable changes to this project are documented in this file. The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project follows [Semantic Versioning](https://semver.org/).

## [1.0.2] - 2026-12-21

### Fixed

- "Block user enumeration" sent a 404 status for `/author/username/feed/` and `?author=N&feed=rss2`, but WordPress still printed the feed with the author's posts, so visitors could tell which usernames and IDs exist. These feeds are now empty, the same as for an unknown author.
- "Hide WordPress version" left the version readable on `wp-login.php`, in the `load-styles.php?...&ver=` and `load-scripts.php?...&ver=` URLs, and in the URLs of script modules registered without a version. Both now carry the site-specific hash.

## [1.0.1] - 2026-12-16

### Fixed

- "Block user enumeration" left `/author/username/` archives and `?author_name=x` working for visitors, so a 200 response still confirmed a username. Both now return 404 for visitors who are not logged in, like `?author=N`.

### Changed

- With "Block user enumeration" on, author links point to the home page for visitors (bylines no longer print `/author/username/`), and `comment-author-username` classes are removed from comments.
- README and readme.txt describe exactly what each measure covers; security headers are documented as front-end only.

### Security

- Added SECURITY.md: report vulnerabilities privately to info@asimsaleem.dev or through a GitHub security advisory.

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

[1.0.2]: https://github.com/asimcreative/wp-hardening/releases/tag/v1.0.2
[1.0.1]: https://github.com/asimcreative/wp-hardening/releases/tag/v1.0.1
[1.0.0]: https://github.com/asimcreative/wp-hardening/releases/tag/v1.0.0
