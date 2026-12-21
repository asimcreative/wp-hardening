# WP Hardening: lightweight WordPress security hardening plugin with security headers

WP Hardening is a free, open-source WordPress security hardening plugin for site owners and agencies that disables XML-RPC, hides the WordPress version, blocks user enumeration, disables the file editor and adds security headers. Each measure is a toggle with a safe default, a status screen shows what is active, and it works as a regular plugin or as a must-use plugin. Built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).

```bash
cd wp-content/plugins && git clone https://github.com/asimcreative/wp-hardening.git
```

[![CI](https://github.com/asimcreative/wp-hardening/actions/workflows/ci.yml/badge.svg)](https://github.com/asimcreative/wp-hardening/actions/workflows/ci.yml) [![License: GPL v2 or later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)](LICENSE) [![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/) [![WordPress 6.4+](https://img.shields.io/badge/WordPress-6.4%2B-21759b.svg)](https://wordpress.org/)

![The Settings, Hardening, Status tab in WordPress listing each hardening measure as Active or Inactive with the security headers that will be sent](docs/screenshot.png)

Every WordPress site I maintain ends up with the same handful of hardening snippets in `functions.php`: turn off XML-RPC, hide the version, stop `?author=1` from leaking usernames, disable the file editor, add security headers. This plugin packages those snippets properly: one settings screen, each measure independent, nothing that phones home, and no firewall or scanner pretending to be more than it is.

## Features

| Measure | Default | What it does |
| --- | --- | --- |
| Disable XML-RPC | On | `xmlrpc_enabled` → false, removes all XML-RPC methods (including `pingback.ping`), removes the `X-Pingback` header and the RSD link (`wlwmanifest` link removal is a no-op on WordPress 6.3+, where core already dropped it). |
| Hide WordPress version | On | Removes the generator tag from `<head>` and all feeds (`the_generator`), and in script, style and script module URLs, including the combined ones on `wp-login.php`, replaces `ver=` values that equal the WordPress version with a site-specific hash. Plugin and theme versions are untouched. |
| Block user enumeration | On | For visitors who are not logged in: `?author=N` and `?author_name=x` return 404 (before WordPress redirects them to `/author/username/`), `/author/username/` archives return 404 and their feeds are empty, author links point to the home page so bylines do not print usernames, `comment-author-username` classes are removed from comments, the users sitemap (`wp-sitemap-users-1.xml`) is removed and author name / URL are stripped from oEmbed responses. The REST API users routes are covered by the next measure. |
| Restrict REST users endpoint | On | Removes `/wp/v2/users` and `/wp/v2/users/{id}` (via `rest_endpoints`) unless the visitor is logged in and has the `list_users` capability. `/wp/v2/users/me` and application-password routes keep working. |
| Disable file editor | On | Defines `DISALLOW_FILE_EDIT` if it is not already defined, removes the Theme / Plugin File Editor menus and blocks `theme-editor.php` and `plugin-editor.php` with a 403. |
| Generic login errors | On | Unknown username, unknown email and wrong password all produce the same message, on `wp-login.php` and any other form that uses `wp_authenticate()` (for example the WooCommerce My Account login). |
| Security headers | On | On front-end pages (not the dashboard or login screen, see below): `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy: camera=(), microphone=(), geolocation=()`. Each header is configurable. |
| HSTS | Off | Optional `Strict-Transport-Security`, only sent over HTTPS, with configurable max-age, `includeSubDomains` and `preload`. |
| Disable application passwords | Off | `wp_is_application_passwords_available` → false. |
| Hide admin bar for non-editors | Off | Hides the front-end toolbar for users without `edit_others_posts`. |

Plus a **Status** tab that lists every measure as Active / Partial / Inactive, shows the exact headers that will be sent, and explains anything that is only partly in effect (for example `DISALLOW_FILE_EDIT` set to `false` in `wp-config.php`, HSTS enabled on a non-HTTPS request, or Jetpack active while XML-RPC is disabled).

## Requirements

- WordPress 6.4 or later
- PHP 7.4 or later (8.x supported)
- No other dependencies. Single and multisite installs are supported (settings are per site).

## Installation

### As a regular plugin

1. Download the latest release zip from the [GitHub repository](https://github.com/asimcreative/wp-hardening), or clone it into `wp-content/plugins/wp-hardening`.
2. Upload it via **Plugins → Add New → Upload Plugin** and activate **WP Hardening**.
3. Open **Settings → Hardening**. The defaults are already applied on activation; review the **Status** tab.

### As a must-use plugin

Must-use plugins load before regular plugins, cannot be deactivated from the dashboard and are a good fit for agency-managed sites. WordPress only auto-loads PHP files placed directly in `wp-content/mu-plugins/`, so use a one-line loader:

1. Copy the `wp-hardening` folder to `wp-content/mu-plugins/wp-hardening/`.
2. Create `wp-content/mu-plugins/wp-hardening-loader.php`:

   ```php
   <?php
   /**
    * Plugin Name: WP Hardening (loader)
    */
   require WPMU_PLUGIN_DIR . '/wp-hardening/wp-hardening.php';
   ```

3. The settings screen is still available under **Settings → Hardening**. If the same copy is also installed as a regular plugin, the second load is ignored.

Note that WordPress does not run `uninstall.php` for must-use plugins; delete the `wphardening_settings` option yourself if you remove it.

## Configuration

All settings are stored in one option, `wphardening_settings`, and edited under **Settings → Hardening** (requires `manage_options`).

### Attack surface

| Setting | Key | Default |
| --- | --- | --- |
| Disable XML-RPC | `disable_xmlrpc` | `true` |
| Hide WordPress version | `remove_version` | `true` |
| Disable file editor | `disable_file_editor` | `true` |
| Disable application passwords | `disable_application_passwords` | `false` |

### Users and login

| Setting | Key | Default |
| --- | --- | --- |
| Block user enumeration | `block_user_enumeration` | `true` |
| Restrict REST users endpoint | `restrict_rest_users` | `true` |
| Generic login errors | `generic_login_errors` | `true` |
| Hide admin bar for non-editors | `hide_admin_bar` | `false` |

### Security headers

| Setting | Key | Default | Allowed values |
| --- | --- | --- | --- |
| Send security headers (master switch, includes HSTS) | `security_headers` | `true` | on / off |
| X-Content-Type-Options | `header_x_content_type_options` | `true` | on / off (`nosniff`) |
| X-Frame-Options | `header_x_frame_options` | `SAMEORIGIN` | `SAMEORIGIN`, `DENY`, empty (do not send) |
| Referrer-Policy | `header_referrer_policy` | `strict-origin-when-cross-origin` | `no-referrer`, `no-referrer-when-downgrade`, `origin`, `origin-when-cross-origin`, `same-origin`, `strict-origin`, `strict-origin-when-cross-origin`, empty |
| Permissions-Policy | `header_permissions_policy` | `camera=(), microphone=(), geolocation=()` | Comma-separated directives such as `camera=()`, `fullscreen=(self)`, `geolocation=(self "https://maps.example.com")`, `autoplay=*`. Invalid directives are dropped on save; empty disables the header. |
| HSTS | `hsts` | `false` | on / off |
| HSTS max-age | `hsts_max_age` | `31536000` | 0 to 63072000 seconds (two years) |
| HSTS includeSubDomains | `hsts_include_subdomains` | `false` | on / off |
| HSTS preload | `hsts_preload` | `false` | on / off. Only added when max-age is at least 31536000 and includeSubDomains is on. |

Headers are sent on front-end requests through the `send_headers` action. WordPress itself already sends `X-Frame-Options: SAMEORIGIN` on the dashboard and login screen. A header that another plugin already set with `header()` is not duplicated; headers added by the web server or a CDN are invisible to PHP, so check what visitors actually receive in your browser's developer tools.

> **HSTS warning.** Once a browser has seen `Strict-Transport-Security`, it refuses plain HTTP for your domain until max-age expires, and there is no way to undo that from the server. Enable it only when HTTPS works for the whole site (and every subdomain if you use `includeSubDomains`). Start with a short max-age such as `300`, then raise it. Submitting the domain to the browser preload list is a separate, slow-to-reverse step.

### About `DISALLOW_FILE_EDIT`

`DISALLOW_FILE_EDIT` is a constant, so whoever defines it first wins. The plugin defines it while its main file loads, which is early enough for WordPress's capability checks in normal setups (and earlier still as a must-use plugin). Two cases to know about:

- If `wp-config.php` already defines it as `true`, nothing changes; the status screen says so.
- If `wp-config.php` defines it as `false`, the plugin cannot override it. It still removes the editor menus and blocks the editor screens, and the status screen reports the measure as **Partial**.

For a guarantee that does not depend on any plugin, add `define( 'DISALLOW_FILE_EDIT', true );` to `wp-config.php`.

### Forcing settings in code

The `wphardening_settings` filter runs when the plugin loads. Add it from a must-use plugin (or, when running as a must-use plugin, in the loader before the `require` line):

```php
add_filter( 'wphardening_settings', function ( $settings ) {
	$settings['hsts']         = true;
	$settings['hsts_max_age'] = 86400;
	return $settings;
} );
```

Filtered values are sanitized again, so invalid values fall back to defaults. Filters added by regular plugins or themes load too late for this one.

## Hooks and filters

| Filter | Arguments | Purpose |
| --- | --- | --- |
| `wphardening_settings` | `array $settings` | Override the effective settings (see above). |
| `wphardening_headers` | `array $headers` (name => value) | Add, change or remove headers right before they are sent. |
| `wphardening_rest_users_capability` | `string $capability` (default `list_users`) | Capability needed for `/wp/v2/users` and `/wp/v2/users/{id}`. |
| `wphardening_admin_bar_capability` | `string $capability` (default `edit_others_posts`) | Capability needed to see the front-end admin bar when hiding is on. |
| `wphardening_asset_version` | `string $replacement, string $wp_version` | Value that replaces the WordPress version in asset URLs; return `''` to remove `ver` entirely. |

Example: add a Content-Security-Policy in report-only mode.

```php
add_filter( 'wphardening_headers', function ( $headers ) {
	$headers['Content-Security-Policy-Report-Only'] = "default-src 'self'";
	return $headers;
} );
```

WordPress hooks used: `xmlrpc_enabled`, `xmlrpc_methods`, `wp_headers`, `the_generator`, `style_loader_src`, `script_loader_src`, `script_module_loader_src`, `login_init`, `template_redirect`, `author_link`, `comment_class`, `wp_sitemaps_add_provider`, `oembed_response_data`, `rest_endpoints`, `admin_menu`, `network_admin_menu`, `load-theme-editor.php`, `load-plugin-editor.php`, `authenticate`, `login_errors`, `send_headers`, `wp_is_application_passwords_available`, `show_admin_bar`.

## FAQ

### Is WP Hardening free?

Yes. It is free, open-source software licensed GPL-2.0-or-later.

### Will disabling XML-RPC break anything?

Jetpack (and services that connect through it), older versions of the WordPress mobile apps and desktop blogging clients can rely on XML-RPC. Incoming pingbacks stop working, which is usually the point (trackbacks do not use XML-RPC and are not affected). The block editor, REST API and WooCommerce do not need XML-RPC. The status screen warns you if Jetpack is active.

### Why not just remove `?ver=` from all assets?

Version strings are how browsers know a file changed after an update. The plugin only touches `ver` values equal to the WordPress version, and replaces them with a hash that is unique to your site and changes when WordPress updates, so caching keeps working and the version stays hidden.

### Is HSTS safe to enable?

Only when HTTPS works on the whole site and will stay that way. Browsers remember the header for the whole max-age and refuse plain HTTP in the meantime, so start with a short max-age such as `300` seconds (see the HSTS warning above).

### Does hiding the version make my site secure?

No. It removes an easy fingerprint, nothing more. Keeping WordPress, themes and plugins updated matters far more. The same applies to every measure here: they reduce attack surface; they are not a firewall, malware scanner or login rate limiter.

### What if wp-config.php sets DISALLOW_FILE_EDIT to false?

A constant cannot be redefined, so the plugin removes the editor menus and blocks the editor screens instead, and the status screen shows the measure as **Partial**. Remove that line from `wp-config.php` for full protection.

### Why is the block editor's author dropdown empty for editors?

The REST users restriction requires `list_users`, which only administrators have by default. If editors need to change post authors, lower the capability:

```php
add_filter( 'wphardening_rest_users_capability', function () {
	return 'edit_others_posts';
} );
```

### Does "Block user enumeration" hide author archives?

Yes, for visitors who are not logged in. `/author/name/` returns 404 just like `?author=N`, because a working archive confirms that the username exists. Author links in bylines point to the home page instead, so themes that link author names do not lead to a 404 or print the username. Logged-in users still see author archives. If you need public author archives, turn the measure off and keep **Restrict REST users endpoint** on.

### Does it stop every way of finding usernames?

No. It covers the usual ones: `?author=N`, author archives and links, comment classes, the users sitemap, oEmbed, the REST users routes (separate toggle) and login error messages (separate toggle). A theme or plugin can still print a username somewhere else, for example as a display name when the display name is set to the username. Set each user's "Display name publicly as" to something other than the login name.

### Do the generic login errors affect password reset?

No. Only login failures are made generic. The lost-password screen keeps WordPress's own messages.

### Does the plugin slow down my site?

No. It registers a few hooks, makes no database writes on the front end, no external requests, and reads a single option.

### Does it send data anywhere?

No. No external requests, no tracking, no telemetry.

### What happens on uninstall?

Deleting the plugin removes the `wphardening_settings` option (on every site of a multisite network). Anything you added to `wp-config.php` is yours and is left alone.

## Security notes

- Settings use the WordPress Settings API: `settings_fields()` prints a nonce, and `options.php` verifies it together with the `manage_options` capability before saving. The page itself also checks `manage_options`.
- All input passes through one sanitizer (`Settings::sanitize()`): booleans are normalised, select values are whitelisted, HSTS max-age is clamped, Permissions-Policy directives are validated against a strict pattern, and CR/LF characters are removed so settings can never inject extra headers. Unknown keys are discarded.
- All admin output is escaped (`esc_html`, `esc_attr`, `esc_url`).
- No database queries beyond reading and writing its own option, no file writes, no external HTTP requests.

Found a vulnerability? Please report it privately, not in a public issue: email info@asimsaleem.dev or use [GitHub security advisories](https://github.com/asimcreative/wp-hardening/security/advisories/new). See [SECURITY.md](SECURITY.md).

## Development

```bash
composer install
composer test     # PHPUnit: header builder, settings sanitizer, asset version filter, REST route filter, user enumeration rules, uninstall
composer phpcs    # WordPress coding standards + PHP 7.4 compatibility
```

```
wp-hardening.php           Bootstrap and autoloader
src/Plugin.php             Boot, effective settings, mu-plugin detection
src/Hardening.php          WordPress hooks for each measure
src/Admin/SettingsPage.php Settings → Hardening (Settings and Status tabs)
src/Settings.php           Pure: defaults and sanitizer
src/HeaderBuilder.php      Pure: security header builder
src/AssetVersion.php       Pure: "ver" query argument rewriting
src/RestUsers.php          Pure: REST route filtering
src/UserEnumeration.php    Pure: user enumeration rules
uninstall.php              Removes the option
```

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

Built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).
