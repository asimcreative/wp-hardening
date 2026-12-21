=== WP Hardening ===
Contributors: asimcreative
Tags: security, hardening, xml-rpc, security headers, user enumeration
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight, toggleable security hardening with safe defaults and a status screen. Works as a regular plugin or a must-use plugin.

== Description ==

WP Hardening packages the hardening snippets most sites end up adding by hand into one settings screen. Each measure is independent, has a safe default and shows up on a status screen.

= Measures =

* **Disable XML-RPC** (on): disables all XML-RPC methods including pingbacks, removes the X-Pingback header and the RSD link.
* **Hide WordPress version** (on): removes the generator tag from the page head and feeds, and hides the version in core script/style URLs (login page included) while keeping cache busting.
* **Block user enumeration** (on): for visitors, `?author=N` and `/author/username/` archives return 404 and their feeds are empty, author links point to the home page, comment-author-username classes and the users sitemap are removed, and oEmbed responses no longer include author details.
* **Restrict REST users endpoint** (on): `/wp/v2/users` is only available to logged-in users who can list users.
* **Disable file editor** (on): defines `DISALLOW_FILE_EDIT` when not already defined, removes the editor menus and blocks the editor screens.
* **Generic login errors** (on): the same message for unknown usernames, unknown emails and wrong passwords.
* **Security headers** (on, front-end pages): X-Content-Type-Options, X-Frame-Options, Referrer-Policy and Permissions-Policy, each configurable.
* **HSTS** (off): optional Strict-Transport-Security over HTTPS, with max-age, includeSubDomains and preload options.
* **Disable application passwords** (off).
* **Hide admin bar for non-editors** (off).

= Status screen =

Settings > Hardening > Status lists every measure as Active, Partial or Inactive, shows the exact headers that will be sent and explains anything only partly in effect.

= What this plugin is not =

It is not a firewall, malware scanner or login rate limiter. It reduces attack surface; keeping WordPress, themes and plugins updated still matters most.

= Privacy =

No external requests, no tracking, no telemetry.

Source code, issues and full documentation: https://github.com/asimcreative/wp-hardening

== Installation ==

1. Upload the plugin zip via Plugins > Add New > Upload Plugin, or copy the `wp-hardening` folder to `wp-content/plugins/`.
2. Activate "WP Hardening". The default measures apply immediately.
3. Review Settings > Hardening and the Status tab.

To run it as a must-use plugin, copy the folder to `wp-content/mu-plugins/wp-hardening/` and create `wp-content/mu-plugins/wp-hardening-loader.php` containing:

`<?php require WPMU_PLUGIN_DIR . '/wp-hardening/wp-hardening.php';`

== Frequently Asked Questions ==

= Is WP Hardening free? =

Yes. It is free, open-source software licensed GPL-2.0-or-later.

= Will disabling XML-RPC break anything? =

Jetpack (and services that connect through it), older versions of the WordPress mobile apps and desktop blogging clients can rely on XML-RPC. Incoming pingbacks stop working, which is usually the point (trackbacks do not use XML-RPC and are not affected). The block editor, REST API and WooCommerce do not need XML-RPC. The status screen warns you if Jetpack is active.

= Why not just remove `?ver=` from all assets? =

Version strings are how browsers know a file changed after an update. The plugin only touches `ver` values equal to the WordPress version, and replaces them with a hash that is unique to your site and changes when WordPress updates, so caching keeps working and the version stays hidden.

= Is HSTS safe to enable? =

Only when HTTPS works on the whole site and will stay that way. Browsers remember the header for the whole max-age and refuse plain HTTP in the meantime, so start with a short max-age such as `300` seconds.

= Does hiding the version make my site secure? =

No. It removes an easy fingerprint, nothing more. Keeping WordPress, themes and plugins updated matters far more. The same applies to every measure here: they reduce attack surface; they are not a firewall, malware scanner or login rate limiter.

= What if wp-config.php sets DISALLOW_FILE_EDIT to false? =

A constant cannot be redefined, so the plugin removes the editor menus and blocks the editor screens instead, and the status screen shows the measure as Partial. Remove that line from `wp-config.php` for full protection.

= Why is the block editor's author dropdown empty for editors? =

The REST users restriction requires `list_users`, which only administrators have by default. If editors need to change post authors, lower it with the `wphardening_rest_users_capability` filter, for example to `edit_others_posts`.

= Does "Block user enumeration" hide author archives? =

Yes, for visitors who are not logged in. `/author/name/` returns 404 just like `?author=N`, because a working archive confirms that the username exists. Author links in bylines point to the home page instead, so themes that link author names do not lead to a 404 or print the username. Logged-in users still see author archives. If you need public author archives, turn the measure off and keep Restrict REST users endpoint on.

= Does it stop every way of finding usernames? =

No. It covers the usual ones: `?author=N`, author archives and links, comment classes, the users sitemap, oEmbed, the REST users routes (separate toggle) and login error messages (separate toggle). A theme or plugin can still print a username somewhere else, for example as a display name when the display name is set to the username. Set each user's "Display name publicly as" to something other than the login name.

= Do the generic login errors affect password reset? =

No. Only login failures are made generic. The lost-password screen keeps WordPress's own messages.

= Does the plugin slow down my site? =

No. It registers a few hooks, makes no database writes on the front end, no external requests, and reads a single option.

= Does it send data anywhere? =

No. No external requests, no tracking, no telemetry.

= What happens on uninstall? =

Deleting the plugin removes the `wphardening_settings` option (on every site of a multisite network). Anything you added to `wp-config.php` is yours and is left alone.

== Changelog ==

= 1.0.2 - 2026-12-21 =

* Fixed: author feeds such as /author/username/feed/ still listed the author's posts for visitors and so confirmed usernames. They are now empty while "Block user enumeration" is on.
* Fixed: the WordPress version was still readable on the login page and in script modules registered without a version.

= 1.0.1 - 2026-12-16 =

* Block user enumeration now also returns 404 for /author/username/ archives and ?author_name=x for visitors, points author links at the home page and removes comment-author-username classes.
* Added SECURITY.md with how to report a vulnerability.

= 1.0.0 - 2026-12-16 =

* Initial release: XML-RPC disabling, version hiding, user enumeration blocking, REST users restriction, file editor disabling, generic login errors, security headers with optional HSTS, optional application password and admin bar controls, status screen, must-use plugin support.

== Upgrade Notice ==

= 1.0.2 =

Closes two leaks: usernames through author feeds, and the WordPress version on the login page.

= 1.0.1 =

Author archives now return 404 for visitors while "Block user enumeration" is on. Turn the measure off if you need public author archives.

= 1.0.0 =

Initial release.
